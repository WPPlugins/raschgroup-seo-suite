<?php

namespace Raschgroup\SeoSuite;

/** Descriptions for archive URLs without a backing post or term editor. */
final class ArchiveSeo
{
    private const OPTION_KEY = 'rsosesu_archive_descriptions';

    public function __construct()
    {
        add_action('admin_post_rsosesu_save_archive_seo', array($this, 'save'));
    }

    public static function description(string $key): string
    {
        $values = get_option(self::OPTION_KEY, array());
        return is_array($values) ? trim((string)($values[$key] ?? '')) : '';
    }

    /** @return array<string, string> */
    private static function fields(): array
    {
        $fields = array('home' => __('Homepage showing latest posts', 'raschgroup-seo-suite'));
        foreach (get_post_types(array('public' => true), 'objects') as $postType) {
            if ($postType->has_archive) {
                $fields['post_type:' . $postType->name] = sprintf(
                    /* translators: %s is the public post type name. */
                    __('%s archive', 'raschgroup-seo-suite'),
                    $postType->labels->name
                );
            }
        }
        return $fields;
    }

    public static function renderPage(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You are not allowed to edit archive SEO settings.', 'raschgroup-seo-suite'), 403);
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only success flag set after a nonce-protected save.
        $saved = isset($_GET['rsosesu_saved']) && sanitize_key(wp_unslash($_GET['rsosesu_saved'])) === '1';
        ?>
        <div class="wrap rsosesu-archive-page">
            <h1><?php esc_html_e('RSO Archive SEO', 'raschgroup-seo-suite'); ?></h1>
            <p><?php esc_html_e('Set descriptions for archive URLs that do not have a normal page editor. Leave a field empty to omit the RSO meta description.', 'raschgroup-seo-suite'); ?></p>
            <?php if ($saved) : ?>
                <div class="notice notice-success is-dismissible"><p><?php esc_html_e('Archive descriptions saved.', 'raschgroup-seo-suite'); ?></p></div>
            <?php endif; ?>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <input type="hidden" name="action" value="rsosesu_save_archive_seo">
                <?php wp_nonce_field('rsosesu_save_archive_seo', 'rsosesu_archive_seo_nonce'); ?>
                <table class="form-table" role="presentation"><tbody>
                <?php foreach (self::fields() as $key => $label) : ?>
                    <tr>
                        <th scope="row"><label for="rsosesu-archive-<?php echo esc_attr(sanitize_html_class($key)); ?>"><?php echo esc_html($label); ?></label></th>
                        <td><textarea id="rsosesu-archive-<?php echo esc_attr(sanitize_html_class($key)); ?>" name="rsosesu_archive_descriptions[<?php echo esc_attr($key); ?>]" rows="3" class="large-text"><?php echo esc_textarea(self::description($key)); ?></textarea></td>
                    </tr>
                <?php endforeach; ?>
                </tbody></table>
                <?php submit_button(__('Save descriptions', 'raschgroup-seo-suite')); ?>
            </form>
        </div>
        <?php
    }

    public function save(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You are not allowed to edit archive SEO settings.', 'raschgroup-seo-suite'), 403);
        }
        check_admin_referer('rsosesu_save_archive_seo', 'rsosesu_archive_seo_nonce');
        $submitted = array();
        if (isset($_POST['rsosesu_archive_descriptions']) && is_array($_POST['rsosesu_archive_descriptions'])) {
            // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each array value is unslashed and sanitized immediately with map_deep().
            $submitted = map_deep(wp_unslash($_POST['rsosesu_archive_descriptions']), 'sanitize_textarea_field');
        }
        $values = array();
        foreach (array_keys(self::fields()) as $key) {
            if (isset($submitted[$key]) && is_string($submitted[$key])) {
                $description = trim($submitted[$key]);
                if ($description !== '') {
                    $values[$key] = $description;
                }
            }
        }
        update_option(self::OPTION_KEY, $values);
        delete_transient('rsosesu_remote_analysis_v9_home');
        foreach (array_keys(self::fields()) as $key) {
            if (str_starts_with($key, 'post_type:')) {
                RemoteAnalysisAdapter::clearArchiveCache(substr($key, strlen('post_type:')));
            }
        }
        wp_safe_redirect(admin_url('admin.php?page=rsosesu_archive_seo&rsosesu_saved=1'));
        exit;
    }
}
