<?php

namespace Raschgroup\SeoSuite;

/** Coordinates API-side metadata generation and safe WordPress persistence. */
final class MetaGeneration
{
    private const META_KEY = '_rsosesu_meta';
    private const HISTORY_KEY = '_rsosesu_optimization_history';

    public function preview(int $postId, bool $forceRefresh = false)
    {
        $post = $postId ? get_post($postId) : null;
        if (!$post instanceof \WP_Post || $post->post_status !== 'publish') {
            return new \WP_Error('invalid_post', 'The requested published post does not exist.', array('status' => 404));
        }
        $meta = $this->metaFor($postId);
        $documents = array($this->documentFor($post, true));
        $results = License::getInstance()->generateMetaDocuments($documents);
        if (is_wp_error($results)) {
            return $results;
        }
        $results = AiSuggestions::getInstance()->refineMetaDocuments($documents, $results, $forceRefresh);
        $result = is_array($results[0] ?? null) ? $results[0] : array();
        if (!empty($result['error']) || !is_array($result['metadata'] ?? null)) {
            return new \WP_Error($this->errorCode($result), 'A metadata suggestion could not be generated for this page.', array('status' => 422));
        }
        $current = $this->snapshot($meta);
        if (!$this->hasValue($current['title'])) {
            $current['title'] = sanitize_text_field(get_the_title($post));
        }
        $suggested = array(
            'title' => sanitize_text_field((string)($result['metadata']['title'] ?? '')),
            'description' => sanitize_text_field((string)($result['metadata']['description'] ?? '')),
            'keywords' => $this->sanitizeKeywords($result['metadata']['keywords'] ?? array()),
        );
        return array(
            'post_id' => $postId,
            'title' => get_the_title($post),
            'current' => $current,
            'suggested' => $suggested,
            'alternatives' => array(
                'title' => array_values(array_filter(array_map('sanitize_text_field', (array)($result['_alternatives']['title'] ?? array())))),
                'description' => array_values(array_filter(array_map('sanitize_text_field', (array)($result['_alternatives']['description'] ?? array())))),
                'keywords' => array_values(array_filter(array_map(array($this, 'sanitizeKeywords'), (array)($result['_alternatives']['keywords'] ?? array())))),
            ),
            'changed' => array(
                'title' => $suggested['title'] !== '' && $this->normalized($current['title']) !== $this->normalized($suggested['title']),
                'description' => $suggested['description'] !== '' && $this->normalized($current['description']) !== $this->normalized($suggested['description']),
                'keywords' => $suggested['keywords'] !== '' && !$this->keywordSetsEqual($current['keywords'], $suggested['keywords']),
            ),
            'missing' => array(
                'title' => !$this->hasValue($current['title']),
                'description' => !$this->hasValue($current['description']),
                'keywords' => !$this->hasValue($current['keywords']),
            ),
            'expected_hash' => $this->metadataHash($post, $meta),
            'suggestion_engine' => sanitize_key((string)($result['_suggestion_engine'] ?? 'rules')),
            'ai_enabled' => AiSuggestions::getInstance()->enabled(),
            'ai_fallback' => is_array($result['_ai_fallback'] ?? null) ? $result['_ai_fallback'] : null,
        );
    }

    public function applySuggestion(int $postId, array $input)
    {
        $post = $postId ? get_post($postId) : null;
        if (!$post instanceof \WP_Post || !current_user_can('edit_post', $postId)) {
            return new \WP_Error('forbidden', 'You are not allowed to update this page.', array('status' => 403));
        }
        $meta = $this->metaFor($postId);
        $expectedHash = sanitize_text_field((string)($input['expected_hash'] ?? ''));
        if (!preg_match('/^[a-f0-9]{64}$/', $expectedHash) || !hash_equals($this->metadataHash($post, $meta), $expectedHash)) {
            return new \WP_Error('metadata_changed', 'The page metadata changed after the suggestion was generated. Review a fresh suggestion.', array('status' => 409));
        }

        $before = $this->snapshot($meta);
        $fields = array();
        if (!empty($input['apply_title'])) {
            $title = sanitize_text_field((string)($input['title'] ?? ''));
            if ($title !== '' && $this->normalized($before['title']) !== $this->normalized($title)) {
                $meta['title'] = $title;
                $fields[] = 'SEO title';
            }
        }
        if (!empty($input['apply_description'])) {
            $description = sanitize_text_field((string)($input['description'] ?? ''));
            if ($description !== '' && $this->normalized($before['description']) !== $this->normalized($description)) {
                $meta['description'] = $description;
                $fields[] = 'meta description';
            }
        }
        if (!empty($input['apply_keywords'])) {
            $keywords = $this->sanitizeKeywords($input['keywords'] ?? '');
            if ($keywords !== '' && !$this->keywordSetsEqual($before['keywords'], $keywords)) {
                $meta['keywords'] = $keywords;
                $fields[] = 'focus keywords';
            }
        }
        if ($fields === array()) {
            return new \WP_Error('metadata_no_changes', 'Select at least one metadata suggestion that differs from the current value.', array('status' => 422));
        }
        update_post_meta($postId, self::META_KEY, $meta);
        $after = $this->snapshot($meta);
        $history = get_post_meta($postId, self::HISTORY_KEY, true);
        $history = is_array($history) ? $history : array();
        array_unshift($history, array(
            'action' => 'apply',
            'applied_at' => current_time('mysql'),
            'user_id' => get_current_user_id(),
            'query' => 'Crawler and analysis metadata suggestion',
            'plan_id' => 'metadata-' . wp_generate_uuid4(),
            'summary' => 'Applied a reviewed metadata suggestion generated from the page title, headings, taxonomy and meaningful content.',
            'suggestion_engine' => ($input['suggestion_engine'] ?? '') === 'ai' ? 'ai' : 'rules',
            'fields' => $fields,
            'before' => $before,
            'after' => $after,
        ));
        update_post_meta($postId, self::HISTORY_KEY, array_slice($history, 0, 10));
        RemoteAnalysisAdapter::clearCachedResults($postId);
        return array('updated' => true, 'fields' => $fields, 'metadata' => $after);
    }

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
            $documents[] = $this->documentFor($post, false, $missingDescription, $missingKeywords);
            $requested[$post->ID] = true;
        }

        $results = License::getInstance()->generateMetaDocuments($documents);
        if (is_wp_error($results)) {
            return $results;
        }
        // Bulk completion can continue through several batches after one click.
        // Keep it deterministic so it never spends multiple provider requests
        // without an individual preview and review for each page.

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
                $description = trim(sanitize_text_field((string)($result['metadata']['description'] ?? '')));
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

    private function documentFor(\WP_Post $post, bool $force = false, bool $missingDescription = false, bool $missingKeywords = false): array
    {
        $meta = $this->metaFor($post->ID);
        $terms = wp_get_post_terms($post->ID, get_object_taxonomies($post->post_type), array('fields' => 'names'));
        $terms = is_wp_error($terms) ? array() : array_values(array_map('strval', $terms));
        $rendered = do_blocks((string)$post->post_content);
        if (trim(wp_strip_all_tags($rendered)) === '') {
            $rendered = sprintf('<article><h1>%s</h1><p>%s</p></article>', esc_html(get_the_title($post)), esc_html((string)$post->post_excerpt));
        }
        return array(
            'ref' => (string)$post->ID,
            'title' => get_the_title($post),
            'current_title' => trim((string)($meta['title'] ?? '')),
            'current_description' => trim((string)($meta['description'] ?? '')),
            'current_keywords' => trim((string)($meta['keywords'] ?? '')),
            'html' => $rendered,
            'url' => get_permalink($post),
            'terms' => $terms,
            'missing_title' => $force,
            'missing_description' => $force || $missingDescription,
            'missing_keywords' => $force || $missingKeywords,
        );
    }

    private function snapshot(array $meta): array
    {
        return array(
            'title' => sanitize_text_field((string)($meta['title'] ?? '')),
            'description' => sanitize_text_field((string)($meta['description'] ?? '')),
            'keywords' => sanitize_text_field((string)($meta['keywords'] ?? '')),
        );
    }

    private function metadataHash(\WP_Post $post, array $meta): string
    {
        return hash('sha256', (string)wp_json_encode(array(
            'modified' => $post->post_modified_gmt,
            'title' => (string)($meta['title'] ?? ''),
            'description' => (string)($meta['description'] ?? ''),
            'keywords' => (string)($meta['keywords'] ?? ''),
        )));
    }

    private function normalized(string $value): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/u', ' ', $value) ?? $value));
    }

    private function keywordSetsEqual(string $left, string $right): bool
    {
        $normalize = function (string $value): array {
            $items = array_values(array_unique(array_filter(array_map(
                static fn(string $item): string => mb_strtolower(trim($item)),
                preg_split('/\s*,\s*/u', $value) ?: array()
            ))));
            sort($items);
            return $items;
        };
        return $normalize($left) === $normalize($right);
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
            if (count($keywords) >= 6) {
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
