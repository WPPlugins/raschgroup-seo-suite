<?php

namespace Raschgroup\SeoSuite;

use Google\Auth\Credentials\ServiceAccountCredentials;
use WP_Error;

final class SearchConsole
{
    private const OPTION = 'rsosesu_search_console';
    private const STATE_OPTION = 'rsosesu_search_console_state';
    private const SYNC_HOOK = 'rsosesu_search_console_sync_hook';
    private const TOKEN_SCOPE = 'https://www.googleapis.com/auth/webmasters.readonly';
    private const API_BASE = 'https://www.googleapis.com/webmasters/v3/';
    private const MAX_API_PAGES = 4;
    private const ROW_LIMIT = 25000;
    private const RETENTION_DAYS = 180;
    private const MANUAL_SYNC_DAYS = 180;

    private static ?self $instance = null;

    private function __construct()
    {
        add_action(self::SYNC_HOOK, array($this, 'runScheduledSync'));
        add_action('admin_post_rsosesu_search_console_save', array($this, 'handleSave'));
        add_action('admin_post_rsosesu_search_console_test', array($this, 'handleTest'));
        add_action('admin_post_rsosesu_search_console_sync', array($this, 'handleManualSync'));
        add_action('admin_post_rsosesu_search_console_disconnect', array($this, 'handleDisconnect'));
        add_action('admin_post_rsosesu_search_console_clear', array($this, 'handleClearData'));

        if ($this->isEnabled()) {
            $this->scheduleSync();
        }
    }

    public static function getInstance(): self
    {
        return self::$instance ??= new self();
    }

    public static function tableName(): string
    {
        global $wpdb;
        return $wpdb->prefix . 'rsosesu_search_console_daily';
    }

    private static function totalsTableName(): string
    {
        global $wpdb;
        return $wpdb->prefix . 'rsosesu_search_console_totals';
    }

    public static function ensureSchema(): bool
    {
        global $wpdb;

        $table = self::tableName();
        $totalsTable = self::totalsTableName();
        $charsetCollate = $wpdb->get_charset_collate();
        $sql = "CREATE TABLE $table (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            data_date DATE NOT NULL,
            property_hash CHAR(64) NOT NULL,
            search_type VARCHAR(16) NOT NULL DEFAULT 'web',
            query_hash CHAR(64) NOT NULL,
            cluster_hash CHAR(64) NOT NULL,
            query_text TEXT NOT NULL,
            query_normalized TEXT NOT NULL,
            page_hash CHAR(64) NOT NULL,
            page_url TEXT NOT NULL,
            clicks DECIMAL(14,4) NOT NULL DEFAULT 0,
            impressions DECIMAL(14,4) NOT NULL DEFAULT 0,
            position DECIMAL(14,4) NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY uq_search_row (data_date, property_hash, search_type, query_hash, page_hash),
            KEY idx_property_date (property_hash, data_date),
            KEY idx_cluster (property_hash, cluster_hash),
            KEY idx_page (property_hash, page_hash)
        ) $charsetCollate;";

        $totalsSql = "CREATE TABLE $totalsTable (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            data_date DATE NOT NULL,
            property_hash CHAR(64) NOT NULL,
            search_type VARCHAR(16) NOT NULL DEFAULT 'web',
            clicks DECIMAL(14,4) NOT NULL DEFAULT 0,
            impressions DECIMAL(14,4) NOT NULL DEFAULT 0,
            position DECIMAL(14,4) NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY uq_search_total (data_date, property_hash, search_type),
            KEY idx_total_property_date (property_hash, data_date)
        ) $charsetCollate;";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
        dbDelta($totalsSql);

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Verifies the plugin-owned analytics table.
        $detailsExist = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table)) === $table;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Verifies the plugin-owned totals table.
        $totalsExist = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $totalsTable)) === $totalsTable;
        return $detailsExist && $totalsExist;
    }

    public static function schemaExists(): bool
    {
        global $wpdb;
        $table = self::tableName();
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Checks the plugin-owned analytics table before reporting.
        return $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table)) === $table;
    }

    private static function totalsSchemaExists(): bool
    {
        global $wpdb;
        $table = self::totalsTableName();
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Checks the plugin-owned totals table before reporting.
        return $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table)) === $table;
    }

    public static function deleteData(): void
    {
        global $wpdb;

        $table = self::tableName();
        $totalsTable = self::totalsTableName();
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- Explicit cleanup of a plugin-owned table.
        $wpdb->query($wpdb->prepare('DROP TABLE IF EXISTS %i', $table));
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- Explicit cleanup of a plugin-owned table.
        $wpdb->query($wpdb->prepare('DROP TABLE IF EXISTS %i', $totalsTable));
        delete_option(self::OPTION);
        delete_option(self::STATE_OPTION);
        wp_clear_scheduled_hook(self::SYNC_HOOK);
    }

    public function getSettings(): array
    {
        $settings = get_option(self::OPTION, array());
        $settings = is_array($settings) ? $settings : array();

        return wp_parse_args($settings, array(
            'enabled' => false,
            'property' => '',
            'search_type' => 'web',
            'consent_at' => '',
        ));
    }

    public function getState(): array
    {
        $state = get_option(self::STATE_OPTION, array());
        return is_array($state) ? $state : array();
    }

    public function isEnabled(): bool
    {
        $settings = $this->getSettings();
        return !empty($settings['enabled']) && $this->isValidProperty((string)$settings['property']);
    }

    public function hasCredentials(): bool
    {
        return $this->credentialsConfig() !== null;
    }

    public function scheduleSync(): void
    {
        if (!wp_next_scheduled(self::SYNC_HOOK)) {
            wp_schedule_event(time() + 300, 'daily', self::SYNC_HOOK);
        }
    }

    public function runScheduledSync(): void
    {
        if (!$this->isEnabled()) {
            return;
        }

        $this->sync(14);
    }

    public function listProperties()
    {
        $response = $this->googleRequest('GET', self::API_BASE . 'sites');
        if (is_wp_error($response)) {
            return $response;
        }

        $properties = array();
        foreach (($response['siteEntry'] ?? array()) as $entry) {
            if (!is_array($entry) || empty($entry['siteUrl'])) {
                continue;
            }
            $siteUrl = $this->sanitizeProperty((string)$entry['siteUrl']);
            if (!$this->isValidProperty($siteUrl)) {
                continue;
            }
            $properties[] = array(
                'site_url' => $siteUrl,
                'permission' => sanitize_key((string)($entry['permissionLevel'] ?? 'unknown')),
            );
        }

        usort($properties, static fn(array $left, array $right): int => strcmp($left['site_url'], $right['site_url']));
        return $properties;
    }

    public function sync(int $days = self::MANUAL_SYNC_DAYS)
    {
        if (!self::ensureSchema()) {
            return new WP_Error('search_console_schema_missing', 'The Search Console data table could not be created.');
        }

        $settings = $this->getSettings();
        $property = $this->sanitizeProperty((string)$settings['property']);
        $searchType = $this->sanitizeSearchType((string)$settings['search_type']);
        if (empty($settings['consent_at'])) {
            return new WP_Error('search_console_consent_missing', 'Authorize the direct Google Search Console data transfer and save the connection first.');
        }
        if (!$this->hasCredentials()) {
            return new WP_Error('search_console_credentials_missing', 'Add the Google service-account JSON under Settings → Indexing first.');
        }
        if (!$this->isValidProperty($property)) {
            return new WP_Error('search_console_property_missing', 'Select a valid Search Console property first.');
        }

        $days = max(1, min(self::RETENTION_DAYS, $days));
        $today = new \DateTimeImmutable('today', new \DateTimeZone('America/Los_Angeles'));
        $end = $today->modify('-3 days');
        $start = $end->modify('-' . ($days - 1) . ' days');
        $endpoint = self::API_BASE . 'sites/' . rawurlencode($property) . '/searchAnalytics/query';
        $stored = 0;

        for ($page = 0; $page < self::MAX_API_PAGES; $page++) {
            $payload = array(
                'startDate' => $start->format('Y-m-d'),
                'endDate' => $end->format('Y-m-d'),
                'dimensions' => array('date', 'query', 'page'),
                'type' => $searchType,
                'aggregationType' => 'auto',
                'rowLimit' => self::ROW_LIMIT,
                'startRow' => $page * self::ROW_LIMIT,
                'dataState' => 'final',
            );
            $response = $this->googleRequest('POST', $endpoint, $payload);
            if (is_wp_error($response)) {
                $this->saveSyncState($response, 0, $start, $end);
                return $response;
            }

            $batch = isset($response['rows']) && is_array($response['rows']) ? $response['rows'] : array();
            $normalizedRows = array();
            foreach ($batch as $row) {
                $normalized = $this->normalizeApiRow($row, $property, $searchType);
                if ($normalized !== null) {
                    $normalizedRows[] = $normalized;
                }
            }
            $batchStored = $this->storeRows($normalizedRows);
            if (is_wp_error($batchStored)) {
                $this->saveSyncState($batchStored, $stored, $start, $end);
                return $batchStored;
            }
            $stored += $batchStored;
            if (count($batch) < self::ROW_LIMIT) {
                break;
            }
        }

        $totalsResponse = $this->googleRequest('POST', $endpoint, array(
            'startDate' => $start->format('Y-m-d'),
            'endDate' => $end->format('Y-m-d'),
            'dimensions' => array('date'),
            'type' => $searchType,
            'aggregationType' => 'byProperty',
            'rowLimit' => self::ROW_LIMIT,
            'dataState' => 'final',
        ));
        if (is_wp_error($totalsResponse)) {
            $this->saveSyncState($totalsResponse, $stored, $start, $end);
            return $totalsResponse;
        }

        $totalRows = $this->normalizeTotalRows(
            isset($totalsResponse['rows']) && is_array($totalsResponse['rows']) ? $totalsResponse['rows'] : array(),
            $property,
            $searchType
        );
        $totalsStored = $this->storeTotalRows($totalRows);
        if (is_wp_error($totalsStored)) {
            $this->saveSyncState($totalsStored, $stored, $start, $end);
            return $totalsStored;
        }

        $this->purgeOldRows();
        $this->saveSyncState(null, $stored, $start, $end);
        $state = $this->getState();
        $state['last_total_rows'] = $totalsStored;
        update_option(self::STATE_OPTION, $state, false);
        return array(
            'rows' => $stored,
            'total_rows' => $totalsStored,
            'start_date' => $start->format('Y-m-d'),
            'end_date' => $end->format('Y-m-d'),
        );
    }

    public function getDashboard(int $days = 28, int $page = 1, int $perPage = 50, array $filters = array()): array
    {
        global $wpdb;

        $settings = $this->getSettings();
        $property = (string)$settings['property'];
        $searchType = $this->sanitizeSearchType((string)$settings['search_type']);
        $days = in_array($days, array(28, 90), true) ? $days : 28;
        $page = max(1, $page);
        $perPage = max(10, min(100, $perPage));
        $offset = ($page - 1) * $perPage;
        $propertyHash = hash('sha256', $property);
        $search = sanitize_text_field((string)($filters['search'] ?? ''));
        $clickFilter = sanitize_key((string)($filters['clicks'] ?? 'all'));
        $clickFilter = in_array($clickFilter, array('all', 'zero', 'clicked'), true) ? $clickFilter : 'all';
        $positionFilter = sanitize_key((string)($filters['position'] ?? 'all'));
        $positionFilter = in_array($positionFilter, array('all', 'top10', '11-20', '21-50', 'over50'), true) ? $positionFilter : 'all';
        $minImpressions = max(0, min(1000000, absint($filters['min_impressions'] ?? 0)));
        $sort = sanitize_key((string)($filters['sort'] ?? 'impressions'));
        $sort = in_array($sort, array('impressions', 'clicks', 'position', 'query'), true) ? $sort : 'impressions';
        $positionRanges = array(
            'all' => array(0.0, 0.0),
            'top10' => array(1.0, 10.0),
            '11-20' => array(10.0001, 20.0),
            '21-50' => array(20.0001, 50.0),
            'over50' => array(50.0001, 0.0),
        );
        [$minPosition, $maxPosition] = $positionRanges[$positionFilter];
        $orderByMap = array(
            'impressions' => 'impressions DESC, position ASC',
            'clicks' => 'clicks DESC, impressions DESC',
            'position' => 'position ASC, impressions DESC',
            'query' => 'query_text ASC',
        );
        $orderBy = $orderByMap[$sort];
        $searchLike = '%' . $wpdb->esc_like($search) . '%';
        $end = new \DateTimeImmutable('today', new \DateTimeZone('America/Los_Angeles'));
        $end = $end->modify('-3 days');
        $start = $end->modify('-' . ($days - 1) . ' days');
        $previousEnd = $start->modify('-1 day');
        $previousStart = $previousEnd->modify('-' . ($days - 1) . ' days');
        $table = self::tableName();

        if (!$this->isValidProperty($property) || !self::schemaExists()) {
            return $this->emptyDashboard($days, $page, $perPage);
        }

        $whereArgs = array(
            $propertyHash,
            $searchType,
            $start->format('Y-m-d'),
            $end->format('Y-m-d'),
            $search,
            $searchLike,
            $searchLike,
            $searchLike,
        );
        $havingArgs = array(
            $minImpressions,
            $clickFilter,
            $clickFilter,
            $clickFilter,
            $minPosition,
            $minPosition,
            $maxPosition,
            $maxPosition,
        );
        $weightedPositionSql = 'CASE WHEN SUM(impressions) > 0 THEN SUM(position * impressions) / SUM(impressions) ELSE 0 END';
        $filterSql = 'property_hash = %s AND search_type = %s AND data_date BETWEEN %s AND %s AND (%s = \'\' OR query_text LIKE %s OR query_normalized LIKE %s OR page_url LIKE %s)';
        $havingSql = "SUM(impressions) >= %d
            AND (%s = 'all' OR (%s = 'zero' AND SUM(clicks) = 0) OR (%s = 'clicked' AND SUM(clicks) > 0))
            AND (%f = 0 OR $weightedPositionSql >= %f)
            AND (%f = 0 OR $weightedPositionSql <= %f)";
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Reads the plugin-owned Search Console reporting table.
        $total = (int)$wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM (
                SELECT cluster_hash, page_hash
                FROM %i
                WHERE $filterSql
                GROUP BY cluster_hash, page_hash
                HAVING $havingSql
            ) grouped_rows",
            $table,
            ...array_merge($whereArgs, $havingArgs)
        ));

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Reads a bounded page from the plugin-owned reporting table.
        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT cluster_hash, page_hash, MAX(query_text) AS query_text, MAX(query_normalized) AS query_normalized, MAX(page_url) AS page_url, SUM(clicks) AS clicks, SUM(impressions) AS impressions, $weightedPositionSql AS position, COUNT(DISTINCT data_date) AS active_days
            FROM %i
            WHERE $filterSql
            GROUP BY cluster_hash, page_hash
            HAVING $havingSql
            ORDER BY $orderBy
            LIMIT %d OFFSET %d",
            $table,
            ...array_merge($whereArgs, $havingArgs, array($perPage, $offset))
        ), ARRAY_A);

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Computes comparison metrics from the plugin-owned reporting table.
        $previousRows = $wpdb->get_results($wpdb->prepare(
            'SELECT cluster_hash, page_hash, SUM(clicks) AS clicks, SUM(impressions) AS impressions, CASE WHEN SUM(impressions) > 0 THEN SUM(position * impressions) / SUM(impressions) ELSE 0 END AS position FROM %i WHERE property_hash = %s AND search_type = %s AND data_date BETWEEN %s AND %s GROUP BY cluster_hash, page_hash',
            $table,
            $propertyHash,
            $searchType,
            $previousStart->format('Y-m-d'),
            $previousEnd->format('Y-m-d')
        ), ARRAY_A);
        $previousMap = array();
        foreach ($previousRows as $previousRow) {
            $previousMap[$previousRow['cluster_hash'] . ':' . $previousRow['page_hash']] = $previousRow;
        }

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Detects query clusters shown by more than one page.
        $pageCounts = $wpdb->get_results($wpdb->prepare(
            'SELECT cluster_hash, COUNT(DISTINCT page_hash) AS page_count FROM %i WHERE property_hash = %s AND search_type = %s AND data_date BETWEEN %s AND %s GROUP BY cluster_hash',
            $table,
            $propertyHash,
            $searchType,
            $start->format('Y-m-d'),
            $end->format('Y-m-d')
        ), OBJECT_K);
        $baselines = $this->getCtrBaselines($propertyHash, $searchType, $start, $end);

        $opportunities = array();
        foreach ($rows as $row) {
            $key = $row['cluster_hash'] . ':' . $row['page_hash'];
            $previous = $previousMap[$key] ?? array('clicks' => 0, 'impressions' => 0, 'position' => 0);
            $pages = isset($pageCounts[$row['cluster_hash']]) ? (int)$pageCounts[$row['cluster_hash']]->page_count : 1;
            $opportunities[] = $this->evaluateRow($row, $previous, $pages, $baselines);
        }

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Computes dashboard totals from the plugin-owned reporting table.
        $summary = $wpdb->get_row($wpdb->prepare(
            'SELECT SUM(clicks) AS clicks, SUM(impressions) AS impressions, COUNT(DISTINCT cluster_hash) AS query_clusters, COUNT(DISTINCT page_hash) AS pages FROM %i WHERE property_hash = %s AND search_type = %s AND data_date BETWEEN %s AND %s',
            $table,
            $propertyHash,
            $searchType,
            $start->format('Y-m-d'),
            $end->format('Y-m-d')
        ), ARRAY_A);
        $summary = is_array($summary) ? $summary : array();
        $visibleClicks = (float)($summary['clicks'] ?? 0);
        $visibleImpressions = (float)($summary['impressions'] ?? 0);
        $summary['visible_query_clicks'] = $visibleClicks;
        $summary['visible_query_impressions'] = $visibleImpressions;

        if (self::totalsSchemaExists()) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Reads property-level totals, including metrics Google cannot attribute to visible query rows.
            $propertyTotals = $wpdb->get_row($wpdb->prepare(
                'SELECT COUNT(*) AS active_days, SUM(clicks) AS clicks, SUM(impressions) AS impressions FROM %i WHERE property_hash = %s AND search_type = %s AND data_date BETWEEN %s AND %s',
                self::totalsTableName(),
                $propertyHash,
                $searchType,
                $start->format('Y-m-d'),
                $end->format('Y-m-d')
            ), ARRAY_A);
            if (is_array($propertyTotals) && (int)($propertyTotals['active_days'] ?? 0) > 0) {
                $summary['clicks'] = (float)($propertyTotals['clicks'] ?? 0);
                $summary['impressions'] = (float)($propertyTotals['impressions'] ?? 0);
                $summary['property_total_days'] = (int)$propertyTotals['active_days'];
            }
        }
        $summary['unattributed_clicks'] = max(0, (float)($summary['clicks'] ?? 0) - $visibleClicks);
        $summary['zero_click_opportunities'] = count(array_filter($opportunities, static fn(array $item): bool => $item['clicks'] <= 0 && $item['impressions'] >= 5));

        return array(
            'days' => $days,
            'page' => $page,
            'per_page' => $perPage,
            'filters' => array(
                'search' => $search,
                'clicks' => $clickFilter,
                'position' => $positionFilter,
                'min_impressions' => $minImpressions,
                'sort' => $sort,
            ),
            'total' => $total,
            'pages' => max(1, (int)ceil($total / $perPage)),
            'start_date' => $start->format('Y-m-d'),
            'end_date' => $end->format('Y-m-d'),
            'summary' => $summary,
            'opportunities' => $opportunities,
        );
    }

    /**
     * Returns the strongest visible query portfolio for one target URL.
     *
     * The dashboard remains query-oriented for diagnostics, while licensed
     * optimization plans use this page-oriented profile to avoid conflicting
     * metadata suggestions for query variants that share the same page.
     */
    public function getPageOpportunityProfile(string $pageUrl, int $days = 28): array
    {
        global $wpdb;

        $settings = $this->getSettings();
        $property = (string)$settings['property'];
        $searchType = $this->sanitizeSearchType((string)$settings['search_type']);
        $pageUrl = esc_url_raw($pageUrl);
        $days = in_array($days, array(28, 90), true) ? $days : 28;
        if (!$this->isValidProperty($property) || $pageUrl === '' || !self::schemaExists()) {
            return array();
        }

        $end = new \DateTimeImmutable('today', new \DateTimeZone('America/Los_Angeles'));
        $end = $end->modify('-3 days');
        $start = $end->modify('-' . ($days - 1) . ' days');
        $propertyHash = hash('sha256', $property);
        $pageHash = hash('sha256', $pageUrl);
        $weightedPositionSql = 'CASE WHEN SUM(impressions) > 0 THEN SUM(position * impressions) / SUM(impressions) ELSE 0 END';

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Builds a bounded page-level portfolio from the plugin-owned Search Console table.
        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT cluster_hash, MAX(query_text) AS query_text, MAX(query_normalized) AS query_normalized, SUM(clicks) AS clicks, SUM(impressions) AS impressions, $weightedPositionSql AS position, COUNT(DISTINCT data_date) AS active_days
            FROM %i
            WHERE property_hash = %s AND search_type = %s AND page_hash = %s AND data_date BETWEEN %s AND %s
            GROUP BY cluster_hash
            ORDER BY impressions DESC, position ASC
            LIMIT 50",
            self::tableName(),
            $propertyHash,
            $searchType,
            $pageHash,
            $start->format('Y-m-d'),
            $end->format('Y-m-d')
        ), ARRAY_A);
        if (!is_array($rows) || $rows === array()) {
            return array();
        }

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Detects whether a query cluster is shared by several target URLs.
        $pageCounts = $wpdb->get_results($wpdb->prepare(
            'SELECT cluster_hash, COUNT(DISTINCT page_hash) AS page_count FROM %i WHERE property_hash = %s AND search_type = %s AND data_date BETWEEN %s AND %s GROUP BY cluster_hash',
            self::tableName(),
            $propertyHash,
            $searchType,
            $start->format('Y-m-d'),
            $end->format('Y-m-d')
        ), OBJECT_K);

        $queries = array();
        $totalClicks = 0.0;
        $totalImpressions = 0.0;
        $weightedPosition = 0.0;
        $activeDays = 0;
        $maxPageCount = 1;
        foreach ($rows as $row) {
            $clicks = max(0, (float)($row['clicks'] ?? 0));
            $impressions = max(0, (float)($row['impressions'] ?? 0));
            $position = max(0, (float)($row['position'] ?? 0));
            $pageCount = isset($pageCounts[$row['cluster_hash']]) ? max(1, (int)$pageCounts[$row['cluster_hash']]->page_count) : 1;
            $queries[] = array(
                'query' => sanitize_text_field((string)($row['query_text'] ?? '')),
                'query_normalized' => sanitize_text_field((string)($row['query_normalized'] ?? '')),
                'clicks' => $clicks,
                'impressions' => $impressions,
                'ctr' => $impressions > 0 ? $clicks / $impressions : 0.0,
                'position' => $position,
                'active_days' => max(0, (int)($row['active_days'] ?? 0)),
                'page_count' => $pageCount,
            );
            $totalClicks += $clicks;
            $totalImpressions += $impressions;
            $weightedPosition += $position * $impressions;
            $activeDays = max($activeDays, (int)($row['active_days'] ?? 0));
            $maxPageCount = max($maxPageCount, $pageCount);
        }

        usort($queries, static function (array $left, array $right): int {
            $potential = static function (array $item): float {
                $position = (float)$item['position'];
                $positionWeight = $position <= 3 ? 0.6 : ($position <= 10 ? 1.0 : ($position <= 20 ? 0.9 : ($position <= 30 ? 0.7 : 0.3)));
                $zeroClickBoost = (float)$item['clicks'] <= 0 ? 1.15 : 1.0;
                return (float)$item['impressions'] * $positionWeight * $zeroClickBoost;
            };
            return $potential($right) <=> $potential($left)
                ?: (float)$right['impressions'] <=> (float)$left['impressions'];
        });

        return array(
            'url' => $pageUrl,
            'days' => $days,
            'start_date' => $start->format('Y-m-d'),
            'end_date' => $end->format('Y-m-d'),
            'primary_query' => (string)($queries[0]['query'] ?? ''),
            'queries' => $queries,
            'clicks' => $totalClicks,
            'impressions' => $totalImpressions,
            'ctr' => $totalImpressions > 0 ? $totalClicks / $totalImpressions : 0.0,
            'position' => $totalImpressions > 0 ? $weightedPosition / $totalImpressions : 0.0,
            'active_days' => $activeDays,
            'page_count' => $maxPageCount,
        );
    }

    public function handleSave(): void
    {
        $this->guardAdminAction('rsosesu_search_console_save');

        $enabled = isset($_POST['enabled']) && sanitize_text_field(wp_unslash($_POST['enabled'])) === '1';
        $consent = isset($_POST['google_consent']) && sanitize_text_field(wp_unslash($_POST['google_consent'])) === '1';
        $property = $this->sanitizeProperty((string)wp_unslash($_POST['property'] ?? ''));
        $searchType = $this->sanitizeSearchType((string)wp_unslash($_POST['search_type'] ?? 'web'));

        if ($enabled && !$consent) {
            $this->redirectWithNotice('error', 'Authorize the direct Google Search Console data transfer before enabling automatic synchronization.');
        }
        if (($enabled || $consent) && !$this->isValidProperty($property)) {
            $this->redirectWithNotice('error', 'Select or enter a valid Search Console property.');
        }
        if (($enabled || $consent) && !$this->hasCredentials()) {
            $this->redirectWithNotice('error', 'Add the Google service-account JSON under Settings → Indexing first.');
        }

        $currentSettings = $this->getSettings();
        $consentAt = '';
        if ($consent) {
            $consentAt = !empty($currentSettings['consent_at'])
                ? (string)$currentSettings['consent_at']
                : current_time('mysql');
        }

        update_option(self::OPTION, array(
            'enabled' => $enabled,
            'property' => $property,
            'search_type' => $searchType,
            'consent_at' => $consentAt,
        ), false);

        if ($enabled) {
            $this->scheduleSync();
        } else {
            wp_clear_scheduled_hook(self::SYNC_HOOK);
        }
        if ($enabled) {
            $this->redirectWithNotice('success', 'Search Console connected. Automatic synchronization is active and the first manual synchronization is available below.');
        }
        if ($consent) {
            $this->redirectWithNotice('success', 'Search Console connected for manual synchronization. Automatic synchronization remains disabled.');
        }
        $this->redirectWithNotice('success', 'Search Console settings saved. Data synchronization remains disabled until authorization is selected.');
    }

    public function handleTest(): void
    {
        $this->guardAdminAction('rsosesu_search_console_test');
        if (!$this->hasCredentials()) {
            $this->redirectWithNotice('error', 'Add the Google service-account JSON under Settings → Indexing first.');
        }

        $properties = $this->listProperties();
        if (is_wp_error($properties)) {
            $errorData = $properties->get_error_data();
            $this->redirectWithNotice(
                'error',
                $properties->get_error_message(),
                is_array($errorData) ? (string)($errorData['action_url'] ?? '') : '',
                is_array($errorData) ? (string)($errorData['action_label'] ?? '') : ''
            );
        }
        set_transient('rsosesu_search_console_properties_' . get_current_user_id(), $properties, 15 * MINUTE_IN_SECONDS);
        $state = $this->getState();
        $state['connection_verified_at'] = current_time('mysql');
        $state['connection_property_count'] = count($properties);
        update_option(self::STATE_OPTION, $state, false);
        $this->redirectWithNotice('success', sprintf('Google connection successful. %d properties are available.', count($properties)));
    }

    public function handleManualSync(): void
    {
        $this->guardAdminAction('rsosesu_search_console_sync');
        $result = $this->sync(self::MANUAL_SYNC_DAYS);
        if (is_wp_error($result)) {
            $this->redirectWithNotice('error', $result->get_error_message());
        }
        $this->redirectWithNotice('success', sprintf('Search Console synchronization completed. %d rows were stored.', (int)$result['rows']));
    }

    public function handleDisconnect(): void
    {
        $this->guardAdminAction('rsosesu_search_console_disconnect');
        $settings = $this->getSettings();
        $settings['enabled'] = false;
        update_option(self::OPTION, $settings, false);
        wp_clear_scheduled_hook(self::SYNC_HOOK);
        $this->redirectWithNotice('success', 'Automatic Search Console synchronization was disabled. Manual synchronization and stored reporting data remain available.');
    }

    public function handleClearData(): void
    {
        global $wpdb;

        $this->guardAdminAction('rsosesu_search_console_clear');
        if (self::schemaExists()) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Explicit administrator cleanup of plugin-owned reporting data.
            $wpdb->query($wpdb->prepare('DELETE FROM %i', self::tableName()));
        }
        if (self::totalsSchemaExists()) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Explicit administrator cleanup of plugin-owned reporting totals.
            $wpdb->query($wpdb->prepare('DELETE FROM %i', self::totalsTableName()));
        }
        delete_option(self::STATE_OPTION);
        $this->redirectWithNotice('success', 'Locally stored Search Console reporting data was deleted.');
    }

    public function pullNotice(): ?array
    {
        $key = 'rsosesu_search_console_notice_' . get_current_user_id();
        $notice = get_transient($key);
        delete_transient($key);
        return is_array($notice) ? $notice : null;
    }

    public function cachedProperties(): array
    {
        $properties = get_transient('rsosesu_search_console_properties_' . get_current_user_id());
        return is_array($properties) ? $properties : array();
    }

    private function googleRequest(string $method, string $url, ?array $payload = null)
    {
        $token = $this->accessToken();
        if (is_wp_error($token)) {
            return $token;
        }

        $args = array(
            'method' => $method,
            'timeout' => 30,
            'headers' => array(
                'Authorization' => 'Bearer ' . $token,
                'Accept' => 'application/json',
            ),
        );
        if ($payload !== null) {
            $args['headers']['Content-Type'] = 'application/json';
            $args['body'] = wp_json_encode($payload);
        }

        $response = wp_remote_request($url, $args);
        if (is_wp_error($response)) {
            return new WP_Error('search_console_request_failed', 'Google Search Console could not be reached.');
        }

        $status = wp_remote_retrieve_response_code($response);
        $body = json_decode(wp_remote_retrieve_body($response), true);
        if ($status < 200 || $status >= 300 || !is_array($body)) {
            $message = is_array($body) ? (string)($body['error']['message'] ?? '') : '';

            if ($status === 403 && stripos($message, 'searchconsole.googleapis.com') !== false && preg_match('/project\s+([0-9]+)/i', $message, $projectMatch)) {
                $projectNumber = sanitize_text_field((string)$projectMatch[1]);
                return new WP_Error(
                    'search_console_api_disabled',
                    sprintf('The Google Search Console API is not enabled for project %s. Enable it in Google Cloud, wait a few minutes, then test the connection again.', $projectNumber),
                    array(
                        'status' => $status,
                        'action_url' => 'https://console.developers.google.com/apis/api/searchconsole.googleapis.com/overview?project=' . rawurlencode($projectNumber),
                        'action_label' => 'Enable Search Console API',
                    )
                );
            }

            return new WP_Error(
                'search_console_api_error',
                $message !== '' ? sanitize_text_field($message) : 'Google Search Console rejected the request.',
                array('status' => $status)
            );
        }
        return $body;
    }

    private function accessToken()
    {
        $credentialsConfig = $this->credentialsConfig();
        if ($credentialsConfig === null) {
            return new WP_Error('search_console_credentials_missing', 'Google service-account credentials are missing or invalid.');
        }

        $cacheKey = 'rsosesu_search_console_token_' . hash('sha256', (string)$credentialsConfig['client_email'] . (string)$credentialsConfig['private_key']);
        $cached = get_transient($cacheKey);
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        try {
            $credentials = new ServiceAccountCredentials(array(self::TOKEN_SCOPE), $credentialsConfig);
            $tokenData = $credentials->fetchAuthToken();
            $token = is_array($tokenData) ? (string)($tokenData['access_token'] ?? '') : '';
            if ($token === '') {
                throw new \RuntimeException('Google did not return an access token.');
            }
            set_transient($cacheKey, $token, max(300, (int)($tokenData['expires_in'] ?? 3600) - 300));
            return $token;
        } catch (\Throwable $exception) {
            return new WP_Error('search_console_authentication_failed', 'Google Search Console authentication failed. Check the service account and API access.');
        }
    }

    private function credentialsConfig(): ?array
    {
        $stored = (string)Helper::getOption('google_indexing_json');
        if ($stored === '') {
            return null;
        }
        $plain = Helper::decryptString($stored);
        if (!is_string($plain) || $plain === '') {
            return null;
        }
        $config = json_decode($plain, true);
        if (!is_array($config)) {
            // Compatibility for credentials stored by versions that received
            // an extra escaping layer before authenticated encryption.
            $config = json_decode(stripslashes($plain), true);
        }
        if (!is_array($config) || empty($config['client_email']) || empty($config['private_key'])) {
            return null;
        }
        return $config;
    }

    private function normalizeApiRow($row, string $property, string $searchType): ?array
    {
        if (!is_array($row) || !isset($row['keys']) || !is_array($row['keys']) || count($row['keys']) < 3) {
            return null;
        }
        $date = sanitize_text_field((string)$row['keys'][0]);
        $query = trim(wp_strip_all_tags(wp_specialchars_decode((string)$row['keys'][1], ENT_QUOTES)));
        $page = esc_url_raw((string)$row['keys'][2]);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || $query === '' || $page === '') {
            return null;
        }
        $normalized = $this->normalizeQuery($query);
        if ($normalized === '') {
            return null;
        }
        return array(
            'data_date' => $date,
            'property_hash' => hash('sha256', $property),
            'search_type' => $searchType,
            'query_hash' => hash('sha256', $query),
            'cluster_hash' => hash('sha256', $normalized),
            'query_text' => $query,
            'query_normalized' => $normalized,
            'page_hash' => hash('sha256', $page),
            'page_url' => $page,
            'clicks' => max(0, (float)($row['clicks'] ?? 0)),
            'impressions' => max(0, (float)($row['impressions'] ?? 0)),
            'position' => max(0, (float)($row['position'] ?? 0)),
        );
    }

    private function normalizeTotalRows(array $rows, string $property, string $searchType): array
    {
        $normalized = array();
        $propertyHash = hash('sha256', $property);
        foreach ($rows as $row) {
            if (!is_array($row) || !isset($row['keys'][0])) {
                continue;
            }
            $date = sanitize_text_field((string)$row['keys'][0]);
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                continue;
            }
            $normalized[] = array(
                'data_date' => $date,
                'property_hash' => $propertyHash,
                'search_type' => $searchType,
                'clicks' => max(0, (float)($row['clicks'] ?? 0)),
                'impressions' => max(0, (float)($row['impressions'] ?? 0)),
                'position' => max(0, (float)($row['position'] ?? 0)),
            );
        }
        return $normalized;
    }

    private function normalizeQuery(string $query): string
    {
        $query = function_exists('mb_strtolower') ? mb_strtolower($query, 'UTF-8') : strtolower($query);
        $query = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $query);
        return trim((string)preg_replace('/\s+/u', ' ', (string)$query));
    }

    private function storeRows(array $rows)
    {
        global $wpdb;

        if ($rows === array()) {
            return 0;
        }
        $table = self::tableName();
        $stored = 0;
        foreach (array_chunk($rows, 200) as $chunk) {
            $values = array();
            $args = array();
            foreach ($chunk as $row) {
                $values[] = '(%s,%s,%s,%s,%s,%s,%s,%s,%s,%f,%f,%f,%s,%s)';
                array_push(
                    $args,
                    $row['data_date'],
                    $row['property_hash'],
                    $row['search_type'],
                    $row['query_hash'],
                    $row['cluster_hash'],
                    $row['query_text'],
                    $row['query_normalized'],
                    $row['page_hash'],
                    $row['page_url'],
                    $row['clicks'],
                    $row['impressions'],
                    $row['position'],
                    current_time('mysql'),
                    current_time('mysql')
                );
            }
            $sql = 'INSERT INTO %i (data_date, property_hash, search_type, query_hash, cluster_hash, query_text, query_normalized, page_hash, page_url, clicks, impressions, position, created_at, updated_at) VALUES '
                . implode(',', $values)
                . ' ON DUPLICATE KEY UPDATE cluster_hash = VALUES(cluster_hash), query_text = VALUES(query_text), query_normalized = VALUES(query_normalized), page_url = VALUES(page_url), clicks = VALUES(clicks), impressions = VALUES(impressions), position = VALUES(position), updated_at = VALUES(updated_at)';
            array_unshift($args, $table);
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Batch upsert into the plugin-owned analytics table.
            $result = $wpdb->query($wpdb->prepare($sql, ...$args));
            if ($result === false) {
                return new WP_Error('search_console_store_failed', 'Search Console data could not be stored.');
            }
            $stored += count($chunk);
        }
        return $stored;
    }

    private function storeTotalRows(array $rows)
    {
        global $wpdb;

        if ($rows === array()) {
            return 0;
        }
        $table = self::totalsTableName();
        $stored = 0;
        foreach (array_chunk($rows, 200) as $chunk) {
            $values = array();
            $args = array();
            foreach ($chunk as $row) {
                $values[] = '(%s,%s,%s,%f,%f,%f,%s,%s)';
                array_push(
                    $args,
                    $row['data_date'],
                    $row['property_hash'],
                    $row['search_type'],
                    $row['clicks'],
                    $row['impressions'],
                    $row['position'],
                    current_time('mysql'),
                    current_time('mysql')
                );
            }
            $sql = 'INSERT INTO %i (data_date, property_hash, search_type, clicks, impressions, position, created_at, updated_at) VALUES '
                . implode(',', $values)
                . ' ON DUPLICATE KEY UPDATE clicks = VALUES(clicks), impressions = VALUES(impressions), position = VALUES(position), updated_at = VALUES(updated_at)';
            array_unshift($args, $table);
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Batch upsert into the plugin-owned property totals table.
            $result = $wpdb->query($wpdb->prepare($sql, ...$args));
            if ($result === false) {
                return new WP_Error('search_console_totals_store_failed', 'Search Console property totals could not be stored.');
            }
            $stored += count($chunk);
        }
        return $stored;
    }

    private function purgeOldRows(): void
    {
        global $wpdb;
        // Search Console report dates are defined in Pacific Time. Retention
        // must use that same calendar boundary instead of the server date.
        $cutoff = (new \DateTimeImmutable('today', new \DateTimeZone('America/Los_Angeles')))
            ->modify('-' . self::RETENTION_DAYS . ' days')
            ->format('Y-m-d');
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Retention cleanup of the plugin-owned analytics table.
        $wpdb->query($wpdb->prepare('DELETE FROM %i WHERE data_date < %s', self::tableName(), $cutoff));
        if (self::totalsSchemaExists()) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Retention cleanup of the plugin-owned property totals table.
            $wpdb->query($wpdb->prepare('DELETE FROM %i WHERE data_date < %s', self::totalsTableName(), $cutoff));
        }
    }

    private function getCtrBaselines(string $propertyHash, string $searchType, \DateTimeImmutable $start, \DateTimeImmutable $end): array
    {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Derives site-specific CTR baselines from the plugin-owned table.
        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT CASE WHEN position <= 3 THEN 'top3' WHEN position <= 10 THEN 'top10' WHEN position <= 20 THEN 'top20' WHEN position <= 30 THEN 'top30' ELSE 'other' END AS position_bucket, SUM(clicks) AS clicks, SUM(impressions) AS impressions FROM %i WHERE property_hash = %s AND search_type = %s AND data_date BETWEEN %s AND %s GROUP BY position_bucket",
            self::tableName(),
            $propertyHash,
            $searchType,
            $start->format('Y-m-d'),
            $end->format('Y-m-d')
        ), OBJECT_K);
        $fallback = array('top3' => 0.12, 'top10' => 0.03, 'top20' => 0.01, 'top30' => 0.005, 'other' => 0.002);
        foreach ($fallback as $bucket => $value) {
            if (isset($rows[$bucket]) && (float)$rows[$bucket]->impressions >= 50) {
                $fallback[$bucket] = (float)$rows[$bucket]->clicks / max(1, (float)$rows[$bucket]->impressions);
            }
        }
        return $fallback;
    }

    private function evaluateRow(array $row, array $previous, int $pageCount, array $baselines): array
    {
        $clicks = (float)$row['clicks'];
        $impressions = (float)$row['impressions'];
        $position = (float)$row['position'];
        $ctr = $impressions > 0 ? $clicks / $impressions : 0.0;
        $bucket = $position <= 3 ? 'top3' : ($position <= 10 ? 'top10' : ($position <= 20 ? 'top20' : ($position <= 30 ? 'top30' : 'other')));
        $baseline = max(0.0001, (float)($baselines[$bucket] ?? 0.01));
        $ctrGap = max(0.0, min(1.0, 1 - ($ctr / $baseline)));
        $volume = min(1.0, log(1 + $impressions) / log(501));
        $positionPotential = $position <= 3 ? 0.75 : ($position <= 10 ? 1.0 : ($position <= 20 ? 0.85 : ($position <= 30 ? 0.6 : 0.25)));
        $previousImpressions = (float)($previous['impressions'] ?? 0);
        $trendRatio = $previousImpressions > 0 ? min(2.0, $impressions / $previousImpressions) : ($impressions > 0 ? 1.0 : 0.0);
        $trend = $trendRatio / 2;
        $score = (int)round(100 * ((0.4 * $volume) + (0.3 * $positionPotential) + (0.2 * $ctrGap) + (0.1 * $trend)));

        if ($pageCount > 1 && $impressions >= 5) {
            $status = 'cannibalization';
            $label = 'Check competing pages';
            $recommendation = 'Several URLs appear for this query topic. Choose a primary page before changing content.';
        } elseif ($impressions < 5) {
            $status = 'observing';
            $label = 'Observe';
            $recommendation = 'There is not enough data for a reliable content change yet.';
            $score = min($score, 20);
        } elseif ($impressions < 20) {
            $status = 'emerging';
            $label = 'Emerging query';
            $recommendation = 'The query is gaining measurable visibility. Continue collecting data before making a larger change.';
            $score = min($score, 49);
        } elseif ($position <= 10 && $ctr < ($baseline * 0.6)) {
            $status = 'snippet';
            $label = 'Improve snippet';
            $recommendation = 'Visibility is strong but CTR is below the site baseline. Review the SEO title, description and search intent.';
        } elseif ($position <= 30) {
            $status = 'content';
            $label = 'Expand content';
            $recommendation = 'The page is close enough to compete. Cover the query intent more clearly and strengthen relevant internal links.';
        } else {
            $status = 'discovery';
            $label = 'Topic discovery';
            $recommendation = 'Google associates this page with the topic, but the position is still weak. Check whether this is the correct target page.';
        }

        return array(
            'query' => (string)$row['query_text'],
            'query_normalized' => (string)$row['query_normalized'],
            'page_url' => (string)$row['page_url'],
            'clicks' => $clicks,
            'impressions' => $impressions,
            'ctr' => $ctr,
            'position' => $position,
            'active_days' => (int)$row['active_days'],
            'page_count' => $pageCount,
            'previous_impressions' => $previousImpressions,
            'score' => $score,
            'status' => $status,
            'label' => $label,
            'recommendation' => $recommendation,
        );
    }

    private function saveSyncState(?WP_Error $error, int $rows, \DateTimeImmutable $start, \DateTimeImmutable $end): void
    {
        $state = $this->getState();
        $state['last_attempt_at'] = current_time('mysql');
        $state['last_success_at'] = $error ? (string)($state['last_success_at'] ?? '') : current_time('mysql');
        $state['last_error'] = $error ? sanitize_text_field($error->get_error_message()) : '';
        $state['last_rows'] = $rows;
        $state['start_date'] = $start->format('Y-m-d');
        $state['end_date'] = $end->format('Y-m-d');
        update_option(self::STATE_OPTION, $state, false);
    }

    private function emptyDashboard(int $days, int $page, int $perPage): array
    {
        return array(
            'days' => $days,
            'page' => $page,
            'per_page' => $perPage,
            'total' => 0,
            'pages' => 1,
            'start_date' => '',
            'end_date' => '',
            'summary' => array(
                'clicks' => 0,
                'impressions' => 0,
                'visible_query_clicks' => 0,
                'visible_query_impressions' => 0,
                'unattributed_clicks' => 0,
                'query_clusters' => 0,
                'pages' => 0,
                'zero_click_opportunities' => 0,
            ),
            'opportunities' => array(),
        );
    }

    private function sanitizeProperty(string $property): string
    {
        return trim(sanitize_text_field($property));
    }

    private function isValidProperty(string $property): bool
    {
        if (str_starts_with($property, 'sc-domain:')) {
            $domain = substr($property, 10);
            return $domain !== '' && strlen($domain) <= 253 && (bool)preg_match('/^[a-z0-9.-]+$/i', $domain);
        }
        return (bool)filter_var($property, FILTER_VALIDATE_URL)
            && in_array(strtolower((string)wp_parse_url($property, PHP_URL_SCHEME)), array('http', 'https'), true);
    }

    private function sanitizeSearchType(string $searchType): string
    {
        $searchType = sanitize_key($searchType);
        return in_array($searchType, array('web', 'image', 'video', 'news'), true) ? $searchType : 'web';
    }

    private function guardAdminAction(string $action): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You are not allowed to manage Search Console.', 'raschgroup-seo-suite'), 403);
        }
        check_admin_referer($action);
    }

    private function redirectWithNotice(string $type, string $message, string $actionUrl = '', string $actionLabel = ''): void
    {
        $notice = array(
            'type' => $type === 'success' ? 'success' : 'error',
            'message' => sanitize_text_field($message),
        );
        if ($actionUrl !== '') {
            $notice['action_url'] = esc_url_raw($actionUrl);
            $notice['action_label'] = sanitize_text_field($actionLabel !== '' ? $actionLabel : 'Open link');
        }
        set_transient(
            'rsosesu_search_console_notice_' . get_current_user_id(),
            $notice,
            MINUTE_IN_SECONDS
        );
        wp_safe_redirect(admin_url('admin.php?page=rsosesu_search_opportunities'));
        exit;
    }
}
