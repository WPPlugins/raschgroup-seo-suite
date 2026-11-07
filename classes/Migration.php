<?php

namespace Raschgroup\SeoSuite;

final class Migration
{
    private const VERSION = 2;
    private const VERSION_OPTION = 'rsosesu_migration_version';

    public static function run(): void
    {
        if ((int) get_option(self::VERSION_OPTION, 0) >= self::VERSION) {
            return;
        }

        self::migrateOptions();
        self::migrateMetadata('post');
        self::migrateMetadata('term');
        self::migrateLicenseTable();
        self::replaceLegacyCronEvents();
        if (!SearchConsole::ensureSchema()) {
            return;
        }

        update_option(self::VERSION_OPTION, self::VERSION, false);
    }

    private static function migrateOptions(): void
    {
        // Only migrate option names that were created by this plugin before the prefix change.
        $optionMap = array(
            'rso_options' => 'rsosesu_options',
            'rso_archive_descriptions' => 'rsosesu_archive_descriptions',
            'rso_cleanup_on_uninstall' => 'rsosesu_cleanup_on_uninstall',
            'rso_rewrite_version' => 'rsosesu_rewrite_version',
            'rso_sensitive_meta_sanitized_20260909' => 'rsosesu_sensitive_meta_sanitized_20260909',
            'rso_transient_cache_keys' => 'rsosesu_transient_cache_keys',
        );
        $missing = new \stdClass();

        foreach ($optionMap as $legacyName => $newName) {
            $legacyValue = get_option($legacyName, $missing);
            if ($legacyValue === $missing) {
                continue;
            }
            if (get_option($newName, $missing) === $missing) {
                update_option($newName, self::replacePrefixes($legacyValue), false);
            }
            if (get_option($newName, $missing) !== $missing) {
                delete_option($legacyName);
            }
        }
    }

    private static function migrateMetadata(string $type): void
    {
        global $wpdb;

        if ($type === 'post') {
            $table = $wpdb->postmeta;
            $objectColumn = 'post_id';
            $metaMap = array('_rso_meta' => '_rsosesu_meta');
            foreach (get_post_types(array(), 'names') as $postType) {
                $metaMap['_rso_sitemap_' . $postType . '_page'] = '_rsosesu_sitemap_' . $postType . '_page';
            }
            $metaMap['_rso_sitemap_category_page'] = '_rsosesu_sitemap_category_page';
        } else {
            $table = $wpdb->termmeta;
            $objectColumn = 'term_id';
            $metaMap = array(
                '_rso_term_description' => '_rsosesu_term_description',
                '_rso_category_description' => '_rsosesu_category_description',
            );
        }

        foreach ($metaMap as $legacyKey => $newKey) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-time migration of an exact plugin-owned meta key.
            $rows = $wpdb->get_results($wpdb->prepare(
                'SELECT meta_id, %i AS object_id, meta_value FROM %i WHERE meta_key = %s',
                $objectColumn,
                $table,
                $legacyKey
            ));
            foreach ($rows as $row) {
                if (!metadata_exists($type, (int) $row->object_id, $newKey)) {
                    update_metadata($type, (int) $row->object_id, $newKey, self::replacePrefixes(maybe_unserialize($row->meta_value)));
                }
                if (metadata_exists($type, (int) $row->object_id, $newKey)) {
                    delete_metadata_by_mid($type, (int) $row->meta_id);
                }
            }
        }
    }

    private static function migrateLicenseTable(): void
    {
        global $wpdb;

        $legacyTable = $wpdb->prefix . 'app_' . 'license_state';
        $newTable = $wpdb->prefix . 'rsosesu_license_state';
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Checks plugin-owned migration tables.
        $legacyExists = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $legacyTable)) === $legacyTable;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Checks plugin-owned migration tables.
        $newExists = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $newTable)) === $newTable;
        if ($legacyExists && !$newExists) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- Renames the plugin-owned legacy table once.
            $wpdb->query($wpdb->prepare('RENAME TABLE %i TO %i', $legacyTable, $newTable));
        }
    }

    private static function replaceLegacyCronEvents(): void
    {
        foreach (Constants::CRONJOBS as $cronjob) {
            $legacyHook = 'rso' . '_' . $cronjob . '_hook';
            wp_clear_scheduled_hook($legacyHook);
        }
        (new Cronjob())->registerCronJobs();
    }

    private static function replacePrefixes($value)
    {
        if (is_array($value)) {
            $result = array();
            foreach ($value as $key => $item) {
                $newKey = is_string($key) ? self::replaceStringPrefix($key) : $key;
                $result[$newKey] = self::replacePrefixes($item);
            }
            return $result;
        }
        return is_string($value) ? self::replaceStringPrefix($value) : $value;
    }

    private static function replaceStringPrefix(string $value): string
    {
        if (str_starts_with($value, '_rso' . '_')) {
            return '_rsosesu_' . substr($value, 5);
        }
        if (str_starts_with($value, 'rso' . '_')) {
            return 'rsosesu_' . substr($value, 4);
        }
        return $value;
    }
}
