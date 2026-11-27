<?php

namespace Raschgroup\SeoSuite;

use DOMDocument;
use DOMElement;
use DOMXPath;

defined('ABSPATH') || exit;

final class ImageSeoAudit
{
    private const HISTORY_META = '_rsosesu_image_seo_history';
    private const DECORATIVE_META = '_rsosesu_image_decorative';
    private const SITE_REPORT_TRANSIENT = 'rsosesu_image_site_report_';
    private const SITE_PLAN_TRANSIENT = 'rsosesu_image_site_plan_';
    private const SITE_PLAN_NOTICE_TRANSIENT = 'rsosesu_image_site_plan_notice_';
    private const SITE_PLAN_HISTORY_OPTION = 'rsosesu_image_site_plan_history';

    public function __construct()
    {
        add_action('admin_post_rsosesu_image_seo_update', array(self::class, 'handleUpdate'));
        add_action('admin_post_rsosesu_image_seo_undo', array(self::class, 'handleUndo'));
        add_action('admin_post_rsosesu_image_seo_webp_preview', array(self::class, 'handleWebpPreview'));
        add_action('admin_post_rsosesu_image_seo_webp_apply', array(self::class, 'handleWebpApply'));
        add_action('admin_post_rsosesu_image_seo_webp_cancel', array(self::class, 'handleWebpCancel'));
        add_action('admin_post_rsosesu_image_seo_plan_generate', array(self::class, 'handleSitePlanGenerate'));
        add_action('wp_ajax_rsosesu_image_seo_scan', array(self::class, 'handleSiteScan'));
    }

    public static function supportsWebp(): bool
    {
        return function_exists('wp_image_editor_supports')
            && wp_image_editor_supports(array('mime_type' => 'image/webp'));
    }

    public static function getWebpPreview(string $token, int $postId): ?array
    {
        if ($token === '' || !$postId) {
            return null;
        }
        $preview = get_transient(self::previewKey($token));
        if (!is_array($preview)
            || absint($preview['post_id'] ?? 0) !== $postId
            || absint($preview['user_id'] ?? 0) !== get_current_user_id()
            || !is_file((string)($preview['temp_path'] ?? ''))) {
            return null;
        }
        return $preview;
    }

    public static function getContentChoices(): array
    {
        return get_posts(array(
            'post_type' => array('post', 'page'),
            'post_status' => 'publish',
            'posts_per_page' => 250,
            'orderby' => 'modified',
            'order' => 'DESC',
        ));
    }

    public static function getSiteReport(): ?array
    {
        if (!get_current_user_id()) {
            return null;
        }
        $report = get_transient(self::siteReportKey());
        return is_array($report) ? $report : null;
    }

    public static function getSitePlan(string $token): ?array
    {
        if (!get_current_user_id() || !preg_match('/^[a-z0-9]{20,64}$/', $token)) {
            return null;
        }
        $plan = get_transient(self::sitePlanKey($token));
        return is_array($plan) ? $plan : null;
    }

    public static function getSitePlanNotice(): string
    {
        if (!get_current_user_id()) {
            return '';
        }
        $key = self::SITE_PLAN_NOTICE_TRANSIENT . get_current_user_id();
        $notice = get_transient($key);
        delete_transient($key);
        return is_string($notice) ? sanitize_text_field($notice) : '';
    }

    public static function handleSitePlanGenerate(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You are not allowed to create image optimization plans.', 'raschgroup-seo-suite'), 403);
        }
        check_admin_referer('rsosesu_image_seo_plan_generate');
        $consent = isset($_POST['plan_consent']) ? sanitize_key(wp_unslash($_POST['plan_consent'])) : '';
        if ($consent !== '1') {
            self::redirectSitePlanError('Confirm the described report-data transfer before requesting the licensed plan.');
        }
        $report = self::getSiteReport();
        if (!is_array($report) || empty($report['rows'])) {
            self::redirectSitePlanError('Run the local website image scan before requesting a licensed plan.');
        }

        $licenseState = License::getInstance()->getLicenseState();
        $licenseExpiryValue = trim((string)($licenseState['license_expires_at'] ?? ''));
        $licenseExpiry = License::parseUtcTimestamp($licenseExpiryValue);
        $licenseActive = ($licenseState['license_status'] ?? '') === 'active'
            && ($licenseExpiryValue === '' || ($licenseExpiry !== null && $licenseExpiry > time()));
        if (!$licenseActive) {
            self::redirectSitePlanError('An active RSO service license is required for the website image optimization plan.');
        }

        $scope = isset($_POST['plan_scope']) ? sanitize_key(wp_unslash($_POST['plan_scope'])) : 'all';
        if (!in_array($scope, array('all', 'high', 'missing_alt', 'large', 'modern_format'), true)) {
            $scope = 'all';
        }
        $placements = array_values(array_filter((array)$report['rows'], static function (array $row) use ($scope): bool {
            if ($scope === 'all') {
                return true;
            }
            if ($scope === 'high') {
                return ($row['priority'] ?? '') === 'high';
            }
            return in_array($scope, (array)($row['issue_codes'] ?? array()), true);
        }));
        if ($placements === array()) {
            self::redirectSitePlanError('The selected report scope contains no image placements.');
        }
        $truncated = count($placements) > 250;
        $placements = array_slice($placements, 0, 250);
        $history = get_option(self::SITE_PLAN_HISTORY_OPTION, array());
        $history = is_array($history) ? array_values(array_filter($history, 'is_array')) : array();
        $previousSummary = is_array($history[0]['summary'] ?? null) ? $history[0]['summary'] : array();
        $result = License::getInstance()->planImageOptimization(array(
            'scope' => $scope,
            'placements' => $placements,
            'previous_summary' => $previousSummary,
        ));
        if (is_wp_error($result)) {
            self::redirectSitePlanError($result->get_error_message());
        }
        $plan = self::validateSitePlan($result);
        if (is_wp_error($plan)) {
            self::redirectSitePlanError($plan->get_error_message());
        }

        $token = strtolower(wp_generate_password(32, false, false));
        $plan['token'] = $token;
        $plan['created_at_local'] = current_time('mysql');
        $plan['source_placements'] = count($placements);
        $plan['source_truncated'] = $truncated;
        set_transient(self::sitePlanKey($token), $plan, 30 * MINUTE_IN_SECONDS);

        array_unshift($history, array(
            'created_at' => $plan['created_at_local'],
            'plan_id' => $plan['plan_id'],
            'scope' => $scope,
            'summary' => $plan['summary'],
        ));
        update_option(self::SITE_PLAN_HISTORY_OPTION, array_slice($history, 0, 10), false);
        wp_safe_redirect(add_query_arg(array(
            'page' => 'rsosesu_image_seo',
            'image_plan' => $token,
            'image_status' => 'site_plan_ready',
        ), admin_url('admin.php')));
        exit;
    }

    public static function handleSiteScan(): void
    {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => 'You are not allowed to scan website images.'), 403);
        }
        check_ajax_referer('rsosesu_image_seo_scan', 'nonce');

        $offset = isset($_POST['offset']) ? max(0, absint($_POST['offset'])) : 0;
        $reset = !empty($_POST['reset']);
        $report = $reset ? null : self::getSiteReport();
        if (!is_array($report) || $offset === 0) {
            $report = array(
                'generated_at' => '',
                'scanned_posts' => 0,
                'total_posts' => 0,
                'rows' => array(),
                'summary' => array(
                    'placements' => 0,
                    'pages_with_images' => 0,
                    'critical' => 0,
                    'missing_alt' => 0,
                    'large' => 0,
                    'modern_format' => 0,
                ),
            );
            $offset = 0;
        }

        $query = new \WP_Query(array(
            'post_type' => array('post', 'page'),
            'post_status' => 'publish',
            'posts_per_page' => 10,
            'offset' => $offset,
            'orderby' => 'ID',
            'order' => 'ASC',
            'fields' => 'ids',
            'no_found_rows' => false,
            'ignore_sticky_posts' => true,
        ));
        $report['total_posts'] = (int)$query->found_posts;

        foreach ($query->posts as $postId) {
            $audit = self::auditPost(absint($postId));
            if (!is_array($audit)) {
                continue;
            }
            $hasImages = !empty($audit['images']);
            if ($hasImages) {
                ++$report['summary']['pages_with_images'];
            }
            foreach (($audit['images'] ?? array()) as $imageIndex => $image) {
                $row = self::siteReportRow(absint($postId), absint($imageIndex), $image);
                $report['rows'][] = $row;
                ++$report['summary']['placements'];
                if ($row['priority'] === 'high') {
                    ++$report['summary']['critical'];
                }
                foreach (array('missing_alt', 'large', 'modern_format') as $summaryKey) {
                    if (in_array($summaryKey, $row['issue_codes'], true)) {
                        ++$report['summary'][$summaryKey];
                    }
                }
            }
        }

        $processed = count($query->posts);
        $report['scanned_posts'] = min($report['total_posts'], $offset + $processed);
        $done = $processed === 0 || $report['scanned_posts'] >= $report['total_posts'];
        if ($done) {
            $report['generated_at'] = current_time('mysql');
            usort($report['rows'], static function (array $left, array $right): int {
                return ($right['score'] <=> $left['score']) ?: ($right['file_size'] <=> $left['file_size']);
            });
        }
        set_transient(self::siteReportKey(), $report, 12 * HOUR_IN_SECONDS);

        wp_send_json_success(array(
            'done' => $done,
            'next_offset' => $report['scanned_posts'],
            'processed' => $report['scanned_posts'],
            'total' => $report['total_posts'],
            'placements' => $report['summary']['placements'],
        ));
    }

    private static function siteReportRow(int $postId, int $imageIndex, array $image): array
    {
        $issueCodes = array();
        $issueLabels = array();
        if (empty($image['decorative']) && trim((string)($image['alt'] ?? '')) === '') {
            $issueCodes[] = 'missing_alt';
            $issueLabels[] = 'Missing alt text';
        }
        if (empty($image['width']) || empty($image['height'])) {
            $issueCodes[] = 'dimensions';
            $issueLabels[] = 'Missing dimensions';
        }
        if (empty($image['responsive']) && absint($image['intrinsic_width'] ?? 0) > 480) {
            $issueCodes[] = 'responsive';
            $issueLabels[] = 'No srcset';
        }
        if (in_array((string)($image['format'] ?? ''), array('JPG', 'JPEG', 'PNG'), true)) {
            $issueCodes[] = 'modern_format';
            $issueLabels[] = 'Modern format opportunity';
        }
        $fileSize = isset($image['file_size']) ? (int)$image['file_size'] : 0;
        if ($fileSize > 200 * 1024) {
            $issueCodes[] = 'large';
            $issueLabels[] = $fileSize > 500 * 1024 ? 'Large file' : 'Compression opportunity';
        }
        if ($imageIndex === 0 && ($image['loading'] ?? '') === 'lazy') {
            $issueCodes[] = 'lazy_first';
            $issueLabels[] = 'First image is lazy loaded';
        }

        $severity = array('critical' => 0, 'warning' => 0, 'info' => 0);
        foreach (($image['findings'] ?? array()) as $finding) {
            $level = (string)($finding['severity'] ?? '');
            if (isset($severity[$level])) {
                ++$severity[$level];
            }
        }
        $score = min(100, ($severity['critical'] * 40) + ($severity['warning'] * 15) + ($severity['info'] * 4));
        $priority = $severity['critical'] ? 'high' : ($severity['warning'] ? 'medium' : ($severity['info'] ? 'low' : 'clean'));

        return array(
            'post_id' => $postId,
            'post_title' => get_the_title($postId) ?: '(Untitled)',
            'post_type' => (string)get_post_type($postId),
            'page_url' => (string)get_permalink($postId),
            'image_index' => $imageIndex,
            'attachment_id' => absint($image['attachment_id'] ?? 0),
            'filename' => (string)($image['filename'] ?? 'Unnamed image'),
            'src' => (string)($image['src'] ?? ''),
            'format' => (string)($image['format'] ?? 'Unknown'),
            'file_size' => $fileSize,
            'width' => absint($image['width'] ?? 0),
            'height' => absint($image['height'] ?? 0),
            'intrinsic_width' => absint($image['intrinsic_width'] ?? 0),
            'intrinsic_height' => absint($image['intrinsic_height'] ?? 0),
            'responsive' => !empty($image['responsive']),
            'loading' => (string)($image['loading'] ?? ''),
            'alt' => (string)($image['alt'] ?? ''),
            'decorative' => !empty($image['decorative']),
            'caption' => (string)($image['caption'] ?? ''),
            'context' => (string)($image['context'] ?? ''),
            'suggested_alt' => (string)($image['suggested_alt'] ?? ''),
            'priority' => $priority,
            'score' => $score,
            'issue_codes' => array_values(array_unique($issueCodes)),
            'issue_labels' => array_values(array_unique($issueLabels)),
        );
    }

    private static function validateSitePlan($raw)
    {
        if (!is_array($raw) || absint($raw['revision'] ?? 0) !== 1 || !is_array($raw['summary'] ?? null) || !is_array($raw['tasks'] ?? null)) {
            return new \WP_Error('image_plan_invalid', 'The image optimization service returned an invalid plan.');
        }
        $summary = array();
        foreach (array('placements', 'pages', 'unique_images', 'duplicate_groups', 'conflicting_alt_groups', 'high_priority_tasks', 'tasks') as $key) {
            $summary[$key] = max(0, absint($raw['summary'][$key] ?? 0));
        }
        $allowedTypes = array('alt_consistency', 'file_optimization', 'missing_alt', 'dimensions', 'responsive', 'context_review');
        $allowedActions = array('manual_review', 'preview_webp', 'review_alt', 'inspect');
        $tasks = array();
        foreach (array_slice($raw['tasks'], 0, 100) as $task) {
            if (!is_array($task)) {
                continue;
            }
            $type = sanitize_key((string)($task['type'] ?? ''));
            $priority = sanitize_key((string)($task['priority'] ?? ''));
            $action = sanitize_key((string)($task['action'] ?? ''));
            $title = sanitize_text_field((string)($task['title'] ?? ''));
            if (!in_array($type, $allowedTypes, true) || !in_array($priority, array('high', 'medium', 'low'), true) || !in_array($action, $allowedActions, true) || $title === '') {
                continue;
            }
            $tasks[] = array(
                'id' => sanitize_key((string)($task['id'] ?? '')),
                'type' => $type,
                'priority' => $priority,
                'score' => max(0, min(100, absint($task['score'] ?? 0))),
                'title' => $title,
                'recommendation' => sanitize_textarea_field((string)($task['recommendation'] ?? '')),
                'reason' => sanitize_textarea_field((string)($task['reason'] ?? '')),
                'affected_count' => max(1, absint($task['affected_count'] ?? 1)),
                'page_ids' => array_values(array_unique(array_filter(array_map('absint', (array)($task['page_ids'] ?? array()))))),
                'page_titles' => array_values(array_filter(array_map('sanitize_text_field', (array)($task['page_titles'] ?? array())))),
                'image_url' => esc_url_raw((string)($task['image_url'] ?? '')),
                'filename' => sanitize_file_name((string)($task['filename'] ?? '')),
                'current_values' => array_values(array_filter(array_map('sanitize_text_field', (array)($task['current_values'] ?? array())))),
                'suggested_value' => sanitize_text_field((string)($task['suggested_value'] ?? '')),
                'action' => $action,
            );
        }
        if ($tasks === array() && $summary['tasks'] > 0) {
            return new \WP_Error('image_plan_invalid', 'The image optimization service returned no usable tasks.');
        }
        $trend = array();
        foreach ((array)($raw['trend'] ?? array()) as $key => $value) {
            if (in_array($key, array('placements', 'unique_images', 'high_priority_tasks', 'tasks'), true)) {
                $trend[$key] = (int)$value;
            }
        }
        return array(
            'revision' => 1,
            'plan_id' => sanitize_text_field((string)($raw['plan_id'] ?? '')),
            'generated_at' => sanitize_text_field((string)($raw['generated_at'] ?? '')),
            'scope' => sanitize_key((string)($raw['scope'] ?? 'all')),
            'summary_text' => sanitize_textarea_field((string)($raw['summary_text'] ?? '')),
            'summary' => $summary,
            'trend' => $trend,
            'tasks' => $tasks,
            'method' => array(
                'image_recognition' => false,
                'images_received' => false,
                'basis' => sanitize_textarea_field((string)($raw['method']['basis'] ?? 'Rule-based analysis of submitted report metadata.')),
            ),
        );
    }

    private static function redirectSitePlanError(string $message): never
    {
        set_transient(self::SITE_PLAN_NOTICE_TRANSIENT . get_current_user_id(), sanitize_text_field($message), 5 * MINUTE_IN_SECONDS);
        wp_safe_redirect(add_query_arg(array(
            'page' => 'rsosesu_image_seo',
            'image_status' => 'site_plan_error',
        ), admin_url('admin.php')));
        exit;
    }

    public static function auditPost(int $postId): ?array
    {
        $post = get_post($postId);
        if (!$post || $post->post_status !== 'publish' || !in_array($post->post_type, array('post', 'page'), true)) {
            return null;
        }

        $content = apply_filters('the_content', $post->post_content);
        $featured = get_the_post_thumbnail($postId, 'full');
        $html = '<main>' . ($featured ? '<section data-rso-source="featured">' . $featured . '</section>' : '')
            . '<section data-rso-source="content">' . $content . '</section></main>';

        if (!class_exists(DOMDocument::class)) {
            return array(
                'post' => $post,
                'images' => array(),
                'summary' => array('images' => 0, 'critical' => 1, 'warning' => 0, 'info' => 0),
                'error' => 'The PHP DOM extension is required to inspect rendered image markup.',
            );
        }

        $previousLibxml = libxml_use_internal_errors(true);
        $document = new DOMDocument('1.0', 'UTF-8');
        $loaded = $document->loadHTML('<?xml encoding="utf-8" ?>' . $html, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previousLibxml);

        if (!$loaded) {
            return null;
        }

        $xpath = new DOMXPath($document);
        $nodes = $xpath->query('//img');
        $images = array();
        $summary = array('images' => 0, 'critical' => 0, 'warning' => 0, 'info' => 0);

        $sourceCounts = array('featured' => 0, 'content' => 0);
        $decorativeBlockIndexes = self::decorativeBlockIndexes((string)$post->post_content);
        if ($nodes) {
            foreach ($nodes as $index => $node) {
                if (!$node instanceof DOMElement) {
                    continue;
                }
                $source = self::nodeSource($node);
                $sourceIndex = $sourceCounts[$source] ?? 0;
                $sourceCounts[$source] = $sourceIndex + 1;
                $image = self::inspectImage(
                    $node,
                    $xpath,
                    $index === 0,
                    $source,
                    $sourceIndex,
                    get_the_title($post),
                    $source === 'content' && in_array($sourceIndex, $decorativeBlockIndexes, true)
                );
                if ($source === 'featured') {
                    $image['storage_type'] = 'featured';
                } else {
                    $stored = self::storedImageTag((string)$post->post_content, $sourceIndex);
                    $image['storage_type'] = $stored && self::sameImage($stored['tag'], $image)
                        ? 'html'
                        : (self::hasBlockImage((string)$post->post_content, $sourceIndex) ? 'block' : 'rendered');
                }
                $images[] = $image;
                foreach ($image['findings'] as $finding) {
                    if (isset($summary[$finding['severity']])) {
                        ++$summary[$finding['severity']];
                    }
                }
            }
        }
        $summary['images'] = count($images);

        return array(
            'post' => $post,
            'images' => $images,
            'summary' => $summary,
            'error' => '',
        );
    }

    private static function inspectImage(DOMElement $node, DOMXPath $xpath, bool $isFirst, string $source, int $sourceIndex, string $postTitle, bool $blockDecorative): array
    {
        $src = trim($node->getAttribute('src'));
        $attachmentId = self::attachmentId($node, $src);
        // Prefer the exact responsive derivative referenced by src. Falling back
        // to the attachment original would overstate both dimensions and bytes.
        $filePath = self::localPathFromUrl($src);
        if ($filePath === '' && $attachmentId) {
            $filePath = (string)get_attached_file($attachmentId);
        }
        $fileExists = is_string($filePath) && $filePath !== '' && is_file($filePath);
        $fileSize = $fileExists ? (int)filesize($filePath) : null;
        $intrinsicWidth = 0;
        $intrinsicHeight = 0;
        if ($fileExists) {
            $dimensions = @getimagesize($filePath);
            if (is_array($dimensions)) {
                $intrinsicWidth = absint($dimensions[0] ?? 0);
                $intrinsicHeight = absint($dimensions[1] ?? 0);
            }
        }
        if ((!$intrinsicWidth || !$intrinsicHeight) && $attachmentId) {
            $metadata = wp_get_attachment_metadata($attachmentId);
            $intrinsicWidth = absint($metadata['width'] ?? 0);
            $intrinsicHeight = absint($metadata['height'] ?? 0);
        }

        $mime = $attachmentId ? (string)get_post_mime_type($attachmentId) : '';
        if ($mime === '' && $fileExists && function_exists('wp_get_image_mime')) {
            $mime = (string)wp_get_image_mime($filePath);
        }
        $path = (string)parse_url($src, PHP_URL_PATH);
        $filename = wp_basename($path);
        $extension = strtolower((string)pathinfo($filename, PATHINFO_EXTENSION));
        $format = $mime !== '' ? strtolower((string)substr(strrchr($mime, '/'), 1)) : $extension;
        $decorative = strtolower($node->getAttribute('role')) === 'presentation'
            || strtolower($node->getAttribute('aria-hidden')) === 'true'
            || $blockDecorative
            || ($source === 'featured' && $attachmentId && get_post_meta($attachmentId, self::DECORATIVE_META, true) === '1');
        $hasAlt = $node->hasAttribute('alt');
        $alt = trim($node->getAttribute('alt'));
        $width = absint($node->getAttribute('width'));
        $height = absint($node->getAttribute('height'));
        $srcset = trim($node->getAttribute('srcset'));
        $sizes = trim($node->getAttribute('sizes'));
        $loading = strtolower(trim($node->getAttribute('loading')));
        $caption = self::caption($node, $xpath, $attachmentId);
        $context = self::nearbyContext($node, $xpath);
        $suggestion = self::suggestAlt($attachmentId, $filename, $caption, $context, $postTitle);
        $findings = array();

        if ($src === '') {
            self::addFinding($findings, 'critical', 'Missing image source', 'The image has no usable src attribute.');
        } elseif (self::isLocalUrl($src) && !$fileExists) {
            self::addFinding($findings, 'critical', 'Local file not found', 'The referenced local image could not be found on disk.');
        }

        if (!$decorative && (!$hasAlt || $alt === '')) {
            self::addFinding($findings, 'critical', 'Alternative text missing', 'Add a concise description of the image purpose. Use an empty alt only for decorative images.');
        } elseif ($decorative && (!$hasAlt || $alt !== '')) {
            self::addFinding($findings, 'warning', 'Decorative image markup', 'Decorative images should use alt="" so assistive technology can ignore them.');
        } elseif (!$decorative && self::isWeakAlt($alt, $filename)) {
            self::addFinding($findings, 'warning', 'Alternative text is too generic', 'Describe the visible content or purpose instead of repeating a filename or a generic image label.');
        }

        if (!$width || !$height) {
            self::addFinding($findings, 'warning', 'Width or height missing', 'Explicit dimensions help the browser reserve space and reduce layout shifts.');
        }

        $isRaster = in_array($format, array('jpg', 'jpeg', 'png', 'webp', 'avif'), true);
        if ($isRaster && $intrinsicWidth > 480 && $srcset === '') {
            self::addFinding($findings, 'warning', 'Responsive source set missing', 'A large raster image should provide srcset so smaller screens can load an appropriate file.');
        } elseif ($srcset !== '' && $sizes === '') {
            self::addFinding($findings, 'info', 'Responsive sizes not specified', 'Review the sizes attribute so the browser can select the best srcset candidate.');
        }

        if ($fileSize !== null && $fileSize > 500 * 1024) {
            self::addFinding($findings, 'warning', 'Large image file', 'This image is larger than 500 KB and is a strong compression or resizing candidate.');
        } elseif ($fileSize !== null && $fileSize > 200 * 1024) {
            self::addFinding($findings, 'info', 'Compression opportunity', 'This image is larger than 200 KB. Review quality and dimensions before compressing it.');
        }

        if (in_array($format, array('jpg', 'jpeg', 'png'), true)) {
            self::addFinding($findings, 'info', 'Modern format opportunity', 'A WebP or AVIF variant may reduce transfer size when it preserves acceptable quality.');
        }
        if (self::isGenericFilename($filename)) {
            self::addFinding($findings, 'info', 'Generic filename', 'Use a short descriptive filename for new uploads. Renaming an existing attachment requires URL and reference updates.');
        }
        if ($isFirst && $loading === 'lazy') {
            self::addFinding($findings, 'warning', 'First image is lazy loaded', 'If this is the main above-the-fold image, eager loading may improve Largest Contentful Paint.');
        }
        if ($context === '') {
            self::addFinding($findings, 'info', 'Limited nearby text', 'Place meaningful images near text that explains the same topic.');
        }

        return array(
            'src' => $src,
            'attachment_id' => $attachmentId,
            'filename' => $filename !== '' ? $filename : 'Unnamed image',
            'format' => $format !== '' ? strtoupper($format) : 'Unknown',
            'file_size' => $fileSize,
            'intrinsic_width' => $intrinsicWidth,
            'intrinsic_height' => $intrinsicHeight,
            'width' => $width,
            'height' => $height,
            'alt' => $alt,
            'decorative' => $decorative,
            'responsive' => $srcset !== '',
            'sizes' => $sizes !== '',
            'loading' => $loading !== '' ? $loading : 'auto',
            'caption' => $caption,
            'context' => $context,
            'source' => $source,
            'source_index' => $sourceIndex,
            'suggested_alt' => $suggestion['text'],
            'suggestion_basis' => $suggestion['basis'],
            'findings' => $findings,
        );
    }

    public static function getHistory(int $postId): array
    {
        $history = get_post_meta($postId, self::HISTORY_META, true);
        return is_array($history) ? array_values(array_filter($history, 'is_array')) : array();
    }

    public static function handleUpdate(): void
    {
        $postId = isset($_POST['post_id']) ? absint($_POST['post_id']) : 0;
        self::authorize($postId, 'rsosesu_image_seo_update_' . $postId);
        $imageIndex = isset($_POST['image_index']) ? absint($_POST['image_index']) : -1;
        $operation = isset($_POST['operation']) ? sanitize_key(wp_unslash($_POST['operation'])) : '';
        $allowed = array('alt', 'decorative', 'dimensions', 'eager');
        if (!in_array($operation, $allowed, true)) {
            self::redirect($postId, 'error');
        }

        $audit = self::auditPost($postId);
        $image = is_array($audit) && isset($audit['images'][$imageIndex]) ? $audit['images'][$imageIndex] : null;
        if (!is_array($image)) {
            self::redirect($postId, 'error');
        }

        $post = get_post($postId);
        $beforeContent = (string)$post->post_content;
        $afterContent = $beforeContent;
        $beforeTag = '';
        $afterTag = '';
        $attachmentId = absint($image['attachment_id'] ?? 0);
        $beforeAttachmentAlt = $attachmentId ? (string)get_post_meta($attachmentId, '_wp_attachment_image_alt', true) : '';
        $beforeDecorative = $attachmentId ? (string)get_post_meta($attachmentId, self::DECORATIVE_META, true) : '';
        $afterAttachmentAlt = $beforeAttachmentAlt;
        $afterDecorative = $beforeDecorative;
        $isFeatured = ($image['source'] ?? '') === 'featured';

        if (($image['source'] ?? '') === 'content') {
            $stored = self::storedImageTag($beforeContent, absint($image['source_index'] ?? 0));
            if (!$stored || !self::sameImage($stored['tag'], $image)) {
                if (!in_array($operation, array('alt', 'decorative'), true)) {
                    self::redirect($postId, 'not_available');
                }
                $alt = $operation === 'alt' && isset($_POST['alt_text']) ? sanitize_text_field(wp_unslash($_POST['alt_text'])) : '';
                if ($operation === 'alt' && $alt === '') {
                    self::redirect($postId, 'empty_alt');
                }
                $afterContent = self::mutateBlockImage($beforeContent, absint($image['source_index'] ?? 0), array(
                    'alt' => $alt,
                    'decorative' => $operation === 'decorative',
                ));
                if ($afterContent === null) {
                    self::redirect($postId, 'not_found');
                }
            } else {
                $beforeTag = $stored['tag'];
                $afterTag = $beforeTag;
                if ($operation === 'alt') {
                    $alt = isset($_POST['alt_text']) ? sanitize_text_field(wp_unslash($_POST['alt_text'])) : '';
                    if ($alt === '') {
                        self::redirect($postId, 'empty_alt');
                    }
                    $afterTag = self::setAttribute($afterTag, 'alt', $alt);
                    $afterTag = self::removeAttribute($afterTag, 'role');
                } elseif ($operation === 'decorative') {
                    $afterTag = self::setAttribute($afterTag, 'alt', '');
                    $afterTag = self::setAttribute($afterTag, 'role', 'presentation');
                } elseif ($operation === 'dimensions') {
                    if (empty($image['intrinsic_width']) || empty($image['intrinsic_height'])) {
                        self::redirect($postId, 'dimensions_unavailable');
                    }
                    $storedWidth = absint(self::attribute($afterTag, 'width'));
                    $storedHeight = absint(self::attribute($afterTag, 'height'));
                    $sourceWidth = absint($image['intrinsic_width']);
                    $sourceHeight = absint($image['intrinsic_height']);
                    $targetWidth = $storedWidth ?: ($storedHeight ? (int)round($storedHeight * $sourceWidth / $sourceHeight) : $sourceWidth);
                    $targetHeight = $storedHeight ?: ($storedWidth ? (int)round($storedWidth * $sourceHeight / $sourceWidth) : $sourceHeight);
                    $afterTag = self::setAttribute($afterTag, 'width', (string)$targetWidth);
                    $afterTag = self::setAttribute($afterTag, 'height', (string)$targetHeight);
                } elseif ($operation === 'eager') {
                    $afterTag = self::setAttribute($afterTag, 'loading', 'eager');
                    $afterTag = self::setAttribute($afterTag, 'fetchpriority', 'high');
                }
                $afterContent = substr_replace($beforeContent, $afterTag, $stored['offset'], strlen($beforeTag));
            }
        } elseif ($operation === 'alt' || $operation === 'decorative') {
            if (!$attachmentId) {
                self::redirect($postId, 'not_found');
            }
            if ($operation === 'alt') {
                $afterAttachmentAlt = isset($_POST['alt_text']) ? sanitize_text_field(wp_unslash($_POST['alt_text'])) : '';
                if ($afterAttachmentAlt === '') {
                    self::redirect($postId, 'empty_alt');
                }
                $afterDecorative = '';
            } else {
                $afterAttachmentAlt = '';
                $afterDecorative = '1';
            }
        } else {
            self::redirect($postId, 'not_available');
        }

        if ($afterContent !== $beforeContent) {
            $result = wp_update_post(array('ID' => $postId, 'post_content' => wp_slash($afterContent)), true);
            if (is_wp_error($result)) {
                self::redirect($postId, 'error');
            }
        }
        if ($attachmentId && $isFeatured && ($operation === 'alt' || $operation === 'decorative')) {
            update_post_meta($attachmentId, '_wp_attachment_image_alt', $afterAttachmentAlt);
            if ($afterDecorative === '1') {
                update_post_meta($attachmentId, self::DECORATIVE_META, '1');
            } else {
                delete_post_meta($attachmentId, self::DECORATIVE_META);
            }
        }

        self::recordHistory($postId, array(
            'id' => wp_generate_uuid4(),
            'created_at' => current_time('mysql'),
            'user_id' => get_current_user_id(),
            'operation' => $operation,
            'filename' => (string)($image['filename'] ?? 'Image'),
            'attachment_id' => $attachmentId,
            'before_tag' => $beforeTag,
            'after_tag' => $afterTag,
            'before_attachment_alt' => $beforeAttachmentAlt,
            'after_attachment_alt' => $afterAttachmentAlt,
            'before_decorative' => $beforeDecorative,
            'after_decorative' => $afterDecorative,
            'before_content' => $beforeTag === '' && $afterContent !== $beforeContent ? $beforeContent : '',
            'after_content' => $beforeTag === '' && $afterContent !== $beforeContent ? $afterContent : '',
        ));
        self::redirect($postId, 'updated');
    }

    public static function handleWebpPreview(): void
    {
        $postId = isset($_POST['post_id']) ? absint($_POST['post_id']) : 0;
        self::authorize($postId, 'rsosesu_image_seo_webp_preview_' . $postId);
        if (!self::supportsWebp()) {
            self::redirect($postId, 'webp_unsupported');
        }
        $imageIndex = isset($_POST['image_index']) ? absint($_POST['image_index']) : -1;
        $audit = self::auditPost($postId);
        $image = is_array($audit) && isset($audit['images'][$imageIndex]) ? $audit['images'][$imageIndex] : null;
        $attachmentId = is_array($image) ? absint($image['attachment_id'] ?? 0) : 0;
        $sourcePath = $attachmentId ? (string)get_attached_file($attachmentId) : '';
        $mime = $attachmentId ? (string)get_post_mime_type($attachmentId) : '';
        if (!$image || !$attachmentId || !is_file($sourcePath) || !in_array($mime, array('image/jpeg', 'image/png'), true)) {
            self::redirect($postId, 'webp_unavailable');
        }

        $uploads = wp_get_upload_dir();
        $previewDir = trailingslashit((string)$uploads['basedir']) . 'rso-image-previews';
        if (!wp_mkdir_p($previewDir)) {
            self::redirect($postId, 'error');
        }
        self::cleanPreviewDirectory($previewDir);
        $tempName = wp_unique_filename($previewDir, pathinfo($sourcePath, PATHINFO_FILENAME) . '-preview.webp');
        $tempPath = trailingslashit($previewDir) . $tempName;
        $editor = wp_get_image_editor($sourcePath);
        if (is_wp_error($editor)) {
            self::redirect($postId, 'webp_unsupported');
        }
        $editor->set_quality(82);
        $saved = $editor->save($tempPath, 'image/webp');
        if (is_wp_error($saved) || !is_file($tempPath)) {
            self::redirect($postId, 'webp_failed');
        }
        $originalBytes = (int)filesize($sourcePath);
        $webpBytes = (int)filesize($tempPath);
        if ($webpBytes >= $originalBytes) {
            wp_delete_file($tempPath);
            self::redirect($postId, 'webp_no_savings');
        }

        $beforeTag = '';
        $beforeBlockContent = '';
        if (($image['source'] ?? '') === 'content') {
            $post = get_post($postId);
            $stored = self::storedImageTag((string)$post->post_content, absint($image['source_index'] ?? 0));
            if (!$stored || !self::sameImage($stored['tag'], $image)) {
                if (!self::hasBlockImage((string)$post->post_content, absint($image['source_index'] ?? 0))) {
                    wp_delete_file($tempPath);
                    self::redirect($postId, 'not_found');
                }
                $beforeBlockContent = (string)$post->post_content;
            } else {
                $beforeTag = $stored['tag'];
            }
        }

        $token = strtolower(wp_generate_password(32, false, false));
        $preview = array(
            'post_id' => $postId,
            'user_id' => get_current_user_id(),
            'image_index' => $imageIndex,
            'source' => (string)$image['source'],
            'source_index' => absint($image['source_index']),
            'source_attachment_id' => $attachmentId,
            'source_path' => $sourcePath,
            'filename' => (string)$image['filename'],
            'before_tag' => $beforeTag,
            'before_content' => $beforeBlockContent,
            'before_featured_id' => (int)get_post_thumbnail_id($postId),
            'temp_path' => $tempPath,
            'temp_url' => trailingslashit((string)$uploads['baseurl']) . 'rso-image-previews/' . rawurlencode($tempName),
            'original_url' => (string)$image['src'],
            'original_bytes' => $originalBytes,
            'webp_bytes' => $webpBytes,
        );
        set_transient(self::previewKey($token), $preview, 30 * MINUTE_IN_SECONDS);
        self::redirect($postId, 'preview_ready', array('webp_preview' => $token));
    }

    public static function handleWebpApply(): void
    {
        $postId = isset($_POST['post_id']) ? absint($_POST['post_id']) : 0;
        $token = isset($_POST['preview_token']) ? sanitize_key(wp_unslash($_POST['preview_token'])) : '';
        self::authorize($postId, 'rsosesu_image_seo_webp_apply_' . $postId . '_' . $token);
        $preview = self::getWebpPreview($token, $postId);
        if (!$preview) {
            self::redirect($postId, 'preview_expired');
        }

        $sourcePath = (string)$preview['source_path'];
        require_once ABSPATH . 'wp-admin/includes/file.php';
        $sideload = array(
            'name' => pathinfo($sourcePath, PATHINFO_FILENAME) . '-rso.webp',
            'tmp_name' => (string)$preview['temp_path'],
        );
        $handled = wp_handle_sideload($sideload, array('test_form' => false));
        if (!is_array($handled) || !empty($handled['error']) || empty($handled['file']) || empty($handled['url'])) {
            self::redirect($postId, 'webp_failed');
        }
        $targetPath = (string)$handled['file'];
        $targetUrl = (string)$handled['url'];
        $sourceAttachment = get_post(absint($preview['source_attachment_id']));
        $newAttachmentId = wp_insert_attachment(array(
            'post_mime_type' => 'image/webp',
            'post_title' => $sourceAttachment ? $sourceAttachment->post_title . ' WebP' : pathinfo($targetPath, PATHINFO_FILENAME),
            'post_excerpt' => $sourceAttachment ? $sourceAttachment->post_excerpt : '',
            'post_content' => $sourceAttachment ? $sourceAttachment->post_content : '',
            'post_status' => 'inherit',
        ), $targetPath, $postId, true);
        if (is_wp_error($newAttachmentId)) {
            wp_delete_file($targetPath);
            self::redirect($postId, 'webp_failed');
        }
        require_once ABSPATH . 'wp-admin/includes/image.php';
        wp_update_attachment_metadata($newAttachmentId, wp_generate_attachment_metadata($newAttachmentId, $targetPath));
        $sourceAlt = (string)get_post_meta(absint($preview['source_attachment_id']), '_wp_attachment_image_alt', true);
        if ($sourceAlt !== '') {
            update_post_meta($newAttachmentId, '_wp_attachment_image_alt', $sourceAlt);
        }

        $beforeTag = (string)$preview['before_tag'];
        $afterTag = '';
        $beforeBlockContent = (string)($preview['before_content'] ?? '');
        $afterBlockContent = '';
        if ($preview['source'] === 'content') {
            $post = get_post($postId);
            $currentContent = (string)$post->post_content;
            if ($beforeTag !== '') {
                $position = strpos($currentContent, $beforeTag);
                if ($position === false) {
                    wp_delete_attachment($newAttachmentId, true);
                    self::redirect($postId, 'changed_since');
                }
                $afterTag = self::optimizedImageTag($beforeTag, $newAttachmentId, $targetUrl);
                $content = substr_replace($currentContent, $afterTag, $position, strlen($beforeTag));
            } else {
                if ($beforeBlockContent === '' || $currentContent !== $beforeBlockContent) {
                    wp_delete_attachment($newAttachmentId, true);
                    self::redirect($postId, 'changed_since');
                }
                $afterBlockContent = self::mutateBlockImage($currentContent, absint($preview['source_index'] ?? 0), array(
                    'attachment_id' => $newAttachmentId,
                    'url' => $targetUrl,
                ));
                if ($afterBlockContent === null) {
                    wp_delete_attachment($newAttachmentId, true);
                    self::redirect($postId, 'changed_since');
                }
                $content = $afterBlockContent;
            }
            $result = wp_update_post(array('ID' => $postId, 'post_content' => wp_slash($content)), true);
            if (is_wp_error($result)) {
                wp_delete_attachment($newAttachmentId, true);
                self::redirect($postId, 'error');
            }
        } else {
            if ((int)get_post_thumbnail_id($postId) !== absint($preview['before_featured_id'])) {
                wp_delete_attachment($newAttachmentId, true);
                self::redirect($postId, 'changed_since');
            }
            set_post_thumbnail($postId, $newAttachmentId);
        }

        self::recordHistory($postId, array(
            'id' => wp_generate_uuid4(), 'created_at' => current_time('mysql'), 'user_id' => get_current_user_id(),
            'operation' => 'webp', 'filename' => (string)$preview['filename'], 'attachment_id' => 0,
            'before_tag' => $beforeTag, 'after_tag' => $afterTag,
            'before_content' => $beforeBlockContent,
            'after_content' => $afterBlockContent,
            'before_attachment_alt' => '', 'after_attachment_alt' => '', 'before_decorative' => '', 'after_decorative' => '',
            'generated_attachment_id' => $newAttachmentId,
            'before_featured_id' => absint($preview['before_featured_id']),
            'original_bytes' => absint($preview['original_bytes']), 'optimized_bytes' => (int)filesize($targetPath),
        ));
        delete_transient(self::previewKey($token));
        self::redirect($postId, 'webp_applied');
    }

    public static function handleWebpCancel(): void
    {
        $postId = isset($_POST['post_id']) ? absint($_POST['post_id']) : 0;
        $token = isset($_POST['preview_token']) ? sanitize_key(wp_unslash($_POST['preview_token'])) : '';
        self::authorize($postId, 'rsosesu_image_seo_webp_cancel_' . $postId . '_' . $token);
        $preview = self::getWebpPreview($token, $postId);
        if ($preview) {
            wp_delete_file((string)$preview['temp_path']);
        }
        delete_transient(self::previewKey($token));
        self::redirect($postId, 'preview_cancelled');
    }

    public static function handleUndo(): void
    {
        $postId = isset($_POST['post_id']) ? absint($_POST['post_id']) : 0;
        self::authorize($postId, 'rsosesu_image_seo_undo_' . $postId);
        $history = self::getHistory($postId);
        $entry = $history[0] ?? null;
        if (!is_array($entry)) {
            self::redirect($postId, 'nothing_to_undo');
        }

        $post = get_post($postId);
        $afterTag = (string)($entry['after_tag'] ?? '');
        $beforeTag = (string)($entry['before_tag'] ?? '');
        $afterContent = (string)($entry['after_content'] ?? '');
        $beforeContent = (string)($entry['before_content'] ?? '');
        $hasContentSnapshot = $afterContent !== '' && $beforeContent !== '';
        if ($hasContentSnapshot) {
            if ((string)$post->post_content !== $afterContent) {
                self::redirect($postId, 'changed_since');
            }
            $result = wp_update_post(array('ID' => $postId, 'post_content' => wp_slash($beforeContent)), true);
            if (is_wp_error($result)) {
                self::redirect($postId, 'error');
            }
        }
        if ($afterTag !== '' && $beforeTag !== '') {
            $position = strpos((string)$post->post_content, $afterTag);
            if ($position === false) {
                self::redirect($postId, 'changed_since');
            }
            $content = substr_replace((string)$post->post_content, $beforeTag, $position, strlen($afterTag));
            $result = wp_update_post(array('ID' => $postId, 'post_content' => wp_slash($content)), true);
            if (is_wp_error($result)) {
                self::redirect($postId, 'error');
            }
        }

        if (($entry['operation'] ?? '') === 'webp' && $afterTag === '' && !$hasContentSnapshot) {
            $beforeFeaturedId = absint($entry['before_featured_id'] ?? 0);
            if ($beforeFeaturedId) {
                set_post_thumbnail($postId, $beforeFeaturedId);
            } else {
                delete_post_thumbnail($postId);
            }
        }

        $attachmentId = absint($entry['attachment_id'] ?? 0);
        $attachmentChanged = (string)($entry['before_attachment_alt'] ?? '') !== (string)($entry['after_attachment_alt'] ?? '')
            || (string)($entry['before_decorative'] ?? '') !== (string)($entry['after_decorative'] ?? '');
        if ($attachmentId && $attachmentChanged) {
            update_post_meta($attachmentId, '_wp_attachment_image_alt', (string)($entry['before_attachment_alt'] ?? ''));
            if ((string)($entry['before_decorative'] ?? '') === '1') {
                update_post_meta($attachmentId, self::DECORATIVE_META, '1');
            } else {
                delete_post_meta($attachmentId, self::DECORATIVE_META);
            }
        }
        $generatedAttachmentId = absint($entry['generated_attachment_id'] ?? 0);
        if ($generatedAttachmentId && get_post($generatedAttachmentId)) {
            wp_delete_attachment($generatedAttachmentId, true);
        }
        array_shift($history);
        update_post_meta($postId, self::HISTORY_META, wp_slash(array_values($history)));
        self::clearSiteReport();
        self::redirect($postId, 'undone');
    }

    private static function nodeSource(DOMElement $node): string
    {
        $parent = $node->parentNode;
        while ($parent instanceof DOMElement) {
            if ($parent->hasAttribute('data-rso-source')) {
                return $parent->getAttribute('data-rso-source') === 'featured' ? 'featured' : 'content';
            }
            $parent = $parent->parentNode;
        }
        return 'content';
    }

    private static function suggestAlt(int $attachmentId, string $filename, string $caption, string $context, string $postTitle): array
    {
        $candidates = array();
        if ($caption !== '') {
            $candidates[] = array('text' => $caption, 'basis' => 'attachment caption');
        }
        if ($attachmentId) {
            $attachmentTitle = trim(wp_strip_all_tags((string)get_the_title($attachmentId)));
            if ($attachmentTitle !== '' && !self::isGenericFilename($attachmentTitle) && !self::looksMachineGenerated($attachmentTitle)) {
                $candidates[] = array('text' => $attachmentTitle, 'basis' => 'media title');
            }
        }
        $filenameText = preg_replace('/-\d+x\d+$/', '', (string)pathinfo($filename, PATHINFO_FILENAME));
        $filenameText = trim((string)preg_replace('/[-_]+/', ' ', (string)$filenameText));
        if ($filenameText !== '' && !self::isGenericFilename($filename) && !self::looksMachineGenerated($filenameText)) {
            $candidates[] = array('text' => $filenameText, 'basis' => 'descriptive filename');
        }
        if ($context !== '' && mb_strlen($context) <= 120) {
            $candidates[] = array('text' => $context, 'basis' => 'nearby page text');
        }
        if ($postTitle !== '') {
            $candidates[] = array('text' => $postTitle, 'basis' => 'page title');
        }

        foreach ($candidates as $candidate) {
            $text = trim((string)preg_replace('/\s+/', ' ', (string)$candidate['text']));
            if ($text !== '') {
                return array(
                    'text' => wp_html_excerpt($text, 160, ''),
                    'basis' => (string)$candidate['basis'],
                );
            }
        }
        return array('text' => '', 'basis' => 'page context');
    }

    private static function looksMachineGenerated(string $value): bool
    {
        return (bool)preg_match('/\b(?:chatgpt|image|img|dsc|dcim|screenshot)\b/i', $value)
            || (bool)preg_match('/(?:^|\D)\d{4,}(?:\D|$)/', $value);
    }

    private static function storedImageTag(string $content, int $index): ?array
    {
        preg_match_all('/<img\b[^>]*>/i', $content, $matches, PREG_OFFSET_CAPTURE);
        if (!isset($matches[0][$index])) {
            return null;
        }
        return array(
            'tag' => (string)$matches[0][$index][0],
            'offset' => (int)$matches[0][$index][1],
        );
    }

    /**
     * Return the rendered image indexes which were explicitly marked decorative
     * in a supported dynamic block. The marker is stored alongside the block's
     * own image attributes because dynamic blocks do not contain persistent img
     * markup in post_content.
     */
    private static function decorativeBlockIndexes(string $content): array
    {
        if (!function_exists('parse_blocks')) {
            return array();
        }
        $blocks = parse_blocks($content);
        $index = 0;
        $decorative = array();
        self::walkBlocks($blocks, $index, -1, array(), $decorative, false);
        return $decorative;
    }

    private static function hasBlockImage(string $content, int $targetIndex): bool
    {
        if (!function_exists('parse_blocks')) {
            return false;
        }
        $blocks = parse_blocks($content);
        $index = 0;
        $decorative = array();
        return self::walkBlocks($blocks, $index, $targetIndex, array(), $decorative, false);
    }

    private static function mutateBlockImage(string $content, int $targetIndex, array $changes): ?string
    {
        if (!function_exists('parse_blocks') || !function_exists('serialize_blocks')) {
            return null;
        }
        $blocks = parse_blocks($content);
        $index = 0;
        $decorative = array();
        if (!self::walkBlocks($blocks, $index, $targetIndex, $changes, $decorative, true)) {
            return null;
        }
        return serialize_blocks($blocks);
    }

    private static function walkBlocks(array &$blocks, int &$index, int $targetIndex, array $changes, array &$decorative, bool $mutate): bool
    {
        foreach ($blocks as &$block) {
            if (isset($block['attrs']) && is_array($block['attrs'])) {
                if (self::walkBlockValues($block['attrs'], $index, $targetIndex, $changes, $decorative, $mutate)) {
                    return true;
                }
            }
            if (!empty($block['innerBlocks']) && is_array($block['innerBlocks'])) {
                if (self::walkBlocks($block['innerBlocks'], $index, $targetIndex, $changes, $decorative, $mutate)) {
                    return true;
                }
            }
        }
        unset($block);
        return false;
    }

    private static function walkBlockValues(array &$values, int &$index, int $targetIndex, array $changes, array &$decorative, bool $mutate): bool
    {
        $keys = self::blockImageKeys($values);
        if ($keys !== null) {
            $currentIndex = $index++;
            if (!empty($values['rsoDecorative'])) {
                $decorative[] = $currentIndex;
            }
            if ($currentIndex === $targetIndex) {
                if ($mutate) {
                    if (array_key_exists('alt', $changes)) {
                        $values[$keys['alt']] = (string)$changes['alt'];
                    }
                    if (array_key_exists('decorative', $changes)) {
                        if ($changes['decorative']) {
                            $values[$keys['alt']] = '';
                            $values['rsoDecorative'] = true;
                        } else {
                            unset($values['rsoDecorative']);
                        }
                    }
                    if (!empty($changes['attachment_id'])) {
                        $values[$keys['id']] = absint($changes['attachment_id']);
                    }
                    if (!empty($changes['url'])) {
                        $values[$keys['url']] = esc_url_raw((string)$changes['url']);
                    }
                }
                return true;
            }
            return false;
        }

        foreach ($values as &$value) {
            if (is_array($value) && self::walkBlockValues($value, $index, $targetIndex, $changes, $decorative, $mutate)) {
                return true;
            }
        }
        unset($value);
        return false;
    }

    private static function blockImageKeys(array $values): ?array
    {
        if (array_key_exists('mediaId', $values) || array_key_exists('mediaUrl', $values)) {
            return array('id' => 'mediaId', 'url' => 'mediaUrl', 'alt' => 'mediaAlt');
        }
        if (array_key_exists('imageId', $values) || array_key_exists('imageUrl', $values)) {
            return array('id' => 'imageId', 'url' => 'imageUrl', 'alt' => 'imageAlt');
        }
        return null;
    }

    private static function optimizedImageTag(string $tag, int $attachmentId, string $url): string
    {
        $tag = self::setAttribute($tag, 'src', $url);
        $class = self::attribute($tag, 'class');
        if (preg_match('/(?:^|\s)wp-image-\d+(?:\s|$)/', $class)) {
            $class = (string)preg_replace('/(?:^|\s)wp-image-\d+(?=\s|$)/', ' wp-image-' . $attachmentId, $class, 1);
        } else {
            $class = trim($class . ' wp-image-' . $attachmentId);
        }
        $tag = self::setAttribute($tag, 'class', trim($class));
        $metadata = wp_get_attachment_metadata($attachmentId);
        if (!empty($metadata['width']) && !empty($metadata['height'])) {
            $tag = self::setAttribute($tag, 'width', (string)absint($metadata['width']));
            $tag = self::setAttribute($tag, 'height', (string)absint($metadata['height']));
        }
        $srcset = wp_get_attachment_image_srcset($attachmentId, 'full');
        $sizes = wp_get_attachment_image_sizes($attachmentId, 'full');
        if ($srcset) {
            $tag = self::setAttribute($tag, 'srcset', $srcset);
        } else {
            $tag = self::removeAttribute($tag, 'srcset');
        }
        if ($sizes) {
            $tag = self::setAttribute($tag, 'sizes', $sizes);
        } else {
            $tag = self::removeAttribute($tag, 'sizes');
        }
        return $tag;
    }

    private static function sameImage(string $tag, array $image): bool
    {
        $attachmentId = absint($image['attachment_id'] ?? 0);
        if ($attachmentId && preg_match('/(?:^|\s)wp-image-' . preg_quote((string)$attachmentId, '/') . '(?:\s|$)/i', self::attribute($tag, 'class'))) {
            return true;
        }
        $storedSrc = self::attribute($tag, 'src');
        $auditSrc = (string)($image['src'] ?? '');
        return self::normalizedImageName($storedSrc) !== ''
            && self::normalizedImageName($storedSrc) === self::normalizedImageName($auditSrc);
    }

    private static function normalizedImageName(string $url): string
    {
        $name = strtolower((string)pathinfo((string)wp_parse_url($url, PHP_URL_PATH), PATHINFO_FILENAME));
        return (string)preg_replace('/-\d+x\d+$/', '', $name);
    }

    private static function attribute(string $tag, string $name): string
    {
        if (preg_match('/\s' . preg_quote($name, '/') . '\s*=\s*(["\'])(.*?)\1/is', $tag, $matches)) {
            return html_entity_decode((string)$matches[2], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }
        return '';
    }

    private static function setAttribute(string $tag, string $name, string $value): string
    {
        $encoded = htmlspecialchars($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $pattern = '/\s' . preg_quote($name, '/') . '\s*=\s*(["\']).*?\1/is';
        if (preg_match($pattern, $tag)) {
            return (string)preg_replace($pattern, ' ' . $name . '="' . $encoded . '"', $tag, 1);
        }
        $position = str_ends_with($tag, '/>') ? -2 : -1;
        return substr($tag, 0, $position) . ' ' . $name . '="' . $encoded . '"' . substr($tag, $position);
    }

    private static function removeAttribute(string $tag, string $name): string
    {
        return (string)preg_replace('/\s' . preg_quote($name, '/') . '\s*=\s*(["\']).*?\1/is', '', $tag, 1);
    }

    private static function authorize(int $postId, string $nonceAction): void
    {
        if (!$postId || !current_user_can('manage_options') || !current_user_can('edit_post', $postId)) {
            wp_die(esc_html__('You are not allowed to update this content.', 'raschgroup-seo-suite'), 403);
        }
        check_admin_referer($nonceAction);
    }

    private static function recordHistory(int $postId, array $entry): void
    {
        $history = self::getHistory($postId);
        array_unshift($history, $entry);
        update_post_meta($postId, self::HISTORY_META, wp_slash(array_slice($history, 0, 10)));
        self::clearSiteReport();
    }

    private static function previewKey(string $token): string
    {
        return 'rsosesu_image_webp_' . md5($token);
    }

    private static function siteReportKey(): string
    {
        return self::SITE_REPORT_TRANSIENT . get_current_user_id();
    }

    private static function sitePlanKey(string $token): string
    {
        return self::SITE_PLAN_TRANSIENT . get_current_user_id() . '_' . md5($token);
    }

    private static function clearSiteReport(): void
    {
        if (get_current_user_id()) {
            delete_transient(self::siteReportKey());
        }
    }

    private static function cleanPreviewDirectory(string $directory): void
    {
        $files = glob(trailingslashit($directory) . '*-preview*.webp');
        if (!is_array($files)) {
            return;
        }
        foreach ($files as $file) {
            if (is_file($file) && filemtime($file) < time() - HOUR_IN_SECONDS) {
                wp_delete_file($file);
            }
        }
    }

    private static function redirect(int $postId, string $status, array $extra = array()): never
    {
        wp_safe_redirect(add_query_arg(array_merge(array(
            'page' => 'rsosesu_image_seo',
            'post_id' => $postId,
            'image_status' => sanitize_key($status),
        ), $extra), admin_url('admin.php')));
        exit;
    }

    private static function attachmentId(DOMElement $node, string $src): int
    {
        if (preg_match('/(?:^|\s)wp-image-(\d+)(?:\s|$)/', $node->getAttribute('class'), $matches)) {
            return absint($matches[1]);
        }
        if ($src === '') {
            return 0;
        }
        $attachmentId = absint(attachment_url_to_postid($src));
        if ($attachmentId) {
            return $attachmentId;
        }
        $originalUrl = (string)preg_replace('/-\d+x\d+(?=\.[a-z0-9]+(?:\?.*)?$)/i', '', $src);
        return $originalUrl !== $src ? absint(attachment_url_to_postid($originalUrl)) : 0;
    }

    private static function localPathFromUrl(string $url): string
    {
        if (!self::isLocalUrl($url)) {
            return '';
        }
        $uploads = wp_get_upload_dir();
        $baseUrl = (string)($uploads['baseurl'] ?? '');
        if ($baseUrl === '' || !str_starts_with($url, $baseUrl)) {
            return '';
        }
        $relative = ltrim(rawurldecode(substr($url, strlen($baseUrl))), '/');
        return trailingslashit((string)$uploads['basedir']) . $relative;
    }

    private static function isLocalUrl(string $url): bool
    {
        $host = strtolower((string)wp_parse_url($url, PHP_URL_HOST));
        $siteHost = strtolower((string)wp_parse_url(home_url('/'), PHP_URL_HOST));
        return $host === '' || ($siteHost !== '' && $host === $siteHost);
    }

    private static function caption(DOMElement $node, DOMXPath $xpath, int $attachmentId): string
    {
        $captions = $xpath->query('ancestor::figure[1]/figcaption', $node);
        if ($captions && $captions->length > 0) {
            return trim(wp_strip_all_tags((string)$captions->item(0)->textContent));
        }
        return $attachmentId ? trim((string)wp_get_attachment_caption($attachmentId)) : '';
    }

    private static function nearbyContext(DOMElement $node, DOMXPath $xpath): string
    {
        $nodes = $xpath->query('(ancestor::figure[1]/preceding-sibling::*[self::p or self::h2 or self::h3][1] | ancestor::figure[1]/following-sibling::*[self::p or self::h2 or self::h3][1] | preceding::*[self::p or self::h2 or self::h3][1])[last()]', $node);
        if (!$nodes || $nodes->length === 0) {
            return '';
        }
        return wp_html_excerpt(trim(wp_strip_all_tags((string)$nodes->item(0)->textContent)), 160, '…');
    }

    private static function isWeakAlt(string $alt, string $filename): bool
    {
        $normalized = strtolower(trim($alt));
        $base = strtolower((string)pathinfo($filename, PATHINFO_FILENAME));
        return in_array($normalized, array('image', 'photo', 'picture', 'bild', 'foto'), true)
            || ($base !== '' && str_replace(array('-', '_'), ' ', $base) === $normalized);
    }

    private static function isGenericFilename(string $filename): bool
    {
        $base = strtolower((string)pathinfo($filename, PATHINFO_FILENAME));
        return (bool)preg_match('/^(?:img|dsc|dcim|pxl|image|photo|picture|screenshot)[-_ ]?\d+/i', $base)
            || (bool)preg_match('/^[a-f0-9]{16,}$/i', $base);
    }

    private static function addFinding(array &$findings, string $severity, string $title, string $message): void
    {
        $findings[] = compact('severity', 'title', 'message');
    }
}
