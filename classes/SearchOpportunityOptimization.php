<?php

namespace Raschgroup\SeoSuite;

use WP_Error;

/** Coordinates licensed Search Console plans and explicit local application. */
final class SearchOpportunityOptimization
{
    private const PLAN_TTL = 30 * MINUTE_IN_SECONDS;
    private const META_KEY = '_rsosesu_meta';
    private const HISTORY_KEY = '_rsosesu_optimization_history';
    private static ?self $instance = null;

    private function __construct()
    {
        add_action('admin_post_rsosesu_search_optimization_generate', array($this, 'handleGenerate'));
        add_action('admin_post_rsosesu_search_optimization_apply', array($this, 'handleApply'));
        add_action('admin_post_rsosesu_search_optimization_undo', array($this, 'handleUndo'));
    }

    public static function getInstance(): self
    {
        return self::$instance ??= new self();
    }

    public function handleGenerate(): void
    {
        $this->guard('rsosesu_search_optimization_generate');
        $postId = absint($_POST['post_id'] ?? 0);
        $post = $postId ? get_post($postId) : null;
        if (!$post instanceof \WP_Post || $post->post_status !== 'publish' || !current_user_can('edit_post', $postId)) {
            $this->redirectWithNotice('error', 'The target URL is not an editable published WordPress page.');
        }

        $pageUrl = esc_url_raw(wp_unslash((string)($_POST['page_url'] ?? '')));
        $days = absint($_POST['days'] ?? 28);
        $days = in_array($days, array(28, 90), true) ? $days : 28;
        $permalink = (string)get_permalink($post);
        if ($pageUrl === '' || !$this->matchesPostUrl($pageUrl, $permalink, $postId)) {
            $this->redirectWithNotice('error', 'The selected Search Console result no longer matches the local target page.');
        }

        $profile = SearchConsole::getInstance()->getPageOpportunityProfile($pageUrl, $days);
        $query = sanitize_text_field((string)($profile['primary_query'] ?? ''));
        $queries = is_array($profile['queries'] ?? null) ? $profile['queries'] : array();
        if ($query === '' || $queries === array()) {
            $this->redirectWithNotice('error', 'No current Search Console queries were found for this target page and reporting period.');
        }

        $meta = get_post_meta($postId, self::META_KEY, true);
        $meta = is_array($meta) ? $meta : array();
        $currentSeoTitle = trim((string)($meta['title'] ?? ''));
        if ($currentSeoTitle === '') {
            $currentSeoTitle = (string)get_the_title($post);
        }
        $html = do_blocks((string)$post->post_content);
        if (trim(wp_strip_all_tags($html)) === '') {
            $html = sprintf(
                '<article><h1>%s</h1><p>%s</p></article>',
                esc_html(get_the_title($post)),
                esc_html((string)$post->post_excerpt)
            );
        }
        $result = License::getInstance()->planSearchOpportunity(array(
            'query' => $query,
            'queries' => $queries,
            'url' => $permalink,
            'html' => $html,
            'current_title' => $currentSeoTitle,
            'current_description' => (string)($meta['description'] ?? ''),
            'current_keywords' => (string)($meta['keywords'] ?? ''),
            'clicks' => (float)($profile['clicks'] ?? 0),
            'impressions' => (float)($profile['impressions'] ?? 0),
            'ctr' => (float)($profile['ctr'] ?? 0),
            'position' => (float)($profile['position'] ?? 0),
            'active_days' => absint($profile['active_days'] ?? 0),
            'page_count' => absint($profile['page_count'] ?? 1),
        ));
        if (is_wp_error($result)) {
            $this->redirectWithNotice('error', $result->get_error_message());
        }

        $result = AiSuggestions::getInstance()->refineSearchPlan(array(
            'query' => $query,
            'queries' => $queries,
            'html' => $html,
            'current_title' => $currentSeoTitle,
            'current_description' => (string)($meta['description'] ?? ''),
            'current_keywords' => (string)($meta['keywords'] ?? ''),
        ), $result, !empty($_POST['force_refresh']));

        $plan = $this->validatePlan($result);
        if (is_wp_error($plan)) {
            $this->redirectWithNotice('error', $plan->get_error_message());
        }
        $token = wp_generate_password(32, false, false);
        $plan['token'] = $token;
        $plan['post_id'] = $postId;
        $plan['page_title'] = get_the_title($post);
        $plan['source_query_count'] = count($queries);
        $plan['source_queries'] = array_slice(array_values(array_map(static fn(array $item): array => array(
            'query' => sanitize_text_field((string)($item['query'] ?? '')),
            'clicks' => max(0, (float)($item['clicks'] ?? 0)),
            'impressions' => max(0, (float)($item['impressions'] ?? 0)),
            'ctr' => max(0, min(1, (float)($item['ctr'] ?? 0))),
            'position' => max(0, (float)($item['position'] ?? 0)),
        ), $queries)), 0, 12);
        $plan['report_days'] = $days;
        $plan['edit_url'] = get_edit_post_link($postId, 'raw') ?: '';
        $plan['expected_hash'] = $this->contentHash($post, $meta);
        $plan['created_at'] = current_time('mysql');
        set_transient($this->planKey($token), $plan, self::PLAN_TTL);

        wp_safe_redirect(add_query_arg(
            array('page' => 'rsosesu_search_opportunities', 'plan' => $token),
            admin_url('admin.php')
        ));
        exit;
    }

    public function handleApply(): void
    {
        $this->guard('rsosesu_search_optimization_apply');
        $token = preg_replace('/[^a-zA-Z0-9]/', '', (string)wp_unslash($_POST['plan_token'] ?? ''));
        $plan = $this->getPlan($token);
        if ($plan === null) {
            $this->redirectWithNotice('error', 'The optimization plan has expired. Generate a fresh plan before applying changes.');
        }
        $postId = absint($plan['post_id'] ?? 0);
        $post = $postId ? get_post($postId) : null;
        if (!$post instanceof \WP_Post || !current_user_can('edit_post', $postId)) {
            $this->redirectWithNotice('error', 'The target page is no longer available.');
        }
        $meta = get_post_meta($postId, self::META_KEY, true);
        $meta = is_array($meta) ? $meta : array();
        if (!hash_equals((string)$plan['expected_hash'], $this->contentHash($post, $meta))) {
            $this->redirectWithNotice('error', 'The page or its SEO metadata changed after this plan was generated. Review a fresh plan to avoid overwriting newer work.');
        }

        $changes = is_array($plan['changes'] ?? null) ? $plan['changes'] : array();
        $before = array(
            'title' => (string)($meta['title'] ?? ''),
            'description' => (string)($meta['description'] ?? ''),
            'keywords' => (string)($meta['keywords'] ?? ''),
        );
        $applied = array();
        if (!empty($_POST['apply_title']) && $this->changeIsDifferent($changes['seo_title'] ?? array())) {
            $title = $this->selectedApprovedValue($changes['seo_title'] ?? array(), (string)wp_unslash($_POST['selected_title'] ?? ''));
            $title = trim($title);
            if ($title !== '') {
                $meta['title'] = $title;
                $applied[] = 'SEO title';
            }
        }
        if (!empty($_POST['apply_description']) && $this->changeIsDifferent($changes['meta_description'] ?? array())) {
            $description = $this->selectedApprovedValue($changes['meta_description'] ?? array(), (string)wp_unslash($_POST['selected_description'] ?? ''));
            if ($description !== '') {
                $meta['description'] = $description;
                $applied[] = 'meta description';
            }
        }
        if (!empty($_POST['apply_keywords']) && $this->changeIsDifferent($changes['keywords'] ?? array(), true)) {
            $keywords = $this->sanitizeKeywords($this->selectedApprovedValue($changes['keywords'] ?? array(), (string)wp_unslash($_POST['selected_keywords'] ?? '')));
            if ($keywords !== '') {
                $meta['keywords'] = $keywords;
                $applied[] = 'focus keywords';
            }
        }
        if ($applied === array()) {
            $this->redirectWithNotice('error', 'Select at least one proposed metadata change.');
        }

        update_post_meta($postId, self::META_KEY, $meta);
        $history = get_post_meta($postId, self::HISTORY_KEY, true);
        $history = is_array($history) ? $history : array();
        array_unshift($history, array(
            'action' => 'apply',
            'applied_at' => current_time('mysql'),
            'user_id' => get_current_user_id(),
            'query' => sanitize_text_field((string)($plan['query'] ?? '')),
            'queries' => array_values(array_filter(array_map(
                static fn(array $item): string => sanitize_text_field((string)($item['query'] ?? '')),
                array_filter((array)($plan['source_queries'] ?? array()), 'is_array')
            ))),
            'plan_id' => sanitize_text_field((string)($plan['plan_id'] ?? '')),
            'summary' => sanitize_textarea_field((string)($plan['summary'] ?? '')),
            'intent' => sanitize_key((string)($plan['intent']['primary'] ?? 'informational')),
            'suggestion_engine' => ($plan['suggestion_engine'] ?? '') === 'ai' ? 'ai' : 'rules',
            'content_sections' => array_values(array_map(static fn(array $section): array => array(
                'heading' => sanitize_text_field((string)($section['heading'] ?? '')),
                'purpose' => sanitize_textarea_field((string)($section['purpose'] ?? '')),
            ), array_filter((array)($changes['content_sections'] ?? array()), 'is_array'))),
            'fields' => $applied,
            'before' => $before,
            'after' => array(
                'title' => (string)($meta['title'] ?? ''),
                'description' => (string)($meta['description'] ?? ''),
                'keywords' => (string)($meta['keywords'] ?? ''),
            ),
        ));
        update_post_meta($postId, self::HISTORY_KEY, array_slice($history, 0, 10));
        RemoteAnalysisAdapter::clearCachedResults($postId);
        delete_transient($this->planKey($token));
        $this->redirectWithNotice('success', sprintf('%s applied to “%s”. Content recommendations were not inserted automatically and were recorded in the optimization history.', implode(', ', $applied), get_the_title($post)));
    }

    public function handleUndo(): void
    {
        $this->guard('rsosesu_search_optimization_undo');
        $postId = absint($_POST['post_id'] ?? 0);
        $token = sanitize_text_field(wp_unslash((string)($_POST['history_token'] ?? '')));
        $post = $postId ? get_post($postId) : null;
        if (!$post instanceof \WP_Post || !current_user_can('edit_post', $postId)) {
            $this->redirectWithNotice('error', 'The target page is no longer available.');
        }

        $history = get_post_meta($postId, self::HISTORY_KEY, true);
        $history = is_array($history) ? array_values(array_filter($history, 'is_array')) : array();
        $latest = $history[0] ?? null;
        if (!is_array($latest) || !hash_equals($this->historyToken($latest), $token) || (($latest['action'] ?? 'apply') !== 'apply')) {
            $this->redirectWithNotice('error', 'Only the latest applied optimization can be undone.');
        }

        $meta = get_post_meta($postId, self::META_KEY, true);
        $meta = is_array($meta) ? $meta : array();
        $current = $this->metadataSnapshot($meta);
        $expected = $this->sanitizeSnapshot($latest['after'] ?? array());
        if (!$this->snapshotsEqual($current, $expected)) {
            $this->redirectWithNotice('error', 'The SEO metadata changed after this optimization. Undo was stopped to protect the newer changes.');
        }

        $restored = $this->sanitizeSnapshot($latest['before'] ?? array());
        foreach (array('title', 'description', 'keywords') as $field) {
            if ($restored[$field] === '') {
                unset($meta[$field]);
            } else {
                $meta[$field] = $restored[$field];
            }
        }
        update_post_meta($postId, self::META_KEY, $meta);

        array_unshift($history, array(
            'action' => 'undo',
            'applied_at' => current_time('mysql'),
            'user_id' => get_current_user_id(),
            'query' => sanitize_text_field((string)($latest['query'] ?? '')),
            'plan_id' => sanitize_text_field((string)($latest['plan_id'] ?? '')),
            'summary' => 'Restored the metadata values from before the latest optimization.',
            'fields' => array('SEO title', 'meta description', 'focus keywords'),
            'before' => $current,
            'after' => $restored,
        ));
        update_post_meta($postId, self::HISTORY_KEY, array_slice($history, 0, 10));
        RemoteAnalysisAdapter::clearCachedResults($postId);
        $this->redirectWithNotice('success', sprintf('The latest metadata optimization for “%s” was undone.', get_the_title($post)));
    }

    public function getHistory(int $postId): array
    {
        if ($postId < 1 || !current_user_can('edit_post', $postId)) {
            return array();
        }
        $history = get_post_meta($postId, self::HISTORY_KEY, true);
        $history = is_array($history) ? array_values(array_filter($history, 'is_array')) : array();
        $meta = get_post_meta($postId, self::META_KEY, true);
        $current = $this->metadataSnapshot(is_array($meta) ? $meta : array());

        foreach ($history as $index => &$entry) {
            $entry['history_token'] = $this->historyToken($entry);
            $entry['action'] = ($entry['action'] ?? 'apply') === 'undo' ? 'undo' : 'apply';
            $entry['before'] = $this->sanitizeSnapshot($entry['before'] ?? array());
            $entry['after'] = $this->sanitizeSnapshot($entry['after'] ?? array());
            $entry['can_undo'] = $index === 0
                && $entry['action'] === 'apply'
                && $this->snapshotsEqual($current, $entry['after']);
        }
        unset($entry);
        return $history;
    }

    public function getPlan(string $token): ?array
    {
        if (!preg_match('/^[a-zA-Z0-9]{32}$/', $token)) {
            return null;
        }
        $plan = get_transient($this->planKey($token));
        return is_array($plan) ? $plan : null;
    }

    public function pullNotice(): ?array
    {
        $key = 'rsosesu_search_optimization_notice_' . get_current_user_id();
        $notice = get_transient($key);
        delete_transient($key);
        return is_array($notice) ? $notice : null;
    }

    private function validatePlan(array $plan)
    {
        $changes = is_array($plan['changes'] ?? null) ? $plan['changes'] : array();
        foreach (array('seo_title', 'meta_description', 'keywords') as $field) {
            if (!is_array($changes[$field] ?? null)) {
                return new WP_Error('search_plan_invalid', 'The optimization service returned an incomplete plan.');
            }
        }
        foreach (array('seo_title', 'meta_description', 'keywords') as $field) {
            $plan['changes'][$field]['current'] = sanitize_textarea_field((string)($changes[$field]['current'] ?? ''));
            $plan['changes'][$field]['suggested'] = sanitize_textarea_field((string)($changes[$field]['suggested'] ?? ''));
            $plan['changes'][$field]['reason'] = sanitize_textarea_field((string)($changes[$field]['reason'] ?? ''));
            $plan['changes'][$field]['alternatives'] = array_slice(array_values(array_unique(array_filter(array_map('sanitize_textarea_field', (array)($changes[$field]['alternatives'] ?? array()))))), 0, 2);
            $plan['changes'][$field]['changed'] = $this->changeIsDifferent($plan['changes'][$field], $field === 'keywords');
        }
        $plan['query'] = sanitize_text_field((string)($plan['query'] ?? ''));
        $plan['url'] = esc_url_raw((string)($plan['url'] ?? ''));
        $plan['summary'] = sanitize_textarea_field((string)($plan['summary'] ?? ''));
        return $plan;
    }

    private function selectedApprovedValue(array $change, string $requested): string
    {
        $approved = array_merge(array((string)($change['suggested'] ?? '')), (array)($change['alternatives'] ?? array()));
        $requested = trim(sanitize_textarea_field($requested));
        if ($requested === '') {
            return trim(sanitize_textarea_field((string)($change['suggested'] ?? '')));
        }
        foreach ($approved as $candidate) {
            $candidate = trim(sanitize_textarea_field((string)$candidate));
            if ($candidate !== '' && hash_equals($candidate, $requested)) {
                return $candidate;
            }
        }
        return '';
    }

    private function contentHash(\WP_Post $post, array $meta): string
    {
        return hash('sha256', wp_json_encode(array(
            'modified' => $post->post_modified_gmt,
            'content' => $post->post_content,
            'title' => (string)($meta['title'] ?? ''),
            'description' => (string)($meta['description'] ?? ''),
            'keywords' => (string)($meta['keywords'] ?? ''),
        )));
    }

    private function matchesPostUrl(string $selectedUrl, string $permalink, int $postId): bool
    {
        if ($this->normalizeUrl($selectedUrl) === $this->normalizeUrl($permalink)) {
            return true;
        }

        // Search Console can return a URL variant that WordPress redirects to
        // the same post (for example a query string or a different scheme).
        return url_to_postid($selectedUrl) === $postId;
    }

    private function normalizeUrl(string $url): string
    {
        $parts = wp_parse_url($url);
        if (!is_array($parts) || empty($parts['host'])) {
            return '';
        }

        $host = strtolower(rtrim((string)$parts['host'], '.'));
        if (str_starts_with($host, 'www.')) {
            $host = substr($host, 4);
        }
        $port = isset($parts['port']) ? ':' . absint($parts['port']) : '';
        $path = rawurldecode((string)($parts['path'] ?? '/'));
        $path = preg_replace('#/+#', '/', '/' . ltrim($path, '/')) ?: '/';
        $path = untrailingslashit($path);

        return $host . $port . strtolower($path === '' ? '/' : $path);
    }

    private function sanitizeKeywords(string $value): string
    {
        $keywords = array();
        foreach (preg_split('/\s*,\s*/u', $value) ?: array() as $item) {
            $item = trim(sanitize_text_field($item));
            if ($item === '' || mb_strlen($item) > 60) {
                continue;
            }
            $keywords[mb_strtolower($item)] = $item;
            if (count($keywords) >= 8) {
                break;
            }
        }
        return implode(', ', array_values($keywords));
    }

    private function changeIsDifferent($change, bool $keywords = false): bool
    {
        if (!is_array($change)) {
            return false;
        }
        $current = (string)($change['current'] ?? '');
        $suggested = (string)($change['suggested'] ?? '');
        if ($keywords) {
            return !$this->keywordSetsEqual($current, $suggested);
        }
        return mb_strtolower(trim(preg_replace('/\s+/u', ' ', $current) ?? $current))
            !== mb_strtolower(trim(preg_replace('/\s+/u', ' ', $suggested) ?? $suggested));
    }

    private function keywordSetsEqual(string $left, string $right): bool
    {
        $normalize = function (string $value): array {
            $items = array_map(
                static fn(string $item): string => mb_strtolower(trim($item)),
                preg_split('/\s*,\s*/u', $value) ?: array()
            );
            $items = array_values(array_unique(array_filter($items)));
            sort($items);
            return $items;
        };
        return $normalize($left) === $normalize($right);
    }

    private function metadataSnapshot(array $meta): array
    {
        return array(
            'title' => (string)($meta['title'] ?? ''),
            'description' => (string)($meta['description'] ?? ''),
            'keywords' => (string)($meta['keywords'] ?? ''),
        );
    }

    private function sanitizeSnapshot($snapshot): array
    {
        $snapshot = is_array($snapshot) ? $snapshot : array();
        return array(
            'title' => sanitize_text_field((string)($snapshot['title'] ?? '')),
            'description' => sanitize_textarea_field((string)($snapshot['description'] ?? '')),
            'keywords' => sanitize_text_field((string)($snapshot['keywords'] ?? '')),
        );
    }

    private function snapshotsEqual(array $left, array $right): bool
    {
        return hash_equals(
            hash('sha256', (string)wp_json_encode($this->sanitizeSnapshot($left))),
            hash('sha256', (string)wp_json_encode($this->sanitizeSnapshot($right)))
        );
    }

    private function historyToken(array $entry): string
    {
        return hash('sha256', (string)wp_json_encode(array(
            'action' => (string)($entry['action'] ?? 'apply'),
            'applied_at' => (string)($entry['applied_at'] ?? ''),
            'plan_id' => (string)($entry['plan_id'] ?? ''),
            'user_id' => (int)($entry['user_id'] ?? 0),
            'after' => $this->sanitizeSnapshot($entry['after'] ?? array()),
        )));
    }

    private function planKey(string $token): string
    {
        return 'rsosesu_search_plan_' . get_current_user_id() . '_' . $token;
    }

    private function guard(string $action): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You are not allowed to manage search optimization plans.', 'raschgroup-seo-suite'), 403);
        }
        check_admin_referer($action);
    }

    private function redirectWithNotice(string $type, string $message): void
    {
        set_transient(
            'rsosesu_search_optimization_notice_' . get_current_user_id(),
            array('type' => $type === 'success' ? 'success' : 'error', 'message' => sanitize_text_field($message)),
            MINUTE_IN_SECONDS
        );
        wp_safe_redirect(admin_url('admin.php?page=rsosesu_search_opportunities'));
        exit;
    }
}
