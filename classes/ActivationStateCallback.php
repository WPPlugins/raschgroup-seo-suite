<?php


namespace Raschgroup\SeoSuite;



class ActivationStateCallback
{

    public function __construct()
    {
        register_activation_hook(RSOSESU_BASE, array(self::class, 'activatePlugin'));
        register_deactivation_hook(RSOSESU_BASE, array(self::class, 'deactivatePlugin'));
        register_uninstall_hook(RSOSESU_BASE, array(self::class, 'uninstallPlugin'));
        add_action('admin_enqueue_scripts', array(self::class, 'enqueueLifecycleScript'));
        add_action('wp_ajax_rsosesu_set_cleanup_preference', array(self::class, 'saveCleanupPreference'));
    }

    public static function activatePlugin()
    {
        do_action('rsosesu-register_cronjobs');
        Redirects::registerRewriteRules();
        flush_rewrite_rules();
        update_option('rsosesu_rewrite_version', Redirects::REWRITE_VERSION, false);

        self::ensureLicenseState();
        SearchConsole::ensureSchema();
        update_option('rsosesu_cleanup_on_uninstall', 'keep', false);
    }

    /**
     * Ensures that installations deployed by copying files also have their
     * local license state. WordPress activation hooks are not run by rsync.
     */
    public static function ensureLicenseState(): bool
    {
        global $wpdb;

        $table_name = $wpdb->prefix . 'rsosesu_license_state';
        $charset_collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE $table_name (
       id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    instance_secret VARCHAR(128) NOT NULL,
    instance_id CHAR(64) NOT NULL,
    order_id VARCHAR(64) DEFAULT NULL,
    token_hash_local CHAR(64) DEFAULT NULL,
    email VARCHAR(255) DEFAULT NULL,
    activation_id BIGINT UNSIGNED DEFAULT NULL,
    license_status VARCHAR(32) DEFAULT NULL,
    license_expires_at DATETIME DEFAULT NULL,
    cap LONGTEXT DEFAULT NULL,
    cap_expires_at DATETIME DEFAULT NULL,
    last_verify_at DATETIME DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_instance_id (instance_id),
    KEY idx_order_id (order_id),
    KEY idx_activation_id (activation_id)
    ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Verifies creation of the plugin-owned license table.
        if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table_name)) !== $table_name) {
            return false;
        }

        self::generatePlugininstanceId();

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Reads mutable authentication state from the plugin-owned table.
        return $wpdb->get_var($wpdb->prepare('SELECT instance_id FROM %i LIMIT 1', $table_name)) !== null;
    }


    public static function deactivatePlugin()
    {
        do_action('rsosesu-unschedule_cronjobs');
        wp_clear_scheduled_hook('rsosesu_search_console_sync_hook');

        if (get_option('rsosesu_cleanup_on_uninstall', 'keep') === 'delete') {
            if (self::releaseRemoteActivation()) {
                self::deletePluginData();
            } else {
                // Keep the signing state so a failed release can be retried.
                update_option('rsosesu_cleanup_on_uninstall', 'keep', false);
            }
        }

        flush_rewrite_rules();
    }


    public static function uninstallPlugin()
    {
        $cleanupPreference = get_option('rsosesu_cleanup_on_uninstall', 'keep');
        $released = self::releaseRemoteActivation();

        if ($released && $cleanupPreference === 'delete') {
            self::deletePluginData();
        }

        delete_option('rsosesu_cleanup_on_uninstall');
        delete_option('rsosesu_rewrite_version');
        delete_option('rsosesu_sensitive_meta_sanitized_20260909');
        flush_rewrite_rules();
    }

    public static function enqueueLifecycleScript($hookSuffix)
    {
        if ($hookSuffix !== 'plugins.php' || !current_user_can('activate_plugins')) {
            return;
        }

        wp_enqueue_script(
            'rsosesu-plugin-lifecycle',
            RSOSESU_PLUGIN_URL . 'assets/js/plugin-lifecycle.js',
            array(),
            RSOSESU_PLUGIN_VERSION,
            true
        );
        wp_localize_script('rsosesu-plugin-lifecycle', 'rsosesuPluginLifecycle', array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('rsosesu-plugin-lifecycle'),
            'pluginFile' => RSOSESU_BASE,
        ));
    }

    public static function saveCleanupPreference()
    {
        check_ajax_referer('rsosesu-plugin-lifecycle', 'nonce');

        if (!current_user_can('activate_plugins')) {
            wp_send_json_error(array('message' => 'Permission denied.'), 403);
        }

        $preference = isset($_POST['preference'])
            ? sanitize_key(wp_unslash($_POST['preference']))
            : '';
        if (!in_array($preference, array('keep', 'delete'), true)) {
            wp_send_json_error(array('message' => 'Invalid cleanup preference.'), 400);
        }

        update_option('rsosesu_cleanup_on_uninstall', $preference, false);
        wp_send_json_success();
    }

    private static function releaseRemoteActivation(): bool
    {
        try {
            $result = License::getInstance()->releaseActivation();
        } catch (\Throwable $exception) {
            do_action('rsosesu_integration_error', 'license_release', 'unexpected_error');
            return false;
        }

        if (is_wp_error($result)) {
            do_action('rsosesu_integration_error', 'license_release', $result->get_error_code());
            return false;
        }

        return $result === true;
    }

    private static function deletePluginData()
    {
        global $wpdb;

        RemoteAnalysisAdapter::clearCachedResults();
        delete_option('rsosesu_options');
        delete_option('rsosesu_ai_suggestions');
        delete_option('rsosesu_ai_usage');
        delete_option('rsosesu_rewrite_version');

        $sitemapMetaPattern = $wpdb->esc_like('_rsosesu_sitemap_') . '%' . $wpdb->esc_like('_page');
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Uninstall cleanup must delete all plugin post metadata in one bounded query.
        $wpdb->query($wpdb->prepare(
            'DELETE FROM %i WHERE meta_key IN (%s, %s) OR meta_key LIKE %s',
            $wpdb->postmeta,
            '_rsosesu_meta',
            '_rsosesu_optimization_history',
            $sitemapMetaPattern
        ));

        $licenseTable = $wpdb->prefix . 'rsosesu_license_state';
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- Explicit uninstall cleanup of the plugin-owned table.
        $wpdb->query($wpdb->prepare('DROP TABLE IF EXISTS %i', $licenseTable));

        SearchConsole::deleteData();

        (new TransientCache())->clear();

        do_action('rsosesu-delete_plugin_data');
    }


    private static  function generatePlugininstanceId()
    {

        global $wpdb;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Reads mutable authentication state from the plugin-owned table.
        $row = $wpdb->get_row($wpdb->prepare('SELECT * FROM %i LIMIT 1', $wpdb->prefix . 'rsosesu_license_state'));

        if ($row && !empty($row->instance_secret) && !empty($row->instance_id)) {
            return;
        }

        $instanceSecret = self::generateInstanceSecret();
        $instanceId = self::generateInstanceId($instanceSecret);


        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Initializes the plugin-owned license table.
        $wpdb->insert(
            $wpdb->prefix . 'rsosesu_license_state',
            [
                'instance_secret' => $instanceSecret,
                'instance_id'     => $instanceId,
            ],
            [
                '%s',
                '%s'
            ]
        );
    }

    private static function generateInstanceSecret(): string
    {
        return bin2hex(random_bytes(32));
    }

    private static function generateInstanceId(string $instanceSecret): string
    {
        return hash('sha256', $instanceSecret);
    }
}
