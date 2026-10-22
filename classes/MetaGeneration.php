<?php

namespace Raschgroup\SeoSuite;

/** Coordinates API-side metadata generation and safe WordPress persistence. */
final class MetaGeneration
{
    private const META_KEY = '_rsosesu_meta';

    public function status(): array
    {
        $counts = array('posts' => 0, 'missing_description' => 0, 'missing_keywords' => 0);
        foreach ($this->missingPosts(-1) as $post) {
            $meta = $this->metaFor($post->ID);
            $missingDescription = !$this->hasValue($meta['description'] ?? null);
            $missingKeywords = !$this->hasValue($meta['keywords'] ?? null);
            $counts['posts']++;
            $counts['missing_description'] += $missingDescription ? 1 : 0;
            $counts['missing_keywords'] += $missingKeywords ? 1 : 0;
        }
        return $counts;
    }

    public function processBatch(int $batchSize = 10, array $excludedIds = array(), array $includedIds = array())
    {
        $batchSize = max(1, min(25, $batchSize));
        $excludedIds = array_values(array_filter(array_unique(array_map('absint', $excludedIds))));
        $includedIds = array_slice(array_values(array_filter(array_unique(array_map('absint', $includedIds)))), 0, 25);
        $posts = $this->missingPosts($batchSize, $excludedIds, $includedIds);
        if ($posts === array()) {
            return $this->response(0, array(), array(), array(), $excludedIds, $includedIds);
        }

        $documents = array();
        $requested = array();
        foreach ($posts as $post) {
            $meta = $this->metaFor($post->ID);
            $missingDescription = !$this->hasValue($meta['description'] ?? null);
            $missingKeywords = !$this->hasValue($meta['keywords'] ?? null);
            $terms = wp_get_post_terms($post->ID, get_object_taxonomies($post->post_type), array('fields' => 'names'));
            $terms = is_wp_error($terms) ? array() : array_values(array_map('strval', $terms));
            $rendered = do_blocks((string)$post->post_content);
            if (trim(wp_strip_all_tags($rendered)) === '') {
                $rendered = sprintf(
                    '<article><h1>%s</h1><p>%s</p></article>',
                    esc_html(get_the_title($post)),
                    esc_html((string)$post->post_excerpt)
                );
            }
            $documents[] = array(
                'ref' => (string)$post->ID,
                'title' => get_the_title($post),
                'html' => $rendered,
                'url' => get_permalink($post),
                'terms' => $terms,
                'missing_description' => $missingDescription,
                'missing_keywords' => $missingKeywords,
            );
            $requested[$post->ID] = true;
        }

        $results = License::getInstance()->generateMetaDocuments($documents);
        if (is_wp_error($results)) {
            return $results;
        }

        $updatedIds = array();
        $failedIds = array();
        $errors = array();
        $seen = array();
        foreach ($results as $result) {
            if (!is_array($result)) {
                continue;
            }
            $postId = absint($result['ref'] ?? 0);
            if (!$postId || !isset($requested[$postId])) {
                continue;
            }
            $seen[$postId] = true;
            if (!empty($result['error']) || !is_array($result['metadata'] ?? null)) {
                $failedIds[] = $postId;
                $errors[] = array('post_id' => $postId, 'code' => $this->errorCode($result));
                continue;
            }

            // Re-read immediately before writing so concurrent editor changes win.
            $meta = $this->metaFor($postId);
            $changed = false;
            if (!$this->hasValue($meta['description'] ?? null)) {
                $description = sanitize_text_field((string)($result['metadata']['description'] ?? ''));
                $description = mb_substr(trim($description), 0, 160);
                if ($description !== '') {
                    $meta['description'] = $description;
                    $changed = true;
                }
            }
            if (!$this->hasValue($meta['keywords'] ?? null)) {
                $keywords = $this->sanitizeKeywords($result['metadata']['keywords'] ?? array());
                if ($keywords !== '') {
                    $meta['keywords'] = $keywords;
                    $changed = true;
                }
            }

            if (!$changed) {
                if (!$this->hasValue($meta['description'] ?? null) || !$this->hasValue($meta['keywords'] ?? null)) {
                    $failedIds[] = $postId;
                    $errors[] = array('post_id' => $postId, 'code' => 'META_GENERATION_EMPTY_RESULT');
                }
                continue;
            }
            if (update_post_meta($postId, self::META_KEY, $meta) === false) {
                $failedIds[] = $postId;
                $errors[] = array('post_id' => $postId, 'code' => 'META_GENERATION_SAVE_FAILED');
                continue;
            }
            RemoteAnalysisAdapter::clearCachedResults($postId);
            $updatedIds[] = $postId;
        }

        foreach (array_keys($requested) as $postId) {
            if (!isset($seen[$postId])) {
                $failedIds[] = $postId;
                $errors[] = array('post_id' => $postId, 'code' => 'META_GENERATION_RESPONSE_MISSING');
            }
        }

        return $this->response(count($posts), $updatedIds, $failedIds, $errors, $excludedIds, $includedIds);
    }

    private function response(int $attempted, array $updatedIds, array $failedIds, array $errors, array $excludedIds, array $includedIds): array
    {
        $failedIds = array_values(array_unique(array_map('absint', $failedIds)));
        $skip = array_values(array_unique(array_merge($excludedIds, $failedIds)));
        return array(
            'attempted' => $attempted,
            'updated' => count($updatedIds),
            'updated_ids' => array_values($updatedIds),
            'failed_ids' => $failedIds,
            'errors' => $errors,
            'remaining' => $this->status(),
            'done' => $this->missingPosts(1, $skip, $includedIds) === array(),
        );
    }

    /** @return array<int, \WP_Post> */
    private function missingPosts(int $limit, array $excludedIds = array(), array $includedIds = array()): array
    {
        $queryArgs = array(
            'post_type' => array('post', 'page'),
            'post_status' => 'publish',
            'numberposts' => -1,
            'orderby' => 'ID',
            'order' => 'ASC',
        );
        if ($includedIds !== array()) {
            $queryArgs['post__in'] = $includedIds;
        }
        $posts = get_posts($queryArgs);
        $excludedLookup = array_fill_keys(array_map('absint', $excludedIds), true);
        $missing = array();
        foreach ($posts as $post) {
            if (isset($excludedLookup[$post->ID])) {
                continue;
            }
            $meta = $this->metaFor($post->ID);
            if ($this->hasValue($meta['description'] ?? null) && $this->hasValue($meta['keywords'] ?? null)) {
                continue;
            }
            $missing[] = $post;
            if ($limit > 0 && count($missing) >= $limit) {
                break;
            }
        }
        return $missing;
    }

    private function metaFor(int $postId): array
    {
        $meta = get_post_meta($postId, self::META_KEY, true);
        return is_array($meta) ? $meta : array();
    }

    private function hasValue($value): bool
    {
        if (is_array($value)) {
            return array_filter($value, fn($item): bool => $this->hasValue($item)) !== array();
        }
        return trim((string)$value) !== '';
    }

    private function sanitizeKeywords($value): string
    {
        $items = is_array($value) ? $value : explode(',', (string)$value);
        $keywords = array();
        foreach ($items as $item) {
            $keyword = sanitize_text_field((string)$item);
            $keyword = trim(preg_replace('/\s+/u', ' ', $keyword) ?? $keyword, " \t\n\r\0\x0B,;");
            if ($keyword === '' || mb_strlen($keyword) > 60) {
                continue;
            }
            $keywords[mb_strtolower($keyword)] = $keyword;
            if (count($keywords) >= 8) {
                break;
            }
        }
        return implode(', ', array_values($keywords));
    }

    private function errorCode(array $result): string
    {
        $error = is_array($result['error'] ?? null) ? $result['error'] : array();
        return sanitize_key((string)($error['code'] ?? 'META_GENERATION_FAILED')) ?: 'META_GENERATION_FAILED';
    }
}
