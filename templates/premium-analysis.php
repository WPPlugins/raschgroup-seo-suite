<?php
defined('ABSPATH') || exit;

if (!current_user_can('manage_options')) {
    wp_die(esc_html__('You are not allowed to access this page.', 'raschgroup-seo-suite'));
}

?>
<div class="wrap rsosesu-modern-admin">
    <div id="rsosesu-premium-analysis-modern" data-mode="premium">
        <div class="rsosesu-modern-loading" role="status" aria-live="polite">
            <span class="rsosesu-modern-spinner" aria-hidden="true"></span>
            <strong><?php esc_html_e('Premium SEO Analysis is loading…', 'raschgroup-seo-suite'); ?></strong>
            <small>Preparing published content and analysis options.</small>
        </div>
    </div>
    <noscript>
        <div class="notice notice-error"><p><?php esc_html_e('JavaScript is required to use Premium SEO Analysis.', 'raschgroup-seo-suite'); ?></p></div>
    </noscript>
</div>
