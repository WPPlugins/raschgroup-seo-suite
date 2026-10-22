<?php
defined('ABSPATH') || exit;
$rsosesuAction = sanitize_key((string)filter_input(INPUT_GET, 'action'));
$rsosesuPostId = absint(filter_input(INPUT_GET, 'id'));
$rsosesuPostRef = sanitize_text_field((string)filter_input(INPUT_GET, 'ref'));
$rsosesuPostRef = $rsosesuPostRef !== '' ? $rsosesuPostRef : ($rsosesuPostId > 0 ? (string)$rsosesuPostId : '');
$rsosesuIsDetails = $rsosesuAction === 'more_details' && ($rsosesuPostId > 0
    || $rsosesuPostRef === \Raschgroup\SeoSuite\RemoteAnalysisAdapter::HOMEPAGE_REF
    || preg_match('/^category:[1-9]\d*$/', $rsosesuPostRef)
    || preg_match('/^term:[a-z0-9_-]+:[1-9]\d*$/', $rsosesuPostRef)
    || preg_match('/^archive:[a-z0-9_-]+$/', $rsosesuPostRef));
?>
<div class="wrap rsosesu-modern-admin">
    <div id="rsosesu-crawler-modern" data-mode="<?php echo esc_attr($rsosesuIsDetails ? 'details' : 'table'); ?>" data-post-ref="<?php echo esc_attr($rsosesuPostRef); ?>">
        <div class="rsosesu-modern-loading" role="status" aria-live="polite">
            <span class="rsosesu-modern-spinner" aria-hidden="true"></span>
            <strong><?php echo esc_html($rsosesuIsDetails ? 'Loading service analysis …' : 'Analyzing crawler data …'); ?></strong>
            <small>Evaluating and prioritizing SEO signals.</small>
        </div>
    </div>
    <noscript><div class="notice notice-error"><p><?php esc_html_e('JavaScript is required to use the crawler.', 'raschgroup-seo-suite'); ?></p></div></noscript>
</div>
