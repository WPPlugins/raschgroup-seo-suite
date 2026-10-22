<?php

namespace Raschgroup\SeoSuite;

class ReportDownload
{
    private const REPORTS = array('crawler-reports', 'crawler-selection', 'post-details');
    private const TYPES = array('pdf', 'xml');

    public function __construct()
    {
        add_action('admin_post_rsosesu_download_report', array($this, 'download'));
        self::removeLegacyPublicReports();
    }

    public static function directory(): string
    {
        $siteKey = substr(hash('sha256', ABSPATH . wp_salt('auth')), 0, 20);
        $directory = trailingslashit(get_temp_dir()) . 'rsosesu-reports-' . $siteKey;
        if (!is_dir($directory)) {
            wp_mkdir_p($directory);
        }

        return trailingslashit($directory);
    }

    public static function path(string $report, string $type): string
    {
        self::assertAllowed($report, $type);
        return self::directory() . $report . '.' . $type;
    }

    public static function url(string $report, string $type): string
    {
        self::assertAllowed($report, $type);
        return add_query_arg(
            array(
                'action' => 'rsosesu_download_report',
                'report' => $report,
                'type' => $type,
                '_wpnonce' => wp_create_nonce('rsosesu_download_report_' . $report . '_' . $type),
            ),
            admin_url('admin-post.php')
        );
    }

    public function download(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You are not allowed to download this report.', 'raschgroup-seo-suite'), '', array('response' => 403));
        }

        $report = isset($_GET['report']) ? sanitize_key(wp_unslash($_GET['report'])) : '';
        $type = isset($_GET['type']) ? sanitize_key(wp_unslash($_GET['type'])) : '';
        if (!in_array($report, self::REPORTS, true) || !in_array($type, self::TYPES, true)) {
            wp_die(esc_html__('Invalid report.', 'raschgroup-seo-suite'), '', array('response' => 400));
        }

        check_admin_referer('rsosesu_download_report_' . $report . '_' . $type);
        $path = self::path($report, $type);
        if (!is_file($path) || !is_readable($path)) {
            wp_die(esc_html__('The report is no longer available. Generate it again.', 'raschgroup-seo-suite'), '', array('response' => 404));
        }

        nocache_headers();
        header('Content-Type: ' . ($type === 'pdf' ? 'application/pdf' : 'application/xml') . '; charset=UTF-8');
        header('Content-Disposition: attachment; filename="raschgroup-rsosesu-' . $report . '.' . $type . '"');
        header('X-Content-Type-Options: nosniff');
        global $wp_filesystem;
        if (!$wp_filesystem) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
            WP_Filesystem();
        }
        $contents = $wp_filesystem ? $wp_filesystem->get_contents($path) : false;
        if ($contents === false) {
            wp_die(esc_html__('The report could not be read.', 'raschgroup-seo-suite'), '', array('response' => 500));
        }
        header('Content-Length: ' . (string)strlen($contents));
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Authorized binary/XML file download.
        echo $contents;
        exit;
    }

    private static function assertAllowed(string $report, string $type): void
    {
        if (!in_array($report, self::REPORTS, true) || !in_array($type, self::TYPES, true)) {
            throw new \InvalidArgumentException('Invalid RSO report target.');
        }
    }

    private static function removeLegacyPublicReports(): void
    {
        foreach (self::REPORTS as $report) {
            foreach (self::TYPES as $type) {
                $legacyPath = RSOSESU_PLUGIN_DIR . $report . '.' . $type;
                if (is_file($legacyPath)) {
                    wp_delete_file($legacyPath);
                }
            }
        }
    }
}
