<?php

namespace Raschgroup\SeoSuite;

use Raschgroup\SeoSuite\Helper;
use Raschgroup\SeoSuite\Schema;
use Raschgroup\SeoSuite\Constants;
use WP_REST_Request;

class Api
{

    /** Return display text without carrying encoded HTML entities into JSON. */
    private static function displayText($value): string
    {
        return trim(wp_strip_all_tags(wp_specialchars_decode((string)$value, ENT_QUOTES)));
    }

    public function permission_callback(WP_REST_Request $request)
    {

        $user = wp_get_current_user();
        $token = $request->get_header('X-WP-Nonce');

        if (!$user instanceof \WP_User || !$user->exists()) {
            return new \WP_Error('rest_forbidden', 'Authentication is required.', array('status' => 401));
        }
        if (!wp_verify_nonce($token, 'wp_rest')) {
            return new \WP_Error('rest_forbidden', 'A valid REST nonce is required.', array('status' => 403));
        }
        if (!current_user_can('edit_posts')) {
            return new \WP_Error('rest_forbidden', 'You are not allowed to use the RSO integration.', array('status' => 403));
        }

        return true;
    }

    public function registerEndpoints()
    {

        add_action('rest_api_init', function () {


            register_rest_route(
                'rsosesu_rest',
                '/constant',
                array(
                    'methods' => 'GET',
                    'callback' => array($this, 'getConstant'),
                    'permission_callback' => array($this, 'permission_callback'),

                )
            );
            register_rest_route(
                'rsosesu_rest',
                '/metadata',
                array(
                    'methods' => 'GET',
                    'callback' => array($this, 'getMetaData'),
                    'permission_callback' => array($this, 'permission_callback'),


                )
            );

            register_rest_route(
                'rsosesu_rest',
                '/schema',
                array(
                    'methods' => 'GET',
                    'callback' => array($this, 'getSchemaData'),
                    'permission_callback' => array($this, 'permission_callback'),

                )
            );

            register_rest_route(
                'rsosesu_rest',
                '/setting',
                array(
                    'methods' => 'GET',
                    'callback' => array($this, 'getSetting'),
                    'permission_callback' => array($this, 'permission_callback'),

                )
            );

            register_rest_route(
                'rsosesu_rest',
                '/event',
                array(
                    'methods' => 'POST',
                    'callback' => array($this, 'doEvent'),
                    'permission_callback' => array($this, 'permission_callback'),

                )
            );

            register_rest_route(
                'rsosesu_rest',
                '/seo',
                array(
                    'methods' => 'GET',
                    'callback' => array($this, 'getSeoData'),
                    'permission_callback' => array($this, 'permission_callback'),


                )
            );
            register_rest_route(
                'rsosesu_rest',
                '/strdata',
                array(
                    'methods' => 'GET',
                    'callback' => array($this, 'getStructuredData'),
                    'permission_callback' => array($this, 'permission_callback'),


                )
            );

            register_rest_route(
                'rsosesu_rest',
                '/option',
                array(
                    'methods' => 'GET',
                    'callback' => array($this, 'getOption'),
                    'permission_callback' => array($this, 'permission_callback'),

                )
            );

            register_rest_route(
                'rsosesu_rest',
                '/capability',
                array(
                    'methods' => 'GET',
                    'callback' => array($this, 'getCapability'),
                    'permission_callback' => array($this, 'permission_callback'),

                )
            );
            register_rest_route(
                'rsosesu_rest',
                '/premium-posts',
                array(
                    'methods' => 'GET',
                    'callback' => array($this, 'getPremiumPosts'),
                    'permission_callback' => array($this, 'permission_callback'),
                )
            );
            register_rest_route(
                'rsosesu_rest',
                '/premium-analysis',
                array(
                    'methods' => 'POST',
                    'callback' => array($this, 'getPremiumAnalysis'),
                    'permission_callback' => array($this, 'permission_callback'),
                )
            );
            register_rest_route(
                'rsosesu_rest',
                '/premium-crawl',
                array(
                    'methods' => 'POST',
                    'callback' => array($this, 'getPremiumCrawl'),
                    'permission_callback' => array($this, 'permission_callback'),
                )
            );
            register_rest_route(
                'rsosesu_rest',
                '/meta-generation-status',
                array(
                    'methods' => 'GET',
                    'callback' => array($this, 'getMetaGenerationStatus'),
                    'permission_callback' => array($this, 'permission_callback'),
                )
            );
            register_rest_route(
                'rsosesu_rest',
                '/meta-generation',
                array(
                    'methods' => 'POST',
                    'callback' => array($this, 'generateMetadata'),
                    'permission_callback' => array($this, 'permission_callback'),
                )
            );
            register_rest_route(
                'rsosesu_rest',
                '/meta-generation-preview',
                array(
                    'methods' => 'POST',
                    'callback' => array($this, 'previewMetadata'),
                    'permission_callback' => array($this, 'permission_callback'),
                )
            );
            register_rest_route(
                'rsosesu_rest',
                '/meta-generation-apply',
                array(
                    'methods' => 'POST',
                    'callback' => array($this, 'applyMetadataSuggestion'),
                    'permission_callback' => array($this, 'permission_callback'),
                )
            );
            register_rest_route(
                'rsosesu_rest',
                '/support',
                array(
                    'methods' => 'POST',
                    'callback' => array($this, 'submitSupportRequest'),
                    'permission_callback' => array($this, 'permission_callback'),
                )
            );
        });
    }



    public function getCapability(WP_REST_Request $request)
    {
        $capability = (string)$request->get_param('capability');
        $response = array();
        $capabilities = explode(',', $capability);
        $user = wp_get_current_user();


        foreach ($capabilities as $cap) {
            $cap = sanitize_key($cap);
            if ($cap !== 'manage_options') {
                return new \WP_Error('invalid_capability', 'This capability is not exposed by the RSO API.', array('status' => 400));
            }
            $response[$cap] = $user->has_cap($cap);
        }


        return $response;
    }

    /** Admin-only bridge; the API secret and installation key never reach JavaScript. */
    public function submitSupportRequest(WP_REST_Request $request)
    {
        if (!current_user_can('manage_options')) {
            return new \WP_Error('forbidden', 'You are not allowed to submit support requests.', array('status' => 403));
        }

        $email = sanitize_email((string)$request->get_param('email'));
        $message = sanitize_textarea_field((string)$request->get_param('message'));
        $diagnostics = sanitize_textarea_field((string)$request->get_param('diagnostics'));
        $website = sanitize_text_field((string)$request->get_param('website'));
        if ($website !== '' || !$email || strlen($message) < 10 || strlen($message) > 5000 || strlen($diagnostics) > 5000) {
            return new \WP_Error(
                'support_request_rejected',
                'The support request could not be processed. Please try again later.',
                array('status' => 422)
            );
        }

        $result = License::getInstance()->submitSupportRequest($email, $message, $diagnostics, $website);
        if (is_wp_error($result)) {
            return new \WP_Error(
                'support_request_failed',
                'The support request could not be processed. Please try again later.',
                array('status' => 422)
            );
        }

        return array('ok' => true);
    }

    /** Lists local publishable WordPress context for the analysis interface. */
    public function getPremiumPosts(WP_REST_Request $request)
    {
        if (!current_user_can('manage_options')) {
            return new \WP_Error('forbidden', 'You are not allowed to list premium analysis content.', array('status' => 403));
        }
        $posts = array_map(static function (\WP_Post $post): array {
            return array(
                'post_id' => (int)$post->ID,
                'post_ref' => (string)$post->ID,
                'title' => self::displayText(get_the_title($post)),
                'type' => (string)get_post_type($post),
                'modified' => (string)get_post_modified_time(DATE_ATOM, true, $post),
                'permalink' => get_permalink($post),
                'edit_url' => get_edit_post_link($post->ID, 'raw'),
                'details_url' => admin_url('admin.php?page=rsosesu_crawler&action=more_details&id=' . $post->ID),
            );
        }, get_posts(array(
            'post_type' => 'any',
            'post_status' => 'publish',
            'numberposts' => -1,
            'orderby' => 'modified',
            'order' => 'DESC',
        )));

        if ((int)get_option('page_on_front') === 0) {
            array_unshift($posts, array(
                'post_id' => null,
                'post_ref' => RemoteAnalysisAdapter::HOMEPAGE_REF,
                'title' => self::displayText(get_bloginfo('name') ?: __('Homepage', 'raschgroup-seo-suite')),
                'type' => 'homepage',
                'modified' => '',
                'permalink' => home_url('/'),
                'edit_url' => '',
                'details_url' => admin_url('admin.php?page=rsosesu_crawler&action=more_details&ref=' . RemoteAnalysisAdapter::HOMEPAGE_REF),
            ));
        }

        $terms = get_terms(array('taxonomy' => array_values(get_taxonomies(array('public' => true, 'show_ui' => true), 'names')), 'hide_empty' => true));
        if (!is_wp_error($terms)) {
            foreach ($terms as $term) {
                $ref = RemoteAnalysisAdapter::termRef($term);
                $posts[] = array(
                    'post_id' => null,
                    'post_ref' => $ref,
                    'title' => self::displayText($term->name),
                    'type' => $term->taxonomy,
                    'modified' => '',
                    'permalink' => get_term_link($term),
                    'edit_url' => get_edit_term_link($term->term_id, $term->taxonomy) ?: '',
                    'details_url' => admin_url('admin.php?page=rsosesu_crawler&action=more_details&ref=' . rawurlencode($ref)),
                );
            }
        }

        foreach (get_post_types(array('public' => true), 'objects') as $postType) {
            if (!$postType->has_archive || !get_post_type_archive_link($postType->name)) {
                continue;
            }
            $ref = RemoteAnalysisAdapter::ARCHIVE_REF_PREFIX . $postType->name;
            $posts[] = array(
                'post_id' => null,
                'post_ref' => $ref,
                'title' => self::displayText($postType->labels->name),
                'type' => 'archive',
                'modified' => '',
                'permalink' => get_post_type_archive_link($postType->name),
                'edit_url' => admin_url('admin.php?page=rsosesu_archive_seo'),
                'details_url' => admin_url('admin.php?page=rsosesu_crawler&action=more_details&ref=' . rawurlencode($ref)),
            );
        }

        return $posts;
    }

    /** WordPress-side bridge for the protected RSO analysis service. */
    public function getPremiumAnalysis(WP_REST_Request $request)
    {
        if (!current_user_can('manage_options')) {
            return new \WP_Error('forbidden', 'You are not allowed to run premium analysis.', array('status' => 403));
        }
        $postRef = sanitize_text_field((string)$request->get_param('post_ref'));
        if (preg_match('/^term:([a-z0-9_-]+):([1-9]\d*)$/', $postRef, $matches)) {
            $term = get_term((int)$matches[2], $matches[1]);
            $taxonomy = get_taxonomy($matches[1]);
            if (!$term instanceof \WP_Term || !$taxonomy || !$taxonomy->public) {
                return new \WP_Error('invalid_term', 'The requested term does not exist.', array('status' => 404));
            }
            return License::getInstance()->analyzeDocument($term->name, '', get_term_link($term), false, true);
        }
        if (preg_match('/^category:([1-9]\d*)$/', $postRef, $matches)) {
            $category = get_category((int)$matches[1]);
            if (!$category instanceof \WP_Term) {
                return new \WP_Error('invalid_category', 'The requested category does not exist.', array('status' => 404));
            }
            return License::getInstance()->analyzeDocument(
                $category->name,
                '',
                get_category_link($category->term_id),
                false,
                true
            );
        }
        if (preg_match('/^archive:([a-z0-9_-]+)$/', $postRef, $matches)) {
            $postType = get_post_type_object($matches[1]);
            $url = $postType && $postType->public && $postType->has_archive ? get_post_type_archive_link($postType->name) : false;
            if (!$url) {
                return new \WP_Error('invalid_archive', 'The requested archive does not exist.', array('status' => 404));
            }
            return License::getInstance()->analyzeDocument($postType->labels->name, '', $url, false, true);
        }
        if ($postRef === RemoteAnalysisAdapter::HOMEPAGE_REF && (int)get_option('page_on_front') === 0) {
            return License::getInstance()->analyzeDocument(
                get_bloginfo('name') ?: __('Homepage', 'raschgroup-seo-suite'),
                '',
                home_url('/'),
                true
            );
        }

        $postId = absint($request->get_param('post_id') ?: $postRef);
        $post = $postId ? get_post($postId) : null;
        if (!$post) {
            return new \WP_Error('invalid_post', 'The requested post does not exist.', array('status' => 404));
        }

        $useRenderedPage = Helper::getOption('analysis_source') !== 'content';
        return License::getInstance()->analyzeDocument(
            get_the_title($post),
            $useRenderedPage ? '' : (string)$post->post_content,
            get_permalink($post),
            (int)get_option('page_on_front') === $postId,
            $useRenderedPage
        );
    }

    /** Batch endpoint consumed by the CDN crawler GUI. */
    public function getPremiumCrawl(WP_REST_Request $request)
    {
        if (!current_user_can('manage_options')) {
            return new \WP_Error('forbidden', 'You are not allowed to run premium crawling.', array('status' => 403));
        }
        $postRefs = $request->get_param('post_refs');
        if (!is_array($postRefs)) {
            $postRefs = $request->get_param('post_ids');
        }
        if (!is_array($postRefs) || $postRefs === array()) {
            return new \WP_Error('invalid_posts', 'Provide at least one post ID.', array('status' => 422));
        }
        if (count($postRefs) > 25) {
            return new \WP_Error('too_many_posts', 'Select no more than 25 posts per request.', array('status' => 422));
        }
        $adapter = new RemoteAnalysisAdapter();
        $includeHomepage = in_array(RemoteAnalysisAdapter::HOMEPAGE_REF, array_map('strval', $postRefs), true);
        $postIds = array_values(array_filter(array_unique(array_map('absint', $postRefs))));
        $results = $postIds ? $adapter->analyzePosts($postIds) : array();
        if (is_wp_error($results)) {
            return $results;
        }
        if ($includeHomepage) {
            $homepage = $adapter->analyzeHomepage();
            if (is_wp_error($homepage)) {
                return $homepage;
            }
            $results = $homepage + $results;
        }
        return $results;
    }

    /** Returns only local availability counts; no page content leaves WordPress. */
    public function getMetaGenerationStatus(WP_REST_Request $request)
    {
        if (!current_user_can('manage_options')) {
            return new \WP_Error('forbidden', 'You are not allowed to generate metadata.', array('status' => 403));
        }
        return (new MetaGeneration())->status();
    }

    /** Generates and persists one bounded batch; the browser repeats until done. */
    public function generateMetadata(WP_REST_Request $request)
    {
        if (!current_user_can('manage_options')) {
            return new \WP_Error('forbidden', 'You are not allowed to generate metadata.', array('status' => 403));
        }
        $batchSize = max(1, min(25, absint($request->get_param('batch_size') ?: 10)));
        $excludedIds = $request->get_param('exclude_ids');
        $excludedIds = is_array($excludedIds) ? $excludedIds : array();
        $postIds = $request->get_param('post_ids');
        $postIds = is_array($postIds) ? $postIds : array();
        return (new MetaGeneration())->processBatch($batchSize, $excludedIds, $postIds);
    }

    public function previewMetadata(WP_REST_Request $request)
    {
        $postId = absint($request->get_param('post_id'));
        if (!$postId || !current_user_can('edit_post', $postId)) {
            return new \WP_Error('forbidden', 'You are not allowed to review metadata for this page.', array('status' => 403));
        }
        return (new MetaGeneration())->preview($postId, rest_sanitize_boolean($request->get_param('regenerate')));
    }

    public function applyMetadataSuggestion(WP_REST_Request $request)
    {
        $postId = absint($request->get_param('post_id'));
        if (!$postId || !current_user_can('edit_post', $postId)) {
            return new \WP_Error('forbidden', 'You are not allowed to update metadata for this page.', array('status' => 403));
        }
        return (new MetaGeneration())->applySuggestion($postId, array(
            'expected_hash' => sanitize_text_field((string)$request->get_param('expected_hash')),
            'apply_title' => rest_sanitize_boolean($request->get_param('apply_title')),
            'apply_description' => rest_sanitize_boolean($request->get_param('apply_description')),
            'apply_keywords' => rest_sanitize_boolean($request->get_param('apply_keywords')),
            'title' => sanitize_text_field((string)$request->get_param('title')),
            'description' => sanitize_text_field((string)$request->get_param('description')),
            'keywords' => sanitize_text_field((string)$request->get_param('keywords')),
            'suggestion_engine' => sanitize_key((string)$request->get_param('suggestion_engine')),
        ));
    }

    public function doEvent(WP_REST_Request $request)
    {
        if (!current_user_can('manage_options')) {
            return new \WP_Error('forbidden', 'You are not allowed to run RSO administrative actions.', array('status' => 403));
        }
        $event = $request->get_param('event');

        switch ($event) {
            case 'deactivate-sitemaps':

                return apply_filters('rsosesu-deactivate_sitemaps', null);

            case 'get-info-modal-content':
                return apply_filters('rsosesu-get_info_modal_content', $request);

            case 'run-cronjob':
                return apply_filters('rsosesu-run_cronjob', $request);

            case 'delete-caches':
                return apply_filters('rsosesu-delete_caches', $request);

            case 'reset-caches':
                return apply_filters('rsosesu-reset_caches', $request);

            case 'reset-settings':
                return apply_filters('rsosesu-reset_settings', $request);
            case 'update-settings':

                return apply_filters('rsosesu-update_settings', $request);
            case 'generate-pdf':
                return apply_filters('rsosesu-generate_pdf', $request);

            case 'generate-xml':
                return apply_filters('rsosesu-generate_xml', $request);

            case 'generate-sitemaps':
                return apply_filters('rsosesu-generate_sitemaps', null);

            case 'reset-all-caches':
                return apply_filters('rsosesu-reset_all_caches', null);
        }
    }

    public function getOption(WP_REST_Request $request)
    {
        if (!current_user_can('manage_options')) {
            return new \WP_Error('forbidden', 'You are not allowed to read RSO options.', array('status' => 403));
        }

        $option = sanitize_key((string)$request->get_param('option'));
        if ($option !== 'rsosesu_options') {
            return new \WP_Error('invalid_option', 'This option is not exposed by the RSO API.', array('status' => 400));
        }

        $options = get_option('rsosesu_options', array());
        if (!is_array($options)) {
            return array();
        }

        $options['rsosesu_google_indexing_configured'] = !empty($options['rsosesu_google_indexing_json']);
        $options['rsosesu_google_indexing_json'] = '';
        unset($options['rsosesu_encryption_iv'], $options['rsosesu_encryption_key']);

        // datetime-local fields do not carry a timezone. Send the saved Unix
        // timestamp already formatted in the site's configured timezone so
        // the browser timezone cannot silently shift scheduled jobs.
        foreach (Constants::CRONJOBS as $cronjob) {
            $nextRunKey = 'rsosesu_' . $cronjob . '_cronjob_next_run';
            if (isset($options[$nextRunKey]) && is_numeric($options[$nextRunKey])) {
                $options[$nextRunKey] = wp_date('Y-m-d\TH:i', (int)$options[$nextRunKey]);
            }
        }

        $auditUser = $options['rsosesu_last_change']['user'] ?? null;
        if ($auditUser instanceof \WP_User) {
            $options['rsosesu_last_change']['user'] = array(
                'ID' => (int)$auditUser->ID,
                'display_name' => sanitize_text_field((string)$auditUser->display_name),
                'roles' => array_values(array_map('sanitize_key', (array)$auditUser->roles)),
            );
        }

        return $options;
    }
    public function getStructuredData(WP_REST_Request $request)
    {
        $post_id = absint($request->get_param('post_id'));
        if (!$post_id || !current_user_can('edit_post', $post_id)) {
            return new \WP_Error('forbidden', 'You are not allowed to read structured data for this post.', array('status' => 403));
        }

        $schema_type = sanitize_text_field((string)$request->get_param('schema_type'));
        if ($schema_type !== '' && !in_array($schema_type, Constants::SCHEMA_TYPES, true)) {
            return new \WP_Error('invalid_schema_type', 'The requested schema type is invalid.', array('status' => 400));
        }
        try {
            $schema = new Schema();
            $schema->render_plugin_structured_data(false, $post_id, $schema_type);
            return $schema->str_output;
        } catch (\Throwable $error) {
            return new \WP_Error('schema_render_failed', 'Structured data could not be generated for this post.', array('status' => 500));
        }
    }

    public function getSeoData(WP_REST_Request $request)
    {
        $post_ref = sanitize_text_field((string)$request->get_param('post_ref'));
        if (preg_match('/^term:([a-z0-9_-]+):([1-9]\d*)$/', $post_ref, $matches)) {
            if (!current_user_can('manage_categories')) {
                return new \WP_Error('forbidden', 'You are not allowed to analyze taxonomy terms.', array('status' => 403));
            }
            $taxonomy = get_taxonomy($matches[1]);
            $term = $taxonomy && $taxonomy->public ? get_term((int)$matches[2], $matches[1]) : null;
            if (!$term instanceof \WP_Term) {
                return new \WP_Error('invalid_term', 'The requested term does not exist.', array('status' => 404));
            }
            $results = (new RemoteAnalysisAdapter())->analyzeTerms(array($term));
            return is_wp_error($results) ? $results : ($results[$post_ref] ?? new \WP_Error('invalid_term', 'The requested term does not exist.', array('status' => 404)));
        }
        if (preg_match('/^category:([1-9]\d*)$/', $post_ref, $matches)) {
            if (!current_user_can('manage_categories')) {
                return new \WP_Error('forbidden', 'You are not allowed to analyze categories.', array('status' => 403));
            }
            $results = (new RemoteAnalysisAdapter())->analyzeCategories(array((int)$matches[1]));
            if (is_wp_error($results)) {
                return $results;
            }
            return $results[$post_ref] ?? new \WP_Error('invalid_category', 'The requested category does not exist.', array('status' => 404));
        }
        if (preg_match('/^archive:([a-z0-9_-]+)$/', $post_ref, $matches)) {
            if (!current_user_can('manage_options')) {
                return new \WP_Error('forbidden', 'You are not allowed to analyze archives.', array('status' => 403));
            }
            $results = (new RemoteAnalysisAdapter())->analyzeArchives(array($matches[1]));
            return is_wp_error($results) ? $results : ($results[$post_ref] ?? new \WP_Error('invalid_archive', 'The requested archive does not exist.', array('status' => 404)));
        }
        if ($post_ref === RemoteAnalysisAdapter::HOMEPAGE_REF && (int)get_option('page_on_front') === 0) {
            if (!current_user_can('manage_options')) {
                return new \WP_Error('forbidden', 'You are not allowed to analyze the homepage.', array('status' => 403));
            }
            $results = (new RemoteAnalysisAdapter())->analyzeHomepage();
            if (is_wp_error($results)) {
                return $results;
            }
            return $results[RemoteAnalysisAdapter::HOMEPAGE_REF]
                ?? new \WP_Error('homepage_unavailable', 'The homepage analysis is unavailable.', array('status' => 404));
        }

        $post_id = absint($request->get_param('post_id') ?: $post_ref);

        if ($post_id) {
            if (!current_user_can('edit_post', $post_id)) {
                return new \WP_Error('forbidden', 'You are not allowed to analyze this post.', array('status' => 403));
            }
            $results = (new RemoteAnalysisAdapter())->analyzePosts(array(absint($post_id)));
            if (is_wp_error($results)) {
                return $results;
            }
            return $results[absint($post_id)] ?? new \WP_Error('invalid_post', 'The requested post does not exist.', array('status' => 404));
        } else {
            if (!current_user_can('manage_options')) {
                return new \WP_Error('forbidden', 'You are not allowed to run the site crawler.', array('status' => 403));
            }
            $data = array();
            $adapter = new RemoteAnalysisAdapter();
            $posts = $adapter->analyzePublishedPosts();
            if (is_wp_error($posts)) {
                return $posts;
            }
            $terms = $adapter->analyzeTerms();
            if (is_wp_error($terms)) {
                return $terms;
            }
            $archives = $adapter->analyzeArchives();
            if (is_wp_error($archives)) {
                return $archives;
            }
            $posts += $terms + $archives;
            foreach ($posts as $post) {
                $premiumIssues = is_array($post['premium_issues'] ?? null) ? $post['premium_issues'] : array();
                $criteriaSummary = is_array($post['premium_criteria_summary'] ?? null) ? $post['premium_criteria_summary'] : array();
                $anchors = is_array($post['anchors']['value'] ?? null) ? $post['anchors']['value'] : array();
                $images = is_array($post['images']['value'] ?? null) ? $post['images']['value'] : array();
                $headingCounts = array();
                foreach (range(1, 6) as $headingLevel) {
                    $headingValues = $post['h' . $headingLevel]['value'] ?? array();
                    $headingCounts[$headingLevel] = is_array($headingValues) ? count($headingValues) : 0;
                }
                $data[] = array(
                    'title' => self::displayText($post['post_title']['value']),
                    'type' => str_starts_with((string)($post['post_ref'] ?? ''), RemoteAnalysisAdapter::TERM_REF_PREFIX)
                        ? explode(':', (string)$post['post_ref'])[1]
                        : (str_starts_with((string)($post['post_ref'] ?? ''), RemoteAnalysisAdapter::CATEGORY_REF_PREFIX)
                            ? 'category'
                            : (str_starts_with((string)($post['post_ref'] ?? ''), RemoteAnalysisAdapter::ARCHIVE_REF_PREFIX)
                                ? 'archive'
                                : (($post['post_ref'] ?? '') === RemoteAnalysisAdapter::HOMEPAGE_REF ? 'homepage' : get_post_type($post['post_id'])))),
                    'count_word' => $post['content_words_count']['value'], 'content_length' => $post['content_length'],
                    'count_image' => count($images), 'count_link' => count($anchors), 'count_h1' => $headingCounts[1],
                    'count_h2' => $headingCounts[2], 'count_h3' => $headingCounts[3],
                    'count_h4' => $headingCounts[4], 'count_h5' => $headingCounts[5], 'count_h6' => $headingCounts[6],
                    'edit_url' => $post['post_edit_url'], 'more_info_url' => $post['more_info_url'], 'post_id' => $post['post_id'],
                    'post_ref' => (string)($post['post_ref'] ?? $post['post_id']),
                    'has_keywords' => $post['has_keywords'], 'has_description' => $post['has_description'],
                    'permalink' => $post['post_permalink'] ?? get_permalink($post['post_id']),
                    'modified' => !ctype_digit((string)($post['post_ref'] ?? ''))
                        ? ''
                        : get_post_modified_time(DATE_ATOM, true, $post['post_id']),
                    'score' => isset($post['premium_score']) ? (int)$post['premium_score'] : null,
                    'issues_count' => isset($criteriaSummary['critical'], $criteriaSummary['warning'])
                        ? (int)$criteriaSummary['critical'] + (int)$criteriaSummary['warning']
                        : count($premiumIssues),
                    'criteria_summary' => $criteriaSummary,
                    'criteria_contract' => $post['premium_criteria_contract'] ?? null,
                );
            }
            return $data;
        }
    }

    public function getSetting(WP_REST_Request $request)
    {

        $setting = $request->get_param('setting');

        $setting = explode(',', $setting);

        $response = array();

        $allowedSettings = array(
            'enable_schema',
            'XSLTProcessor',
            'blog_public',
            'url_blog_public',
            'robots_text_url',
            'cronjob_nextrun',
            'sitemap_index',
        );

        foreach ($setting as $set) {
            if (!in_array($set, $allowedSettings, true)) {
                return new \WP_Error('invalid_setting', 'This setting is not exposed by the RSO API.', array('status' => 400));
            }
            if ($set === 'enable_schema') {
                $response[$set] = (bool)Helper::getOption('enable_schema');
            } elseif ($set == 'XSLTProcessor') {

                $response[$set] = class_exists('XSLTProcessor');
            } elseif ($set == 'blog_public') {
                $response[$set] = get_option('blog_public');
            } elseif ($set == 'url_blog_public') {
                $response[$set] = admin_url('options-reading.php#blog_public');
            } elseif ($set == 'robots_text_url') {
                $response[$set] = site_url('robots.txt');
            } elseif ($set == 'cronjob_nextrun') {
                $job = $request->get_param('job');
                $nextRun = wp_next_scheduled('rsosesu_' . $job . '_hook');
                $response[$set] = $nextRun ? wp_date('Y-m-d\TH:i', $nextRun) : '';
            } elseif ($set == 'sitemap_index') {
                $response[$set] = site_url('sitemap_index.xml');
            }
        }


        return $response;
    }

    public function getConstant(WP_REST_Request $request)
    {
        $constant = (string)$request->get_param('constant');

        $constant = explode(',', $constant);

        $response = array();
        $allowed_constants = array(
            'CHANGE_FREQUENCIES',
            'COUNTRIES',
            'CRONJOBS',
            'CRONJOB_FREQUENCIES',
            'PMB_GENERAL_NOTICE',
            'PRIORITIES',
            'PRODUCT_AVAILABILITY',
            'PRODUCT_CONDITION',
            'PRODUCT_IDENTIFICATION_PROPERTIES',
            'PRODUCT_OFFER_TYPES',
            'SCHEMA_ARTICLE_TYPES',
            'SCHEMA_AUTHOR_TYPES',
            'SCHEMA_EVENT_PERFORMER_TYPE',
            'SCHEMA_EVENT_ATTENDANCE_MODE',
            'SCHEMA_EVENT_CURRENCY',
            'SCHEMA_EVENT_STATUS',
            'SCHEMA_EVENT_TICKET_AVAILABILITY',
            'SCHEMA_TYPES',
            'TO_CACHE',
        );
        $allowed_virtual_constants = array('timezones', 'post_types', 'categories', 'time_constants', 'INDEX_FAQS');

        foreach ($constant as $const) {
            $const = trim($const);
            $const = in_array(sanitize_key($const), array('timezones', 'post_types', 'categories', 'time_constants'), true)
                ? sanitize_key($const)
                : preg_replace('/[^A-Z0-9_]/', '', $const);
            if (!in_array($const, $allowed_constants, true) && !in_array($const, $allowed_virtual_constants, true)) {
                return new \WP_Error('invalid_constant', 'This constant is not exposed by the RSO API.', array('status' => 400));
            }
            if ($const == 'timezones') {
                $response[$const] = Helper::getTimezones();
            } elseif ($const == 'post_types') {
                $response[$const] = Helper::getAllPostTypes();
            } elseif ($const == 'categories') {
                $response[$const] = Helper::getWpCategories();
            } elseif ($const == 'time_constants') {
                $response[$const] = Helper::getTimeConstantsInSecond();
            } elseif ($const === 'INDEX_FAQS') {
                $response[$const] = License::getInstance()->getFaqs();
            } else {
                $response[$const] = Constants::getConstant($const);
            }
        }


        return $response;
    }

    public function getMetaData(WP_REST_Request $request)
    {

        $post_id = absint($request->get_param('post_id'));
        if (!$post_id || !current_user_can('edit_post', $post_id)) {
            return new \WP_Error('forbidden', 'You are not allowed to read metadata for this post.', array('status' => 403));
        }

        return get_post_meta($post_id, '_rsosesu_meta', true);
    }

    public function getSchemaData(WP_REST_Request $request)
    {

        $schema_attr = $request->get_param('attr');

        $schema_attr = explode(',', $schema_attr);


        $response = array();

        $schema = new Schema();

        $allowedAttributes = array('str_output', 'post_id', 'schema_type');
        foreach ($schema_attr as $attr) {
            if (!in_array($attr, $allowedAttributes, true)) {
                return new \WP_Error('invalid_schema_attribute', 'The requested schema attribute is invalid.', array('status' => 400));
            }

            $response[$attr] = $schema->$attr;
        }


        return $response;
    }
}
