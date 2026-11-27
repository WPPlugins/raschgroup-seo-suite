<?php
defined('ABSPATH') || exit;

if (!current_user_can('manage_options')) {
    wp_die(esc_html__('You are not allowed to access Image SEO.', 'raschgroup-seo-suite'), 403);
}

$rsosesuImageChoices = \Raschgroup\SeoSuite\ImageSeoAudit::getContentChoices();
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only content selection; no state is changed.
$rsosesuImagePostId = isset($_GET['post_id']) ? absint($_GET['post_id']) : 0;
$rsosesuImageAudit = $rsosesuImagePostId ? \Raschgroup\SeoSuite\ImageSeoAudit::auditPost($rsosesuImagePostId) : null;
$rsosesuImageHistory = $rsosesuImagePostId ? \Raschgroup\SeoSuite\ImageSeoAudit::getHistory($rsosesuImagePostId) : array();
$rsosesuImageWebpSupported = \Raschgroup\SeoSuite\ImageSeoAudit::supportsWebp();
$rsosesuImageSiteReport = \Raschgroup\SeoSuite\ImageSeoAudit::getSiteReport();
$rsosesuImageLicenseState = \Raschgroup\SeoSuite\License::getInstance()->getLicenseState();
$rsosesuImageLicenseExpiryValue = trim((string)($rsosesuImageLicenseState['license_expires_at'] ?? ''));
$rsosesuImageLicenseExpiry = \Raschgroup\SeoSuite\License::parseUtcTimestamp($rsosesuImageLicenseExpiryValue);
$rsosesuImageLicenseActive = ($rsosesuImageLicenseState['license_status'] ?? '') === 'active'
    && ($rsosesuImageLicenseExpiryValue === '' || ($rsosesuImageLicenseExpiry !== null && $rsosesuImageLicenseExpiry > time()));
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only lookup of a user-bound plan transient.
$rsosesuImagePlanToken = isset($_GET['image_plan']) ? sanitize_key(wp_unslash($_GET['image_plan'])) : '';
$rsosesuImageSitePlan = \Raschgroup\SeoSuite\ImageSeoAudit::getSitePlan($rsosesuImagePlanToken);
$rsosesuImagePlanNotice = \Raschgroup\SeoSuite\ImageSeoAudit::getSitePlanNotice();
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only report filtering.
$rsosesuImageReportFilter = isset($_GET['image_filter']) ? sanitize_key(wp_unslash($_GET['image_filter'])) : 'all';
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only report filtering.
$rsosesuImageReportSearch = isset($_GET['image_search']) ? sanitize_text_field(wp_unslash($_GET['image_search'])) : '';
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only report sorting.
$rsosesuImageReportSort = isset($_GET['image_sort']) ? sanitize_key(wp_unslash($_GET['image_sort'])) : 'priority';
$rsosesuImageReportFilters = array('all', 'critical', 'missing_alt', 'large', 'modern_format', 'dimensions', 'responsive');
if (!in_array($rsosesuImageReportFilter, $rsosesuImageReportFilters, true)) {
    $rsosesuImageReportFilter = 'all';
}
if (!in_array($rsosesuImageReportSort, array('priority', 'file_size', 'page', 'filename'), true)) {
    $rsosesuImageReportSort = 'priority';
}
$rsosesuImageReportRows = is_array($rsosesuImageSiteReport) ? (array)($rsosesuImageSiteReport['rows'] ?? array()) : array();
$rsosesuImageReportRows = array_values(array_filter($rsosesuImageReportRows, static function (array $row) use ($rsosesuImageReportFilter, $rsosesuImageReportSearch): bool {
    if ($rsosesuImageReportFilter === 'critical' && ($row['priority'] ?? '') !== 'high') {
        return false;
    }
    if ($rsosesuImageReportFilter !== 'all' && $rsosesuImageReportFilter !== 'critical' && !in_array($rsosesuImageReportFilter, (array)($row['issue_codes'] ?? array()), true)) {
        return false;
    }
    if ($rsosesuImageReportSearch !== '') {
        $haystack = strtolower(implode(' ', array((string)($row['post_title'] ?? ''), (string)($row['filename'] ?? ''), (string)($row['alt'] ?? ''))));
        if (!str_contains($haystack, strtolower($rsosesuImageReportSearch))) {
            return false;
        }
    }
    return true;
}));
usort($rsosesuImageReportRows, static function (array $left, array $right) use ($rsosesuImageReportSort): int {
    if ($rsosesuImageReportSort === 'file_size') {
        return ((int)($right['file_size'] ?? 0)) <=> ((int)($left['file_size'] ?? 0));
    }
    if ($rsosesuImageReportSort === 'page') {
        return strcasecmp((string)($left['post_title'] ?? ''), (string)($right['post_title'] ?? ''));
    }
    if ($rsosesuImageReportSort === 'filename') {
        return strcasecmp((string)($left['filename'] ?? ''), (string)($right['filename'] ?? ''));
    }
    return (((int)($right['score'] ?? 0)) <=> ((int)($left['score'] ?? 0))) ?: (((int)($right['file_size'] ?? 0)) <=> ((int)($left['file_size'] ?? 0)));
});
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only redirect status produced by a nonce-protected action.
$rsosesuImageStatus = isset($_GET['image_status']) ? sanitize_key(wp_unslash($_GET['image_status'])) : '';
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only lookup of a user-bound temporary preview.
$rsosesuWebpPreviewToken = isset($_GET['webp_preview']) ? sanitize_key(wp_unslash($_GET['webp_preview'])) : '';
$rsosesuWebpPreview = $rsosesuImagePostId ? \Raschgroup\SeoSuite\ImageSeoAudit::getWebpPreview($rsosesuWebpPreviewToken, $rsosesuImagePostId) : null;
$rsosesuImageNotices = array(
    'updated' => array('success', 'The selected image setting was updated and added to history.'),
    'undone' => array('success', 'The latest Image SEO change was restored.'),
    'not_found' => array('error', 'The stored image markup no longer matches the audit. Run the audit again before changing it.'),
    'empty_alt' => array('error', 'Enter an alternative text, or mark the image as decorative.'),
    'dimensions_unavailable' => array('error', 'The source dimensions could not be determined.'),
    'not_available' => array('error', 'This technical action is not available for the selected image placement.'),
    'nothing_to_undo' => array('warning', 'There is no Image SEO change to undo.'),
    'changed_since' => array('error', 'The image markup changed after this history entry. It was not overwritten.'),
    'error' => array('error', 'The image setting could not be updated.'),
    'preview_ready' => array('success', 'The WebP preview is ready. Review the real file-size difference before applying it.'),
    'preview_cancelled' => array('success', 'The temporary WebP preview was deleted.'),
    'preview_expired' => array('warning', 'The WebP preview expired or is no longer available. Create a new preview.'),
    'webp_applied' => array('success', 'The optimized WebP was applied to this image placement. The original image remains available.'),
    'webp_unsupported' => array('error', 'This server cannot create WebP images. Enable WebP support in the PHP image library first.'),
    'webp_unavailable' => array('error', 'WebP optimization is available only for local JPEG and PNG media attachments.'),
    'webp_failed' => array('error', 'The WebP file could not be generated.'),
    'webp_no_savings' => array('warning', 'The generated WebP was not smaller than the original, so it was discarded.'),
    'site_scan_complete' => array('success', 'The website image report was updated.'),
    'site_plan_ready' => array('success', 'The licensed website image optimization plan is ready for review.'),
    'site_plan_error' => array('error', $rsosesuImagePlanNotice !== '' ? $rsosesuImagePlanNotice : 'The licensed image optimization plan could not be created.'),
);
$rsosesuImageFormatBytes = static function (?int $bytes): string {
    return $bytes === null ? 'Not available' : size_format($bytes, 1);
};
?>

<div class="wrap rsosesu-image-seo">
    <header class="rsosesu-image-seo__hero">
        <div>
            <span class="rsosesu-image-seo__kicker">Local image audit</span>
            <h1>Image SEO</h1>
            <p>Review image accessibility, responsive markup, file size, format and loading behavior before making changes.</p>
        </div>
        <span class="rsosesu-image-seo__hero-icon" aria-hidden="true">
            <span class="dashicons dashicons-format-image"></span>
        </span>
    </header>

    <?php if ($rsosesuImageStatus !== '' && isset($rsosesuImageNotices[$rsosesuImageStatus])) : ?>
        <div class="notice notice-<?php echo esc_attr($rsosesuImageNotices[$rsosesuImageStatus][0]); ?> inline rsosesu-image-seo__notice"><p><?php echo esc_html($rsosesuImageNotices[$rsosesuImageStatus][1]); ?></p></div>
    <?php endif; ?>

    <form class="rsosesu-image-seo__selector" method="get" action="<?php echo esc_url(admin_url('admin.php')); ?>">
        <input type="hidden" name="page" value="rsosesu_image_seo">
        <div>
            <label for="rsosesu-image-post">Published post or page</label>
            <select id="rsosesu-image-post" name="post_id" required>
                <option value="">Select content to inspect</option>
                <?php foreach ($rsosesuImageChoices as $rsosesuImageChoice) : ?>
                    <option value="<?php echo esc_attr((string)$rsosesuImageChoice->ID); ?>" <?php selected($rsosesuImagePostId, $rsosesuImageChoice->ID); ?>>
                        <?php echo esc_html(get_the_title($rsosesuImageChoice) ?: '(Untitled)'); ?> · <?php echo esc_html(ucfirst($rsosesuImageChoice->post_type)); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <button class="button button-primary" type="submit"><span class="dashicons dashicons-search" aria-hidden="true"></span> Inspect images</button>
    </form>

    <?php if ($rsosesuImagePostId && !$rsosesuImageAudit) : ?>
        <div class="notice notice-error inline"><p>The selected published post or page could not be inspected.</p></div>
    <?php elseif ($rsosesuImageAudit) : ?>
        <?php $rsosesuImageSummary = $rsosesuImageAudit['summary']; ?>
        <section class="rsosesu-image-seo__heading">
            <div>
                <span>Audit result</span>
                <h2><?php echo esc_html(get_the_title($rsosesuImageAudit['post']) ?: '(Untitled)'); ?></h2>
                <p>Rendered content and the featured image were checked locally. Theme backgrounds, logos and external page chrome are outside this audit.</p>
            </div>
            <div class="rsosesu-image-seo__links">
                <a href="<?php echo esc_url(get_edit_post_link($rsosesuImagePostId)); ?>">Edit content</a>
                <a href="<?php echo esc_url(get_permalink($rsosesuImagePostId)); ?>" target="_blank" rel="noopener noreferrer">View page</a>
            </div>
        </section>

        <div class="rsosesu-image-seo__summary">
            <article><span>Images</span><strong><?php echo esc_html((string)$rsosesuImageSummary['images']); ?></strong><small>inspected placements</small></article>
            <article class="is-critical"><span>Critical</span><strong><?php echo esc_html((string)$rsosesuImageSummary['critical']); ?></strong><small>accessibility or broken-source findings</small></article>
            <article class="is-warning"><span>Warnings</span><strong><?php echo esc_html((string)$rsosesuImageSummary['warning']); ?></strong><small>performance or markup findings</small></article>
            <article class="is-info"><span>Opportunities</span><strong><?php echo esc_html((string)$rsosesuImageSummary['info']); ?></strong><small>optional improvements</small></article>
        </div>

        <?php if (!$rsosesuImageWebpSupported) : ?>
            <div class="rsosesu-image-seo__capability"><span class="dashicons dashicons-warning" aria-hidden="true"></span><div><strong>WebP generation is unavailable on this server</strong><p>The audit and metadata repairs still work. The PHP image library must be built with WebP support before previews can be generated.</p></div></div>
        <?php endif; ?>

        <?php if ($rsosesuWebpPreview) :
            $rsosesuWebpSaving = max(0, 100 - (int)round(((int)$rsosesuWebpPreview['webp_bytes'] / max(1, (int)$rsosesuWebpPreview['original_bytes'])) * 100));
            ?>
            <section class="rsosesu-image-seo__webp-preview">
                <div class="rsosesu-image-seo__webp-heading"><div><span>WebP preview</span><h2>Review the optimized file</h2><p>The preview is temporary. Applying it creates a new WordPress attachment and keeps the original file unchanged.</p></div><strong><?php echo esc_html((string)$rsosesuWebpSaving); ?>% smaller</strong></div>
                <div class="rsosesu-image-seo__comparison">
                    <figure><img src="<?php echo esc_url($rsosesuWebpPreview['original_url']); ?>" alt=""><figcaption><strong>Original</strong><span><?php echo esc_html(size_format((int)$rsosesuWebpPreview['original_bytes'], 1)); ?></span></figcaption></figure>
                    <figure><img src="<?php echo esc_url($rsosesuWebpPreview['temp_url']); ?>" alt=""><figcaption><strong>WebP preview</strong><span><?php echo esc_html(size_format((int)$rsosesuWebpPreview['webp_bytes'], 1)); ?></span></figcaption></figure>
                </div>
                <div class="rsosesu-image-seo__webp-actions">
                    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>"><input type="hidden" name="action" value="rsosesu_image_seo_webp_cancel"><input type="hidden" name="post_id" value="<?php echo esc_attr((string)$rsosesuImagePostId); ?>"><input type="hidden" name="preview_token" value="<?php echo esc_attr($rsosesuWebpPreviewToken); ?>"><?php wp_nonce_field('rsosesu_image_seo_webp_cancel_' . $rsosesuImagePostId . '_' . $rsosesuWebpPreviewToken); ?><button class="button" type="submit">Discard preview</button></form>
                    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>"><input type="hidden" name="action" value="rsosesu_image_seo_webp_apply"><input type="hidden" name="post_id" value="<?php echo esc_attr((string)$rsosesuImagePostId); ?>"><input type="hidden" name="preview_token" value="<?php echo esc_attr($rsosesuWebpPreviewToken); ?>"><?php wp_nonce_field('rsosesu_image_seo_webp_apply_' . $rsosesuImagePostId . '_' . $rsosesuWebpPreviewToken); ?><button class="button button-primary" type="submit">Apply optimized WebP</button></form>
                </div>
            </section>
        <?php endif; ?>

        <?php if ($rsosesuImageHistory) :
            $rsosesuLatestImageChange = $rsosesuImageHistory[0];
            ?>
            <section class="rsosesu-image-seo__history">
                <div>
                    <span class="dashicons dashicons-backup" aria-hidden="true"></span>
                    <div><strong>Latest saved change</strong><p><?php echo esc_html(ucfirst((string)($rsosesuLatestImageChange['operation'] ?? 'update'))); ?> · <?php echo esc_html((string)($rsosesuLatestImageChange['filename'] ?? 'Image')); ?> · <?php echo esc_html(mysql2date(get_option('date_format') . ' ' . get_option('time_format'), (string)($rsosesuLatestImageChange['created_at'] ?? ''), true)); ?></p></div>
                </div>
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                    <input type="hidden" name="action" value="rsosesu_image_seo_undo">
                    <input type="hidden" name="post_id" value="<?php echo esc_attr((string)$rsosesuImagePostId); ?>">
                    <?php wp_nonce_field('rsosesu_image_seo_undo_' . $rsosesuImagePostId); ?>
                    <button class="button" type="submit">Undo latest change</button>
                </form>
            </section>
        <?php endif; ?>

        <?php if (!empty($rsosesuImageAudit['error'])) : ?>
            <div class="notice notice-error inline"><p><?php echo esc_html($rsosesuImageAudit['error']); ?></p></div>
        <?php elseif (!$rsosesuImageAudit['images']) : ?>
            <section class="rsosesu-image-seo__empty"><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span><h2>No content images found</h2><p>This page has no featured image or rendered image inside its content.</p></section>
        <?php else : ?>
            <div class="rsosesu-image-seo__results">
                <?php foreach ($rsosesuImageAudit['images'] as $rsosesuImageIndex => $rsosesuImage) : ?>
                    <article class="rsosesu-image-seo__image-card">
                        <div class="rsosesu-image-seo__preview">
                            <?php if ($rsosesuImage['src']) : ?><img src="<?php echo esc_url($rsosesuImage['src']); ?>" alt=""><?php else : ?><span class="dashicons dashicons-format-image" aria-hidden="true"></span><?php endif; ?>
                        </div>
                        <div class="rsosesu-image-seo__image-body">
                            <div class="rsosesu-image-seo__image-title">
                                <div><span>Image <?php echo esc_html((string)($rsosesuImageIndex + 1)); ?></span><h3><?php echo esc_html($rsosesuImage['filename']); ?></h3></div>
                                <?php if (!$rsosesuImage['findings']) : ?><span class="rsosesu-image-seo__clean">No findings</span><?php endif; ?>
                            </div>
                            <dl class="rsosesu-image-seo__facts">
                                <div><dt>File</dt><dd><?php echo esc_html($rsosesuImage['format']); ?> · <?php echo esc_html($rsosesuImageFormatBytes($rsosesuImage['file_size'])); ?></dd></div>
                                <div><dt>Source pixels</dt><dd><?php echo $rsosesuImage['intrinsic_width'] ? esc_html($rsosesuImage['intrinsic_width'] . ' × ' . $rsosesuImage['intrinsic_height']) : 'Not available'; ?></dd></div>
                                <div><dt>HTML dimensions</dt><dd><?php echo ($rsosesuImage['width'] && $rsosesuImage['height']) ? esc_html($rsosesuImage['width'] . ' × ' . $rsosesuImage['height']) : 'Incomplete'; ?></dd></div>
                                <div><dt>Responsive</dt><dd><?php echo $rsosesuImage['responsive'] ? 'srcset available' : 'No srcset'; ?></dd></div>
                                <div><dt>Loading</dt><dd><?php echo esc_html($rsosesuImage['loading']); ?></dd></div>
                                <div><dt>Alt text</dt><dd><?php echo $rsosesuImage['decorative'] ? 'Decorative' : ($rsosesuImage['alt'] !== '' ? esc_html($rsosesuImage['alt']) : 'Missing'); ?></dd></div>
                            </dl>
                            <?php if ($rsosesuImage['caption'] !== '') : ?><p class="rsosesu-image-seo__caption"><strong>Caption:</strong> <?php echo esc_html($rsosesuImage['caption']); ?></p><?php endif; ?>
                            <?php if ($rsosesuImage['findings']) : ?>
                                <ul class="rsosesu-image-seo__findings">
                                    <?php foreach ($rsosesuImage['findings'] as $rsosesuImageFinding) : ?>
                                        <li class="is-<?php echo esc_attr($rsosesuImageFinding['severity']); ?>">
                                            <span class="dashicons <?php echo $rsosesuImageFinding['severity'] === 'critical' ? 'dashicons-dismiss' : ($rsosesuImageFinding['severity'] === 'warning' ? 'dashicons-warning' : 'dashicons-info-outline'); ?>" aria-hidden="true"></span>
                                            <div><strong><?php echo esc_html($rsosesuImageFinding['title']); ?></strong><p><?php echo esc_html($rsosesuImageFinding['message']); ?></p></div>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                            <section class="rsosesu-image-seo__actions" aria-label="Review and update image settings">
                                <div class="rsosesu-image-seo__action-heading">
                                    <div><strong>Context-derived alt-text draft</strong><p>No image recognition or AI is used. The draft is based on <?php echo esc_html($rsosesuImage['suggestion_basis']); ?> and must be reviewed before saving.</p></div>
                                    <div class="rsosesu-image-seo__action-guide">
                                        <span>Manual review required</span>
                                        <button class="rsosesu-image-seo__info-button" type="button" data-rsosesu-image-action-help aria-label="Open the image action guide" aria-haspopup="dialog" aria-controls="rsosesu-image-action-guide"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span></button>
                                    </div>
                                </div>
                                <form class="rsosesu-image-seo__alt-form" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                                    <input type="hidden" name="action" value="rsosesu_image_seo_update">
                                    <input type="hidden" name="operation" value="alt">
                                    <input type="hidden" name="post_id" value="<?php echo esc_attr((string)$rsosesuImagePostId); ?>">
                                    <input type="hidden" name="image_index" value="<?php echo esc_attr((string)$rsosesuImageIndex); ?>">
                                    <?php wp_nonce_field('rsosesu_image_seo_update_' . $rsosesuImagePostId); ?>
                                    <label for="rsosesu-image-alt-<?php echo esc_attr((string)$rsosesuImageIndex); ?>">Alternative text</label>
                                    <div>
                                        <input id="rsosesu-image-alt-<?php echo esc_attr((string)$rsosesuImageIndex); ?>" type="text" name="alt_text" maxlength="180" value="<?php echo esc_attr($rsosesuImage['alt'] !== '' ? $rsosesuImage['alt'] : $rsosesuImage['suggested_alt']); ?>" placeholder="Describe the image purpose">
                                        <button class="button button-primary" type="submit">Save reviewed alt text</button>
                                    </div>
                                </form>
                                <div class="rsosesu-image-seo__quick-actions">
                                    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                                        <input type="hidden" name="action" value="rsosesu_image_seo_update"><input type="hidden" name="operation" value="decorative"><input type="hidden" name="post_id" value="<?php echo esc_attr((string)$rsosesuImagePostId); ?>"><input type="hidden" name="image_index" value="<?php echo esc_attr((string)$rsosesuImageIndex); ?>">
                                        <?php wp_nonce_field('rsosesu_image_seo_update_' . $rsosesuImagePostId); ?>
                                        <button class="button" type="submit">Mark as decorative</button>
                                    </form>
                                    <?php if (($rsosesuImage['storage_type'] ?? '') === 'html' && (!$rsosesuImage['width'] || !$rsosesuImage['height']) && $rsosesuImage['intrinsic_width'] && $rsosesuImage['intrinsic_height']) : ?>
                                        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                                            <input type="hidden" name="action" value="rsosesu_image_seo_update"><input type="hidden" name="operation" value="dimensions"><input type="hidden" name="post_id" value="<?php echo esc_attr((string)$rsosesuImagePostId); ?>"><input type="hidden" name="image_index" value="<?php echo esc_attr((string)$rsosesuImageIndex); ?>">
                                            <?php wp_nonce_field('rsosesu_image_seo_update_' . $rsosesuImagePostId); ?>
                                            <button class="button" type="submit">Add source dimensions</button>
                                        </form>
                                    <?php endif; ?>
                                    <?php if (($rsosesuImage['storage_type'] ?? '') === 'html' && $rsosesuImageIndex === 0 && $rsosesuImage['loading'] === 'lazy') : ?>
                                        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                                            <input type="hidden" name="action" value="rsosesu_image_seo_update"><input type="hidden" name="operation" value="eager"><input type="hidden" name="post_id" value="<?php echo esc_attr((string)$rsosesuImagePostId); ?>"><input type="hidden" name="image_index" value="<?php echo esc_attr((string)$rsosesuImageIndex); ?>">
                                            <?php wp_nonce_field('rsosesu_image_seo_update_' . $rsosesuImagePostId); ?>
                                            <button class="button" type="submit">Set eager loading</button>
                                        </form>
                                    <?php endif; ?>
                                    <?php if ($rsosesuImage['attachment_id'] && in_array($rsosesuImage['format'], array('JPG', 'JPEG', 'PNG'), true)) : ?>
                                        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                                            <input type="hidden" name="action" value="rsosesu_image_seo_webp_preview"><input type="hidden" name="post_id" value="<?php echo esc_attr((string)$rsosesuImagePostId); ?>"><input type="hidden" name="image_index" value="<?php echo esc_attr((string)$rsosesuImageIndex); ?>">
                                            <?php wp_nonce_field('rsosesu_image_seo_webp_preview_' . $rsosesuImagePostId); ?>
                                            <button class="button" type="submit" <?php disabled(!$rsosesuImageWebpSupported); ?> title="<?php echo esc_attr($rsosesuImageWebpSupported ? 'Create a temporary size and quality comparison' : 'WebP is not supported by this server'); ?>">Preview WebP optimization</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </section>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    <?php else : ?>
        <section class="rsosesu-image-seo__site-head">
            <div><span>Website overview</span><h2>Prioritize image work across published content</h2><p>The scan runs locally in small batches. Images are not uploaded to the RSO API.</p></div>
            <form id="rsosesu-image-site-scan" data-ajax-url="<?php echo esc_url(admin_url('admin-ajax.php')); ?>" data-nonce="<?php echo esc_attr(wp_create_nonce('rsosesu_image_seo_scan')); ?>">
                <button class="button button-primary" type="submit"><span class="dashicons dashicons-update" aria-hidden="true"></span><?php echo $rsosesuImageSiteReport ? 'Scan website again' : 'Scan website images'; ?></button>
            </form>
        </section>
        <div id="rsosesu-image-scan-progress" class="rsosesu-image-seo__scan-progress" hidden aria-live="polite"><div><span></span></div><p>Preparing the local scan…</p></div>

        <?php if ($rsosesuImageSiteReport) :
            $rsosesuImageSiteSummary = (array)($rsosesuImageSiteReport['summary'] ?? array());
            ?>
            <div class="rsosesu-image-seo__summary rsosesu-image-seo__site-summary">
                <article><span>Placements</span><strong><?php echo esc_html((string)($rsosesuImageSiteSummary['placements'] ?? 0)); ?></strong><small>images across published content</small></article>
                <article class="is-critical"><span>High priority</span><strong><?php echo esc_html((string)($rsosesuImageSiteSummary['critical'] ?? 0)); ?></strong><small>placements with critical findings</small></article>
                <article class="is-warning"><span>Missing alt</span><strong><?php echo esc_html((string)($rsosesuImageSiteSummary['missing_alt'] ?? 0)); ?></strong><small>informative images requiring review</small></article>
                <article class="is-info"><span>Large files</span><strong><?php echo esc_html((string)($rsosesuImageSiteSummary['large'] ?? 0)); ?></strong><small>placements above 200 KB</small></article>
            </div>

            <section class="rsosesu-image-seo__licensed">
                <div class="rsosesu-image-seo__licensed-copy">
                    <span>Licensed API planning</span>
                    <h2>Website image optimization plan</h2>
                    <p>The API groups repeated images, compares existing text and technical findings, and returns a prioritized review plan. Image files are never uploaded and no visual recognition or AI is used.</p>
                </div>
                <?php if ($rsosesuImageLicenseActive) : ?>
                    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                        <input type="hidden" name="action" value="rsosesu_image_seo_plan_generate">
                        <?php wp_nonce_field('rsosesu_image_seo_plan_generate'); ?>
                        <label><span>Plan scope</span><select name="plan_scope">
                            <option value="all">All scanned placements</option>
                            <option value="high">High-priority placements</option>
                            <option value="missing_alt">Missing alt text</option>
                            <option value="large">Large files</option>
                            <option value="modern_format">Modern format opportunities</option>
                        </select></label>
                        <label class="rsosesu-image-seo__plan-consent"><input type="checkbox" name="plan_consent" value="1" required><span>I authorize sending the selected report metadata and nearby text to the licensed RSO API. No image file is sent.</span></label>
                        <button class="button button-primary" type="submit">Create website image optimization plan</button>
                    </form>
                <?php else : ?>
                    <div class="rsosesu-image-seo__license-required"><strong>Active license required</strong><p>Connect or refresh the RSO service license before requesting API planning.</p><a class="button" href="<?php echo esc_url(add_query_arg('page', 'rsosesu_settings', admin_url('admin.php'))); ?>"><span class="dashicons dashicons-admin-network" aria-hidden="true"></span>Open license settings</a></div>
                <?php endif; ?>
            </section>

            <?php if ($rsosesuImageSitePlan) :
                $rsosesuPlanSummary = (array)$rsosesuImageSitePlan['summary'];
                ?>
                <section class="rsosesu-image-seo__plan">
                    <header><div><span>Licensed optimization plan</span><h2>Prioritized website image work</h2><p><?php echo esc_html((string)$rsosesuImageSitePlan['summary_text']); ?></p></div><div><strong><?php echo esc_html((string)($rsosesuPlanSummary['tasks'] ?? 0)); ?></strong><small>review tasks</small></div></header>
                    <div class="rsosesu-image-seo__plan-summary">
                        <div><span>Unique images</span><strong><?php echo esc_html((string)($rsosesuPlanSummary['unique_images'] ?? 0)); ?></strong></div>
                        <div><span>Repeated images</span><strong><?php echo esc_html((string)($rsosesuPlanSummary['duplicate_groups'] ?? 0)); ?></strong></div>
                        <div><span>Alt conflicts</span><strong><?php echo esc_html((string)($rsosesuPlanSummary['conflicting_alt_groups'] ?? 0)); ?></strong></div>
                        <div><span>High-priority tasks</span><strong><?php echo esc_html((string)($rsosesuPlanSummary['high_priority_tasks'] ?? 0)); ?></strong></div>
                    </div>
                    <div class="rsosesu-image-seo__plan-method"><span class="dashicons dashicons-privacy" aria-hidden="true"></span><div><strong>Rule-based service result</strong><p><?php echo esc_html((string)($rsosesuImageSitePlan['method']['basis'] ?? '')); ?> Every recommendation remains review-only until you open the affected page and choose a local action.</p></div></div>
                    <?php if (!empty($rsosesuImageSitePlan['source_truncated'])) : ?><div class="notice notice-warning inline"><p>The plan used the first 250 prioritized placements. Narrow the scope to create a more focused plan.</p></div><?php endif; ?>
                    <div class="rsosesu-image-seo__plan-tasks">
                        <?php foreach ((array)$rsosesuImageSitePlan['tasks'] as $rsosesuPlanTask) :
                            $rsosesuPlanPageId = absint($rsosesuPlanTask['page_ids'][0] ?? 0);
                            $rsosesuPlanReviewUrl = $rsosesuPlanPageId ? add_query_arg(array('page' => 'rsosesu_image_seo', 'post_id' => $rsosesuPlanPageId), admin_url('admin.php')) : '';
                            ?>
                            <article>
                                <div class="rsosesu-image-seo__plan-task-head"><span class="rsosesu-image-seo__priority is-<?php echo esc_attr((string)$rsosesuPlanTask['priority']); ?>"><?php echo esc_html(ucfirst((string)$rsosesuPlanTask['priority'])); ?> · <?php echo esc_html((string)$rsosesuPlanTask['score']); ?></span><small><?php echo esc_html((string)$rsosesuPlanTask['affected_count']); ?> affected placement<?php echo (int)$rsosesuPlanTask['affected_count'] === 1 ? '' : 's'; ?></small></div>
                                <h3><?php echo esc_html((string)$rsosesuPlanTask['title']); ?></h3>
                                <p><?php echo esc_html((string)$rsosesuPlanTask['recommendation']); ?></p>
                                <div class="rsosesu-image-seo__plan-reason"><strong>Why this is listed</strong><span><?php echo esc_html((string)$rsosesuPlanTask['reason']); ?></span></div>
                                <?php if (!empty($rsosesuPlanTask['suggested_value'])) : ?><div class="rsosesu-image-seo__plan-draft"><strong>Context-derived draft</strong><span><?php echo esc_html((string)$rsosesuPlanTask['suggested_value']); ?></span><small>Review against the actual image before saving.</small></div><?php endif; ?>
                                <footer><span><?php echo esc_html(implode(' · ', array_slice((array)$rsosesuPlanTask['page_titles'], 0, 3))); ?></span><?php if ($rsosesuPlanReviewUrl !== '') : ?><a class="button" href="<?php echo esc_url($rsosesuPlanReviewUrl); ?>"><span class="dashicons dashicons-visibility" aria-hidden="true"></span>Review affected page</a><?php endif; ?></footer>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>

            <form class="rsosesu-image-seo__report-filters" method="get" action="<?php echo esc_url(admin_url('admin.php')); ?>">
                <input type="hidden" name="page" value="rsosesu_image_seo">
                <label><span>Search</span><input type="search" name="image_search" value="<?php echo esc_attr($rsosesuImageReportSearch); ?>" placeholder="Page, filename or alt text"></label>
                <label><span>Finding</span><select name="image_filter">
                    <option value="all" <?php selected($rsosesuImageReportFilter, 'all'); ?>>All placements</option>
                    <option value="critical" <?php selected($rsosesuImageReportFilter, 'critical'); ?>>High priority</option>
                    <option value="missing_alt" <?php selected($rsosesuImageReportFilter, 'missing_alt'); ?>>Missing alt text</option>
                    <option value="large" <?php selected($rsosesuImageReportFilter, 'large'); ?>>Large files</option>
                    <option value="modern_format" <?php selected($rsosesuImageReportFilter, 'modern_format'); ?>>Modern format opportunity</option>
                    <option value="dimensions" <?php selected($rsosesuImageReportFilter, 'dimensions'); ?>>Missing dimensions</option>
                    <option value="responsive" <?php selected($rsosesuImageReportFilter, 'responsive'); ?>>Missing srcset</option>
                </select></label>
                <label><span>Sort by</span><select name="image_sort">
                    <option value="priority" <?php selected($rsosesuImageReportSort, 'priority'); ?>>Priority</option>
                    <option value="file_size" <?php selected($rsosesuImageReportSort, 'file_size'); ?>>File size</option>
                    <option value="page" <?php selected($rsosesuImageReportSort, 'page'); ?>>Page title</option>
                    <option value="filename" <?php selected($rsosesuImageReportSort, 'filename'); ?>>Filename</option>
                </select></label>
                <button class="button button-primary" type="submit">Apply filters</button>
                <a class="button" href="<?php echo esc_url(add_query_arg('page', 'rsosesu_image_seo', admin_url('admin.php'))); ?>">Reset</a>
            </form>

            <section class="rsosesu-image-seo__report">
                <header><div><span>Local report</span><h2><?php echo esc_html((string)count($rsosesuImageReportRows)); ?> image placements shown</h2></div><p>A higher score means more urgent technical work.<br>Scanned <?php echo esc_html((string)($rsosesuImageSiteReport['scanned_posts'] ?? 0)); ?> published items · <?php echo esc_html(mysql2date(get_option('date_format') . ' ' . get_option('time_format'), (string)($rsosesuImageSiteReport['generated_at'] ?? ''), true)); ?></p></header>
                <?php if ($rsosesuImageReportRows) : ?>
                    <div class="rsosesu-image-seo__report-table-wrap"><table><thead><tr><th>Image and page</th><th>Findings</th><th>File</th><th>Priority</th><th>Review</th></tr></thead><tbody>
                    <?php foreach ($rsosesuImageReportRows as $rsosesuReportRow) : ?>
                        <tr>
                            <td><div class="rsosesu-image-seo__report-image"><?php if (!empty($rsosesuReportRow['src'])) : ?><img src="<?php echo esc_url($rsosesuReportRow['src']); ?>" alt=""><?php else : ?><span class="dashicons dashicons-format-image" aria-hidden="true"></span><?php endif; ?><div><strong><?php echo esc_html((string)$rsosesuReportRow['filename']); ?></strong><a href="<?php echo esc_url(get_edit_post_link((int)$rsosesuReportRow['post_id'])); ?>"><?php echo esc_html((string)$rsosesuReportRow['post_title']); ?></a><small><?php echo esc_html(ucfirst((string)$rsosesuReportRow['post_type'])); ?> · Image <?php echo esc_html((string)((int)$rsosesuReportRow['image_index'] + 1)); ?></small></div></div></td>
                            <td><div class="rsosesu-image-seo__report-issues"><?php if (!empty($rsosesuReportRow['issue_labels'])) : foreach ($rsosesuReportRow['issue_labels'] as $rsosesuIssueLabel) : ?><span><?php echo esc_html((string)$rsosesuIssueLabel); ?></span><?php endforeach; else : ?><em>No findings</em><?php endif; ?></div></td>
                            <td><strong><?php echo esc_html((string)$rsosesuReportRow['format']); ?></strong><small><?php echo esc_html($rsosesuImageFormatBytes((int)$rsosesuReportRow['file_size'])); ?></small></td>
                            <td><span class="rsosesu-image-seo__priority is-<?php echo esc_attr((string)$rsosesuReportRow['priority']); ?>"><?php echo esc_html(ucfirst((string)$rsosesuReportRow['priority'])); ?> · <?php echo esc_html((string)$rsosesuReportRow['score']); ?></span></td>
                            <td><a class="button" href="<?php echo esc_url(add_query_arg(array('page' => 'rsosesu_image_seo', 'post_id' => (int)$rsosesuReportRow['post_id']), admin_url('admin.php'))); ?>"><span class="dashicons dashicons-search" aria-hidden="true"></span>Inspect page</a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody></table></div>
                <?php else : ?><div class="rsosesu-image-seo__report-empty"><strong>No matching image placements</strong><p>Change the filters or reset the report view.</p></div><?php endif; ?>
            </section>
        <?php else : ?>
            <section class="rsosesu-image-seo__intro">
                <span class="dashicons dashicons-images-alt2" aria-hidden="true"></span>
                <h2>Scan published content to build the overview</h2>
                <p>The local report identifies the highest-priority image placements and lets you open each page for a reviewed change.</p>
                <div><strong>Report filters</strong><span>Missing alternative text</span><span>Large image files</span><span>JPEG and PNG format opportunities</span><span>Missing dimensions</span><span>Missing responsive source sets</span></div>
            </section>
        <?php endif; ?>
    <?php endif; ?>

    <dialog id="rsosesu-image-action-guide" class="rsosesu-image-seo__dialog" aria-labelledby="rsosesu-image-action-guide-title">
        <header>
            <div><span class="dashicons dashicons-info-outline" aria-hidden="true"></span><h2 id="rsosesu-image-action-guide-title">Image action guide</h2></div>
            <button type="button" data-rsosesu-dialog-close aria-label="Close"><span class="dashicons dashicons-no-alt" aria-hidden="true"></span></button>
        </header>
        <div class="rsosesu-image-seo__dialog-content">
            <p>Each action applies only to the selected image placement. Review the result before saving or applying an optimization.</p>
            <?php // Keep this guide synchronized with every action offered in the image card above. ?>
            <div class="rsosesu-image-seo__dialog-grid">
                <section><strong>Save reviewed alt text</strong><ul><li>Saves the reviewed description for this placement</li><li>The draft uses page context and no image recognition or AI</li><li>Use it for informative images such as screenshots, diagrams and product images</li></ul></section>
                <section><strong>Mark as decorative</strong><ul><li>Uses an empty alternative text so assistive technology can skip the image</li><li>Suitable for ornaments, dividers and icons already explained by adjacent text</li><li>Do not use it for images that communicate content</li></ul></section>
                <section><strong>Add source dimensions</strong><ul><li>Adds missing width and height attributes to stored HTML image markup</li><li>Helps the browser reserve space and reduce layout shifts</li><li>Shown only when reliable source dimensions are available</li></ul></section>
                <section><strong>Set eager loading</strong><ul><li>Removes deferred loading from the first eligible content image</li><li>Intended for an important image visible near the top of the page</li><li>Can improve Largest Contentful Paint when used on the correct image</li></ul></section>
                <section class="is-wide"><strong>Preview WebP optimization</strong><ul><li>Creates a temporary WebP version and shows the real file-size comparison</li><li>No page image is changed until you choose “Apply optimized WebP” in the preview</li><li>Applying creates a new media attachment for this placement and keeps the original image available</li><li>Available for local JPEG and PNG attachments when the server supports WebP</li></ul></section>
            </div>
            <p class="rsosesu-image-seo__dialog-note">Saved changes are added to Image SEO history. Use <strong>Undo latest change</strong> to restore the previous placement when the page has not been changed in the meantime.</p>
        </div>
        <footer><button class="button button-primary" type="button" data-rsosesu-dialog-close>Close</button></footer>
    </dialog>
</div>
