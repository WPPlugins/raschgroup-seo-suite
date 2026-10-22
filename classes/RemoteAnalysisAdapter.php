<?php

namespace Raschgroup\SeoSuite;

use WP_Error;

/**
 * WordPress-only adapter for the remote RSO crawler.
 * It owns post lookup, delta detection and local caching; it never evaluates
 * SEO rules. Those rules exist only in the RSO API controller.
 */
class RemoteAnalysisAdapter
{
    private const CACHE_TTL = 21600;
    public const HOMEPAGE_REF = 'home';
    public const CATEGORY_REF_PREFIX = 'category:';
    public const TERM_REF_PREFIX = 'term:';
    public const ARCHIVE_REF_PREFIX = 'archive:';
    private static bool $filtersRegistered = false;

    public function __construct()
    {
        if (self::$filtersRegistered) {
            return;
        }
        add_filter('rsosesu-get_page_seo', array($this, 'getRemotePageSeo'), 10, 3);
        add_filter('rsosesu-get_pages_seo', array($this, 'getRemotePagesSeo'), 10, 2);
        self::$filtersRegistered = true;
    }

    /** Compatibility bridge for reports that still request the old filter. */
    public function getRemotePageSeo($unused, $type = null, $withCurl = true)
    {
        $pageData = is_array($unused) ? $unused : array();
        $postId = absint($pageData['post_id'] ?? 0);
        $results = $postId ? $this->analyzePosts(array($postId)) : array();
        if (is_wp_error($results)) {
            return $results;
        }
        return $results[$postId] ?? array();
    }

    /** Compatibility bridge for all PDF/XML crawler reports. */
    public function getRemotePagesSeo($unused = null, $postIds = null)
    {
        if (is_array($postIds) && $postIds !== array()) {
            $results = array();
            $postIds = array_values(array_filter(array_unique(array_map('absint', $postIds))));
            foreach (array_chunk($postIds, 25) as $batch) {
                $batchResults = $this->analyzePosts($batch);
                if (is_wp_error($batchResults)) {
                    return $batchResults;
                }
                $results += $batchResults;
            }
        } else {
            $results = $this->analyzePublishedPosts();
        }
        if (is_wp_error($results)) {
            return $results;
        }
        $grouped = array();
        foreach ($results as $result) {
            if (!ctype_digit((string)($result['post_ref'] ?? ''))) {
                // Legacy PDF/XML exports currently require a real post ID.
                continue;
            }
            $type = get_post_type($result['post_id']) ?: 'post';
            $grouped[$type][] = $result;
        }
        return $grouped;
    }

    public function analyzePosts(array $postIds)
    {
        $results = array();
        $documents = array();
        $useRenderedPage = $this->usesRenderedPage();

        foreach (array_slice(array_unique(array_map('absint', $postIds)), 0, 25) as $postId) {
            $post = get_post($postId);
            if (!$post || $post->post_status !== 'publish') {
                continue;
            }

            $isPostsPage = $postId === (int)get_option('page_for_posts') && get_option('show_on_front') === 'page';
            $renderedPage = $useRenderedPage || $isPostsPage;
            $theme = wp_get_theme();
            $hash = hash('sha256', (string)wp_json_encode(array(
                'title' => $post->post_title,
                'content' => $post->post_content,
                'modified' => $post->post_modified_gmt,
                'permalink' => get_permalink($post),
                'meta' => get_post_meta($postId),
                'thumbnail' => get_post_thumbnail_id($postId),
                'theme' => $theme->get_stylesheet() . ':' . $theme->get('Version'),
                'rsosesu_options' => get_option('rsosesu_options'),
                'analysis_source' => $renderedPage ? 'rendered' : 'content',
                'contract' => 9,
            )));
            if ($isPostsPage) {
                // Recheck the rendered posts index after enabling its RSO head metadata.
                $hash = hash('sha256', $hash . ':posts-page-head-meta-v1');
            }
            $cached = get_transient($this->cacheKey($postId));
            if (is_array($cached) && ($cached['hash'] ?? '') === $hash && isset($cached['analysis'])) {
                $results[$postId] = $this->withWordPressContext($post, $cached['analysis']);
                continue;
            }

            $documents[] = array(
                'ref' => (string)$postId,
                'title' => get_the_title($post),
                'html' => $renderedPage ? '' : (string)$post->post_content,
                'url' => get_permalink($post),
                'fetch_rendered' => $renderedPage,
                'is_front_page' => (int)get_option('page_on_front') === $postId,
                '_hash' => $hash,
            );
        }

        if ($documents !== array()) {
            $apiDocuments = array_map(static function (array $document): array {
                unset($document['_hash']);
                return $document;
            }, $documents);
            $remoteResults = License::getInstance()->analyzeDocuments($apiDocuments);
            if (is_wp_error($remoteResults)) {
                return $remoteResults;
            }

            $hashes = array_column($documents, '_hash', 'ref');
            $documentErrors = array();
            foreach ($remoteResults as $remoteResult) {
                $postId = absint($remoteResult['ref'] ?? 0);
                if (!empty($remoteResult['error'])) {
                    $error = is_array($remoteResult['error']) ? $remoteResult['error'] : array();
                    $documentErrors[] = new WP_Error(
                        'premium_document_failed',
                        (string)($error['code'] ?? 'Premium analysis failed for one document.'),
                        array('status' => (int)($error['status'] ?? 422), 'post_id' => $postId)
                    );
                    continue;
                }
                $post = $postId ? get_post($postId) : null;
                $analysis = $remoteResult['analysis'] ?? null;
                if (!$post || !is_array($analysis) || !isset($hashes[(string)$postId])) {
                    continue;
                }
                set_transient($this->cacheKey($postId), array('hash' => $hashes[(string)$postId], 'analysis' => $analysis), self::CACHE_TTL);
                $results[$postId] = $this->withWordPressContext($post, $analysis);
            }

            if ($results === array() && $documentErrors !== array()) {
                return $documentErrors[0];
            }
        }

        return $results;
    }

    /** Analyses a posts-page homepage that has no backing WP_Post object. */
    public function analyzeHomepage()
    {
        if ((int)get_option('page_on_front') > 0) {
            return array();
        }

        $url = home_url('/');
        $theme = wp_get_theme();
        $latestPosts = get_posts(array(
            'post_type' => 'post',
            'post_status' => 'publish',
            'numberposts' => 1,
            'orderby' => 'modified',
            'order' => 'DESC',
            'fields' => 'ids',
        ));
        $latestModified = '';
        if (!empty($latestPosts[0])) {
            $latestModified = (string)get_post_modified_time('U', true, (int)$latestPosts[0]);
        }
        $hash = hash('sha256', (string)wp_json_encode(array(
            'url' => $url,
            'title' => get_bloginfo('name'),
            'show_on_front' => get_option('show_on_front'),
            'latest_modified' => $latestModified,
            'theme' => $theme->get_stylesheet() . ':' . $theme->get('Version'),
            'rsosesu_options' => get_option('rsosesu_options'),
            'home_description' => ArchiveSeo::description('home'),
            'contract' => 9,
        )));
        $cached = get_transient($this->homepageCacheKey());
        if (is_array($cached) && ($cached['hash'] ?? '') === $hash && isset($cached['analysis'])) {
            return array(self::HOMEPAGE_REF => $this->withHomepageContext($cached['analysis']));
        }

        $remoteResults = License::getInstance()->analyzeDocuments(array(array(
            'ref' => self::HOMEPAGE_REF,
            'title' => get_bloginfo('name') ?: __('Homepage', 'raschgroup-seo-suite'),
            'html' => '',
            'url' => $url,
            'fetch_rendered' => true,
            'is_front_page' => true,
        )));
        if (is_wp_error($remoteResults)) {
            return $remoteResults;
        }
        $remoteResult = null;
        foreach ($remoteResults as $candidate) {
            if (is_array($candidate) && (string)($candidate['ref'] ?? '') === self::HOMEPAGE_REF) {
                $remoteResult = $candidate;
                break;
            }
        }
        if (!is_array($remoteResult) || !empty($remoteResult['error']) || !is_array($remoteResult['analysis'] ?? null)) {
            $error = is_array($remoteResult['error'] ?? null) ? $remoteResult['error'] : array();
            return new WP_Error(
                'premium_homepage_failed',
                (string)($error['code'] ?? 'The rendered homepage could not be analysed.'),
                array('status' => (int)($error['status'] ?? 422))
            );
        }

        set_transient($this->homepageCacheKey(), array('hash' => $hash, 'analysis' => $remoteResult['analysis']), self::CACHE_TTL);
        return array(self::HOMEPAGE_REF => $this->withHomepageContext($remoteResult['analysis']));
    }

    /** Compatibility wrapper for category-only callers. */
    public function analyzeCategories(array $termIds = array())
    {
        $terms = $termIds === array()
            ? get_terms(array('taxonomy' => 'category', 'hide_empty' => true))
            : array_map('get_category', array_slice(array_unique(array_map('absint', $termIds)), 0, 25));
        return $this->analyzeTerms($terms);
    }

    /** Analyse public taxonomy archive URLs as terms, never as post IDs. */
    public function analyzeTerms($terms = null)
    {
        if ($terms === null) {
            $taxonomies = get_taxonomies(array('public' => true, 'show_ui' => true), 'names');
            $terms = get_terms(array('taxonomy' => array_values($taxonomies), 'hide_empty' => true));
        }
        if (is_wp_error($terms)) {
            return $terms;
        }

        $results = array();
        foreach (array_chunk(array_filter($terms, static fn($term): bool => $term instanceof \WP_Term), 25) as $batch) {
            $documents = array();
            $pending = array();
            foreach ($batch as $term) {
                $ref = self::termRef($term);
                $url = get_term_link($term);
                if (is_wp_error($url)) {
                    continue;
                }
                $hash = hash('sha256', (string)wp_json_encode(array(
                    'url' => $url,
                    'name' => $term->name,
                    'taxonomy' => $term->taxonomy,
                    'description' => CategorySeo::description($term),
                    'count' => $term->count,
                    'theme' => wp_get_theme()->get_stylesheet(),
                    'contract' => 1,
                )));
                $cached = get_transient(self::termCacheKey($term));
                if (is_array($cached) && ($cached['hash'] ?? '') === $hash && is_array($cached['analysis'] ?? null)) {
                    $results[$ref] = $this->withTermContext($term, $cached['analysis']);
                    continue;
                }
                $pending[$ref] = array('term' => $term, 'hash' => $hash);
                $documents[] = array(
                    'ref' => $ref,
                    'title' => $term->name,
                    'html' => '',
                    'url' => $url,
                    'fetch_rendered' => true,
                    'is_front_page' => false,
                );
            }
            if ($documents === array()) {
                continue;
            }
            $remoteResults = License::getInstance()->analyzeDocuments($documents);
            if (is_wp_error($remoteResults)) {
                return $remoteResults;
            }
            foreach ($remoteResults as $result) {
                $ref = (string)($result['ref'] ?? '');
                if (!isset($pending[$ref]) || !empty($result['error']) || !is_array($result['analysis'] ?? null)) {
                    continue;
                }
                $term = $pending[$ref]['term'];
                set_transient(self::termCacheKey($term), array(
                    'hash' => $pending[$ref]['hash'],
                    'analysis' => $result['analysis'],
                ), self::CACHE_TTL);
                $results[$ref] = $this->withTermContext($term, $result['analysis']);
            }
        }
        return $results;
    }

    private function withTermContext(\WP_Term $term, array $analysis): array
    {
        $crawler = is_array($analysis['crawler'] ?? null) ? $analysis['crawler'] : array();
        $ref = self::termRef($term);
        $crawler['post_title'] = array('value' => $term->name);
        $crawler['content_words_count'] = $crawler['content_words_count'] ?? array('value' => 0);
        $crawler['content_length'] = $crawler['content_length'] ?? 0;
        $crawler['has_description'] = $crawler['has_description'] ?? array('value' => false);
        $crawler['has_keywords'] = $crawler['has_keywords'] ?? array('value' => false);
        $crawler['post_id'] = $term->term_id;
        $crawler['post_ref'] = $ref;
        $crawler['post_permalink'] = get_term_link($term);
        $crawler['post_edit_url'] = get_edit_term_link($term->term_id, $term->taxonomy) ?: '';
        $crawler['more_info_url'] = admin_url('admin.php?page=rsosesu_crawler&action=more_details&ref=' . rawurlencode($ref));
        $crawler['premium_score'] = $analysis['score'] ?? null;
        $crawler['premium_issues'] = $analysis['issues'] ?? array();
        $crawler['premium_criteria'] = $analysis['criteria'] ?? ($crawler['criteria'] ?? array());
        $crawler['premium_criteria_summary'] = $analysis['criteria_summary'] ?? ($crawler['criteria_summary'] ?? array());
        $crawler['premium_criteria_contract'] = $analysis['criteria_contract'] ?? null;
        return $crawler;
    }

    public static function termRef(\WP_Term $term): string
    {
        return $term->taxonomy === 'category'
            ? self::CATEGORY_REF_PREFIX . $term->term_id
            : self::TERM_REF_PREFIX . $term->taxonomy . ':' . $term->term_id;
    }

    private static function termCacheKey(\WP_Term $term): string
    {
        return 'rsosesu_remote_analysis_v9_term_' . $term->taxonomy . '_' . $term->term_id;
    }

    public static function clearTermCache(\WP_Term $term): void
    {
        delete_transient(self::termCacheKey($term));
        if ($term->taxonomy === 'category') {
            delete_transient('rsosesu_remote_analysis_v9_category_' . $term->term_id);
        }
    }

    /** Analyse public custom-post-type archives without a backing post ID. */
    public function analyzeArchives(array $types = array())
    {
        $available = array_filter(
            get_post_types(array('public' => true), 'objects'),
            static fn($type): bool => (bool)$type->has_archive
        );
        $types = $types === array() ? array_keys($available) : array_intersect($types, array_keys($available));
        $results = array();
        foreach (array_chunk($types, 25) as $batch) {
            $documents = array();
            $pending = array();
            foreach ($batch as $type) {
                $url = get_post_type_archive_link($type);
                if (!$url) {
                    continue;
                }
                $ref = self::ARCHIVE_REF_PREFIX . $type;
                $description = ArchiveSeo::description('post_type:' . $type);
                $latest = get_posts(array('post_type' => $type, 'post_status' => 'publish', 'numberposts' => 1, 'orderby' => 'modified', 'order' => 'DESC', 'fields' => 'ids'));
                $hash = hash('sha256', (string)wp_json_encode(array(
                    'url' => $url,
                    'description' => $description,
                    'latest_modified' => $latest ? get_post_modified_time('U', true, $latest[0]) : '',
                    'theme' => wp_get_theme()->get_stylesheet(),
                    'contract' => 1,
                )));
                $cached = get_transient(self::archiveCacheKey($type));
                if (is_array($cached) && ($cached['hash'] ?? '') === $hash && is_array($cached['analysis'] ?? null)) {
                    $results[$ref] = $this->withArchiveContext($available[$type], $url, $cached['analysis']);
                    continue;
                }
                $pending[$ref] = array('type' => $type, 'url' => $url, 'hash' => $hash);
                $documents[] = array('ref' => $ref, 'title' => $available[$type]->labels->name, 'html' => '', 'url' => $url, 'fetch_rendered' => true, 'is_front_page' => false);
            }
            if ($documents === array()) {
                continue;
            }
            $remoteResults = License::getInstance()->analyzeDocuments($documents);
            if (is_wp_error($remoteResults)) {
                return $remoteResults;
            }
            foreach ($remoteResults as $result) {
                $ref = (string)($result['ref'] ?? '');
                if (!isset($pending[$ref]) || !empty($result['error']) || !is_array($result['analysis'] ?? null)) {
                    continue;
                }
                $entry = $pending[$ref];
                set_transient(self::archiveCacheKey($entry['type']), array('hash' => $entry['hash'], 'analysis' => $result['analysis']), self::CACHE_TTL);
                $results[$ref] = $this->withArchiveContext($available[$entry['type']], $entry['url'], $result['analysis']);
            }
        }
        return $results;
    }

    private function withArchiveContext(\WP_Post_Type $type, string $url, array $analysis): array
    {
        $crawler = is_array($analysis['crawler'] ?? null) ? $analysis['crawler'] : array();
        $ref = self::ARCHIVE_REF_PREFIX . $type->name;
        $crawler['post_title'] = array('value' => $type->labels->name);
        $crawler['content_words_count'] = $crawler['content_words_count'] ?? array('value' => 0);
        $crawler['content_length'] = $crawler['content_length'] ?? 0;
        $crawler['has_description'] = $crawler['has_description'] ?? array('value' => false);
        $crawler['has_keywords'] = $crawler['has_keywords'] ?? array('value' => false);
        $crawler['post_id'] = null;
        $crawler['post_ref'] = $ref;
        $crawler['post_permalink'] = $url;
        $crawler['post_edit_url'] = admin_url('admin.php?page=rsosesu_archive_seo');
        $crawler['more_info_url'] = admin_url('admin.php?page=rsosesu_crawler&action=more_details&ref=' . rawurlencode($ref));
        $crawler['premium_score'] = $analysis['score'] ?? null;
        $crawler['premium_issues'] = $analysis['issues'] ?? array();
        $crawler['premium_criteria'] = $analysis['criteria'] ?? ($crawler['criteria'] ?? array());
        $crawler['premium_criteria_summary'] = $analysis['criteria_summary'] ?? ($crawler['criteria_summary'] ?? array());
        $crawler['premium_criteria_contract'] = $analysis['criteria_contract'] ?? null;
        return $crawler;
    }

    private static function archiveCacheKey(string $type): string
    {
        return 'rsosesu_remote_analysis_v9_archive_' . $type;
    }

    public static function clearArchiveCache(string $type): void
    {
        delete_transient(self::archiveCacheKey($type));
    }

    /** Loads all published, supported content in API-safe batches. */
    public function analyzePublishedPosts()
    {
        $ids = get_posts(array('post_type' => 'any', 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids'));
        $all = array();
        foreach (array_chunk(array_map('absint', $ids), 25) as $batch) {
            $result = $this->analyzePosts($batch);
            if (is_wp_error($result)) {
                return $result;
            }
            $all += $result;
        }
        if ((int)get_option('page_on_front') === 0) {
            $homepage = $this->analyzeHomepage();
            if (is_wp_error($homepage)) {
                return $homepage;
            }
            $all = $homepage + $all;
        }
        return $all;
    }

    private function withHomepageContext(array $analysis): array
    {
        $crawler = is_array($analysis['crawler'] ?? null) ? $analysis['crawler'] : array();
        if (!isset($crawler['post_title'])) {
            $crawler['post_title'] = array('value' => get_bloginfo('name') ?: __('Homepage', 'raschgroup-seo-suite'));
        }
        $crawler['post_id'] = self::HOMEPAGE_REF;
        $crawler['post_ref'] = self::HOMEPAGE_REF;
        $crawler['post_permalink'] = home_url('/');
        $crawler['post_edit_url'] = '';
        $crawler['more_info_url'] = admin_url('admin.php?page=rsosesu_crawler&action=more_details&ref=' . self::HOMEPAGE_REF);
        $crawler['premium_score'] = $analysis['score'] ?? null;
        $crawler['premium_issues'] = $analysis['issues'] ?? array();
        $crawler['premium_criteria'] = $analysis['criteria'] ?? ($crawler['criteria'] ?? array());
        $crawler['premium_criteria_summary'] = $analysis['criteria_summary'] ?? ($crawler['criteria_summary'] ?? array());
        $crawler['premium_criteria_contract'] = $analysis['criteria_contract'] ?? null;
        $crawler['has_keywords'] = $crawler['has_keywords'] ?? false;
        $crawler['has_description'] = $crawler['has_description'] ?? false;
        return $crawler;
    }

    private function withWordPressContext(\WP_Post $post, array $analysis): array
    {
        $crawler = is_array($analysis['crawler'] ?? null) ? $analysis['crawler'] : array();
        if (isset($crawler['anchors']['value']) && is_array($crawler['anchors']['value'])) {
            foreach ($crawler['anchors']['value'] as &$anchor) {
                if (is_array($anchor)) {
                    $anchor['curlData'] = array_merge(array('status' => null, 'http_status' => null, 'curl_error' => null), is_array($anchor['curlData'] ?? null) ? $anchor['curlData'] : array());
                }
            }
            unset($anchor);
        }
        if (isset($crawler["images"]["value"]) && is_array($crawler["images"]["value"])) {
            foreach ($crawler["images"]["value"] as &$image) {
                if (!is_array($image)) { continue; }
                $imageId = attachment_url_to_postid((string)($image["src"] ?? ""));
                if (!$imageId) { continue; }
                $image["title"] = $image["title"] ?: get_the_title($imageId);
                $image["alt"] = $image["alt"] ?: (string)get_post_meta($imageId, "_wp_attachment_image_alt", true);
                $metadata = wp_get_attachment_metadata($imageId);
                if (is_array($metadata) && !empty($metadata["width"]) && !empty($metadata["height"])) {
                    $image["image_size"] = array(0 => (int)$metadata["width"], 1 => (int)$metadata["height"], 3 => "width=\"" . (int)$metadata["width"] . "\" height=\"" . (int)$metadata["height"] . "\"", "mime" => (string)get_post_mime_type($imageId));
                }
            }
            unset($image);
        }
        $thumbnailId = get_post_thumbnail_id($post);
        $thumbnailUrl = $thumbnailId ? get_the_post_thumbnail_url($post, 'full') : false;
        if ($thumbnailUrl) {
            $hasThumbnail = false;
            foreach ((array)($crawler['images']['value'] ?? array()) as $image) {
                if (is_array($image) && (string)($image['src'] ?? '') === (string)$thumbnailUrl) {
                    $hasThumbnail = true;
                    break;
                }
            }
            if (!$hasThumbnail) {
                $metadata = wp_get_attachment_metadata($thumbnailId);
                $imageSize = is_array($metadata) && !empty($metadata['width']) && !empty($metadata['height'])
                    ? array(0 => (int)$metadata['width'], 1 => (int)$metadata['height'], 3 => 'width="' . (int)$metadata['width'] . '" height="' . (int)$metadata['height'] . '"', 'mime' => (string)get_post_mime_type($thumbnailId))
                    : null;
                $crawler['images']['value'][] = array(
                    'src' => $thumbnailUrl,
                    'title' => get_the_title($thumbnailId),
                    'alt' => (string)get_post_meta($thumbnailId, '_wp_attachment_image_alt', true),
                    'image_size' => $imageSize,
                );
                $crawler['images']['class'] = array('class' => 'tb-bg-success', 'status' => 'good');
            }
        }
        $metaEditUrl = admin_url("post.php?post=" . $post->ID . "&action=edit&section=seo&part=_rsosesu_meta&type=editor");
        $metaEditLink = " <a href=\"" . esc_url($metaEditUrl) . "\" target=\"_blank\" rel=\"noopener\" data-section=\"seo\" class=\"navigate-page-edit index-links\">Edit in the RSO SEO tab</a>";
        if (empty($crawler["keywords"]) || !is_array($crawler["keywords"])) {
            $crawler["keywords"] = array(array("class" => "tb-bg-danger", "status" => "no keywords", "value" => "no keywords"));
        }

        foreach (array("descriptions", "keywords") as $field) {
            if (isset($crawler[$field]) && is_array($crawler[$field])) {
                foreach ($crawler[$field] as &$item) {
                    if (is_array($item)) {
                        $item["status"] = trim((string)($item["status"] ?? "")) . $metaEditLink;
                    }
                }
                unset($item);
            }
        }
        $crawler['post_id'] = $post->ID;
        $crawler['post_ref'] = (string)$post->ID;
        $crawler['post_permalink'] = get_permalink($post);
        $crawler['post_edit_url'] = admin_url('post.php?post=' . $post->ID . '&action=edit');
        $crawler['more_info_url'] = admin_url('admin.php?page=rsosesu_crawler&action=more_details&id=' . $post->ID);
        $crawler['enable_structured_data_url'] = admin_url('admin.php?page=rsosesu_settings&section=schema');
        $crawler['premium_score'] = $analysis['score'] ?? null;
        $crawler['premium_issues'] = $analysis['issues'] ?? array();
        $crawler['premium_criteria'] = $analysis['criteria'] ?? ($crawler['criteria'] ?? array());
        $crawler['premium_criteria_summary'] = $analysis['criteria_summary'] ?? ($crawler['criteria_summary'] ?? array());
        $crawler['premium_criteria_contract'] = $analysis['criteria_contract'] ?? null;
        return $crawler;
    }

    private function cacheKey(int $postId): string
    {
        return 'rsosesu_remote_analysis_v9_' . $postId;
    }

    private function homepageCacheKey(): string
    {
        return 'rsosesu_remote_analysis_v9_home';
    }

    private function usesRenderedPage(): bool
    {
        return Helper::getOption('analysis_source') !== 'content';
    }

    public static function clearCachedResults(?int $postId = null): void
    {
        // On a posts-page homepage, any content change can alter the rendered
        // document even though there is no dedicated homepage post ID.
        if ((int)get_option('page_on_front') === 0) {
            delete_transient('rsosesu_remote_analysis_v9_home');
        }

        $ids = $postId
            ? array($postId)
            : array_map('absint', get_posts(array('post_type' => 'any', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids')));
        foreach ($ids as $id) {
            foreach (range(2, 9) as $version) {
                delete_transient('rsosesu_remote_analysis_v' . $version . '_' . $id);
            }
        }

        if ($postId === null) {
            $terms = get_terms(array('taxonomy' => array_values(get_taxonomies(array('public' => true, 'show_ui' => true), 'names')), 'hide_empty' => false));
            if (!is_wp_error($terms)) {
                foreach ($terms as $term) {
                    self::clearTermCache($term);
                }
            }
            foreach (get_post_types(array('public' => true), 'objects') as $type) {
                if ($type->has_archive) {
                    self::clearArchiveCache($type->name);
                }
            }
            global $wpdb;
            $like = $wpdb->esc_like('_transient_rsosesu_remote_analysis_v') . '%';
            $timeoutLike = $wpdb->esc_like('_transient_timeout_rsosesu_remote_analysis_v') . '%';
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Finds only orphaned plugin transients for explicit cache cleanup.
            $optionNames = $wpdb->get_col($wpdb->prepare(
                'SELECT option_name FROM %i WHERE option_name LIKE %s OR option_name LIKE %s',
                $wpdb->options,
                $like,
                $timeoutLike
            ));
            foreach ($optionNames as $optionName) {
                delete_option($optionName);
            }
        }
    }
}
