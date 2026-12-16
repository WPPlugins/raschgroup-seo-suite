<?php

namespace Raschgroup\SeoSuite;

use Raschgroup\SeoSuite\Helper;
use Raschgroup\SeoSuite\Schema;
use Raschgroup\SeoSuite\Constants;

class MetaBox
{


    public function addMetaBox()
    {

        add_action('add_meta_boxes', function ($post_type) {

            $post_types = Helper::getAllPostTypes();
            unset($post_types['category']);

            if (in_array($post_type, $post_types)) {
                add_meta_box(
                    '_rsosesu_meta',
                    'Rso Panel',
                    array($this, 'getMetaBoxContent'),

                );
            }
        });
    }

    public function getMetaBoxContent($post)
    {
        include RSOSESU_PLUGIN_DIR . 'templates/post_meta_box.php';
    }



    public function onPostSave($post_id)
    {
        if (wp_is_post_revision($post_id) || wp_is_post_autosave($post_id)) {
            return;
        }

        if (
            !isset($_POST['rsosesu_meta_nonce']) ||
            !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['rsosesu_meta_nonce'])), 'rsosesu_save_meta') ||
            !current_user_can('edit_post', $post_id)
        ) {
            return;
        }

        $stored = get_post_meta($post_id, '_rsosesu_meta', true);
        $meta_value = is_array($stored) ? $stored : array();

        // These checkboxes are always present in the local form and therefore
        // can safely be reset when they are not checked. Other, more advanced
        // stored fields are deliberately preserved for backwards compatibility.
        foreach (array('disable_sitemap', 'disable_indexnow', 'disable_google_indexing') as $field) {
            // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Unslashed value is compared strictly with the only accepted scalar.
            $meta_value[$field] = isset($_POST[$field]) && (string)wp_unslash($_POST[$field]) === '1';
        }

        if (isset($_POST['keywords'])) {
            $meta_value['keywords'] = sanitize_text_field(wp_unslash($_POST['keywords']));
        }
        if (isset($_POST['title'])) {
            // Keep the editor's complete SEO title. Search engines decide how
            // much of a title to display, and silently cutting the saved value
            // can remove a qualifying phrase or split a word.
            $meta_value['title'] = sanitize_text_field(wp_unslash($_POST['title']));
        }
        if (isset($_POST['description'])) {
            $meta_value['description'] = sanitize_textarea_field(wp_unslash($_POST['description']));
        }

        if (isset($_POST['structured_data_method'])) {
            $method = sanitize_key(wp_unslash($_POST['structured_data_method']));
            $meta_value['structured_data_method'] = in_array($method, array('none', 'plugin', 'custom', 'mixed'), true)
                ? $method
                : 'plugin';
        }

        if (isset($_POST['schema_type'])) {
            $schema_type = sanitize_text_field(wp_unslash($_POST['schema_type']));
            $meta_value['schema_type'] = in_array($schema_type, Constants::SCHEMA_TYPES, true) ? $schema_type : '';
        }

        if (isset($_POST['custom_structured_data'])) {
            // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON is decoded and re-encoded; invalid input is never stored.
            $custom_json = trim((string)wp_unslash($_POST['custom_structured_data']));
            if ($custom_json === '') {
                $meta_value['custom_structured_data'] = '';
            } else {
                $decoded = json_decode($custom_json, true);
                if (is_array($decoded) && json_last_error() === JSON_ERROR_NONE) {
                    $meta_value['custom_structured_data'] = wp_json_encode(
                        $decoded,
                        JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES
                    );
                }
            }
        }

        update_post_meta($post_id, '_rsosesu_meta', $meta_value);
    }

    public static function sanitizeStoredPublishers(): void
    {
        if (get_option('rsosesu_sensitive_meta_sanitized_20260909') === '1') {
            return;
        }

        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-time migration of legacy plugin metadata.
        $rows = $wpdb->get_results($wpdb->prepare(
            'SELECT meta_id, meta_value FROM %i WHERE meta_key = %s',
            $wpdb->postmeta,
            '_rsosesu_meta'
        ));
        $migrationSucceeded = true;
        foreach ((array)$rows as $row) {
            $meta = maybe_unserialize($row->meta_value);
            if (!is_array($meta) || !isset($meta['publisher']) || !$meta['publisher'] instanceof \WP_User) {
                continue;
            }
            $meta['publisher'] = sanitize_text_field((string)$meta['publisher']->display_name);
            if (update_metadata_by_mid('post', (int)$row->meta_id, $meta) === false) {
                $migrationSucceeded = false;
            }
        }

        if ($migrationSucceeded) {
            update_option('rsosesu_sensitive_meta_sanitized_20260909', '1', false);
        }
    }
}
