<?php


namespace Raschgroup\SeoSuite;

use WP_Error;

class License
{

    private const LICENSE_STATUS_CACHE_TTL = 60;

    private static ?self $instance = null;
    private bool $requestCapabilityResolved = false;
    private $requestCapability = null;

    private function __construct()
    {
        add_action('rsosesu-saveplugincredentials', array($this, 'savePluginCredentials'));

    }

    public static function getInstance(): self
    {
        return self::$instance ??= new self();
    }

    public function savePluginCredentials()
    {
        if (!current_user_can('manage_options')) {
            return new WP_Error('forbidden', 'You are not allowed to manage the license');
        }

        $nonce = isset($_POST['rsosesu_license_nonce'])
            ? sanitize_text_field(wp_unslash($_POST['rsosesu_license_nonce']))
            : '';

        if (!wp_verify_nonce($nonce, 'rsosesu_save_license')) {
            return new WP_Error('invalid_nonce', 'The license form has expired');
        }

        $service_consent = isset($_POST['rsosesu_service_consent'])
            ? sanitize_text_field(wp_unslash($_POST['rsosesu_service_consent']))
            : '';
        if ($service_consent !== '1') {
            return new WP_Error(
                'service_consent_required',
                'Please confirm the external-service data transfer before activating the license'
            );
        }

        if (!ActivationStateCallback::ensureLicenseState()) {
            return new WP_Error('license_state_error', 'Could not initialize the local license state');
        }

        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The license row is mutable authentication state and must not be object-cached.
        $row = $wpdb->get_row($wpdb->prepare('SELECT * FROM %i LIMIT 1', $wpdb->prefix . 'rsosesu_license_state'));

        if (!$row) {
            return new WP_Error('license_state_missing', 'License state not initialized');
        }

        $instanceID = $row->instance_id;
        $plainToken = isset($_POST['app_token']) ? sanitize_text_field(wp_unslash($_POST['app_token'])) : '';
        $token = hash('sha256', $plainToken);
        $email = isset($_POST['app_email']) ? sanitize_email(wp_unslash($_POST['app_email'])) : '';
        $orderID = isset($_POST['app_orderid']) ? sanitize_text_field(wp_unslash($_POST['app_orderid'])) : '';

        if (!$email || $plainToken === '' || $orderID === '') {
            return new WP_Error('invalid_license_data', 'License data is incomplete');
        }

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Writes the plugin-owned license table.
        $updated = $wpdb->update(
            $wpdb->prefix . 'rsosesu_license_state',
            [
                'token_hash_local' => $token,
                'email'     => $email,
                'order_id' => $orderID
            ],
            [
                'instance_id' => $instanceID
            ],
            [
                '%s',
                '%s',
                '%s',
            ],
            ['%s']
        );

        if ($updated === false) {
            return new WP_Error('license_db_error', $wpdb->last_error ?: 'Could not save license data');
        }

        return $this->activateLicense($plainToken);
    }

    public function getLicenseCredentials()
    {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The license row is mutable authentication state and must not be object-cached.
        $row = $wpdb->get_row($wpdb->prepare('SELECT * FROM %i LIMIT 1', $wpdb->prefix . 'rsosesu_license_state'));

        if (empty($row)) {
            return null;
        }

        if (empty($row->email) || empty($row->order_id) || empty($row->token_hash_local)) {
            return null;
        }

        return array(
            'email' => $row->email,
            'orderid' => $row->order_id
        );
    }

    public function getLicenseState(): array
    {
        $state = $this->get_license_state();

        return is_array($state) ? $state : array();
    }

    /**
     * License service timestamps are stored as UTC MySQL values. The explicit
     * timezone keeps comparisons stable when PHP or WordPress uses a different
     * local timezone; an offset contained in an ISO value still takes priority.
     */
    public static function parseUtcTimestamp($value): ?int
    {
        $value = trim((string)$value);
        if ($value === '') {
            return null;
        }

        try {
            return (new \DateTimeImmutable($value, new \DateTimeZone('UTC')))->getTimestamp();
        } catch (\Exception $exception) {
            return null;
        }
    }

    public function activateLicense($token)
    {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The license row is mutable authentication state and must not be object-cached.
        $row = $wpdb->get_row($wpdb->prepare('SELECT * FROM %i LIMIT 1', $wpdb->prefix . 'rsosesu_license_state'));


        if (empty($row)) {
            return new WP_Error('license_state_missing', 'License state not initialized');
        }

        if (empty($row->email) || empty($row->order_id) || empty($row->token_hash_local)) {
            return new WP_Error('license_state_missing', 'License state not initialized');
        }

        $instance_id = $row->instance_id;
        $site_url = site_url();


        $signedBody = $this->create_signed_request(array(
            'action' => 'activate',
            'email' => (string)$row->email,
            'token' => (string)$token,
            'order_id' => (string)$row->order_id,
            'instance_id' => (string)$instance_id,
            'site_url' => (string)$site_url,
            'app_code' => (string)RSOSESU_APP_CODE,
        ), (string)$row->instance_secret);

        if (is_wp_error($signedBody)) {
            return $signedBody;
        }

        $response = wp_remote_post(
            rsosesu_apps_server_url() . 'api/license/activation',
            [
                'timeout' => 15,
                'body' => $signedBody,
            ]
        );

        if (is_wp_error($response)) {
            return $response;
        }

        $statusCode = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
        $responseData = json_decode($body, true);

        if ($statusCode < 200 || $statusCode >= 300) {
            $message = is_array($responseData)
                ? ($responseData['error']['message'] ?? $responseData['message'] ?? 'Activation request failed')
                : 'Activation request failed';
            $this->apply_remote_license_failure($message);
            return new WP_Error('activation_failed', $message, ['status' => $statusCode]);
        }

        if (!is_array($responseData) || empty($responseData['data']['ok'])) {
            return new WP_Error('activation_failed', 'Invalid response from license server');
        }

        $data = $responseData['data'];
        $licenseExpiryTimestamp = self::parseUtcTimestamp($data['expires_at'] ?? '');
        if ($licenseExpiryTimestamp === null) {
            return new WP_Error('activation_failed', 'Invalid license expiration returned by the license server');
        }
        $licenseExpiresAt = gmdate('Y-m-d H:i:s', $licenseExpiryTimestamp);

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Writes the plugin-owned license table.
        $updated = $wpdb->update(
            $wpdb->prefix . 'rsosesu_license_state',
            [
                'activation_id' => $data['activation_id'],
                'license_status'     => $data['status'],
                'license_expires_at' => $licenseExpiresAt,
                'updated_at' => current_time('mysql')
            ],
            [
                'instance_id' => $instance_id
            ],
            ['%s', '%s', '%s', '%s'],
            ['%s']
        );

        if ($updated === false) {
            return new WP_Error('license_db_error', $wpdb->last_error ?: 'Could not save activation state');
        }

        return true;
    }


    /** Releases this installation's API activation using its signing key. */
    public function releaseActivation()
    {
        global $wpdb;

        $table = $wpdb->prefix . 'rsosesu_license_state';
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Checks whether the plugin-owned table exists during deactivation.
        if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table)) !== $table) {
            return true;
        }

        $state = $this->get_license_state();
        if (!$state || empty($state['activation_id'])) {
            return true;
        }
        if (empty($state['instance_id']) || empty($state['instance_secret'])) {
            return new WP_Error('deactivation_state_incomplete', 'License activation state is incomplete');
        }

        $signedBody = $this->create_signed_request(array(
            'action' => 'deactivate',
            'activation_id' => (string)$state['activation_id'],
            'instance_id' => (string)$state['instance_id'],
            'app_code' => (string)RSOSESU_APP_CODE,
        ), (string)$state['instance_secret']);
        if (is_wp_error($signedBody)) {
            return $signedBody;
        }

        $response = wp_remote_post(
            rsosesu_apps_server_url() . 'api/license/deactivation',
            array(
                'timeout' => 15,
                'body' => $signedBody,
            )
        );
        if (is_wp_error($response)) {
            return new WP_Error('deactivation_failed', 'The license server could not be reached');
        }

        $statusCode = wp_remote_retrieve_response_code($response);
        $responseData = json_decode(wp_remote_retrieve_body($response), true);
        if ($statusCode < 200 || $statusCode >= 300) {
            $message = is_array($responseData)
                ? (string)($responseData['error']['message'] ?? $responseData['message'] ?? 'Deactivation request failed')
                : 'Deactivation request failed';
            if (in_array(strtoupper($message), array('ACTIVATION_NOT_FOUND', 'ACTIVATION_REVOKED'), true)) {
                $this->clear_capability_cache('released');
                return true;
            }
            return new WP_Error('deactivation_failed', $message, array('status' => $statusCode));
        }

        if (!is_array($responseData) || empty($responseData['data']['ok'])) {
            return new WP_Error('deactivation_failed', 'Invalid response from license server');
        }

        $this->clear_capability_cache('released');
        return true;
    }

    private function get_license_state(): ?array
    {
        global $wpdb;

        $table = $wpdb->prefix . 'rsosesu_license_state';
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The license row is mutable authentication state and must not be object-cached.
        $row = $wpdb->get_row($wpdb->prepare('SELECT * FROM %i LIMIT 1', $table), ARRAY_A);

        return $row ?: null;
    }

    public function has_valid_cap(?array $state): bool
    {
        if (!$state || empty($state['cap']) || empty($state['cap_expires_at'])) {
            return false;
        }

        if (($state['license_status'] ?? null) !== 'active') {
            return false;
        }

        $licenseExpiryValue = trim((string)($state['license_expires_at'] ?? ''));
        $licenseExpiresAt = self::parseUtcTimestamp($licenseExpiryValue);
        if ($licenseExpiryValue !== '' && ($licenseExpiresAt === null || $licenseExpiresAt <= time())) {
            $this->clear_capability_cache('expired');
            return false;
        }

        $capExpiresAt = self::parseUtcTimestamp($state['cap_expires_at']);
        return $capExpiresAt !== null && $capExpiresAt > (time() + 300);
    }

    public  function get_or_refresh_cap()
    {
        if ($this->requestCapabilityResolved) {
            return $this->requestCapability;
        }

        $state = $this->get_license_state();

        // RSO admin pages revalidate mutable license state at most once per
        // minute. Other requests keep using the signed capability until it is
        // close to expiry; protected API actions remain authoritative.
        if ($this->isRsoAdminRequest()) {
            if ($this->hasFreshLicenseVerification($state)) {
                if ($this->has_valid_cap($state)) {
                    return $this->rememberRequestCapability($state['cap']);
                }
                if (($state['license_status'] ?? null) !== 'active') {
                    return $this->rememberRequestCapability($this->cachedLicenseStatusError($state));
                }
            }

            return $this->rememberRequestCapability($this->fetch_capability());
        }

        if ($this->has_valid_cap($state)) {
            return $this->rememberRequestCapability($state['cap']);
        }

        if ($this->hasFreshLicenseVerification($state) && ($state['license_status'] ?? null) !== 'active') {
            return $this->rememberRequestCapability($this->cachedLicenseStatusError($state));
        }

        return $this->rememberRequestCapability($this->fetch_capability());
    }

    private function hasFreshLicenseVerification(?array $state): bool
    {
        if (!$state || empty($state['last_verify_at'])) {
            return false;
        }

        $verifiedAt = date_create_immutable((string)$state['last_verify_at'], wp_timezone());
        if ($verifiedAt === false) {
            return false;
        }

        $age = time() - $verifiedAt->getTimestamp();
        return $age >= 0 && $age < self::LICENSE_STATUS_CACHE_TTL;
    }

    private function cachedLicenseStatusError(?array $state): WP_Error
    {
        $status = sanitize_key((string)($state['license_status'] ?? 'inactive'));
        return new WP_Error(
            'license_status_cached',
            sprintf('License status is %s.', str_replace(array('_', '-'), ' ', $status))
        );
    }

    private function rememberRequestCapability($capability)
    {
        $this->requestCapability = $capability;
        $this->requestCapabilityResolved = true;

        return $capability;
    }

    private function isRsoAdminRequest(): bool
    {
        if (!is_admin()) {
            return false;
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only admin routing; no state is changed.
        $page = isset($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : '';
        return str_starts_with($page, 'rsosesu_');
    }

    public function fetch_capability()
    {
        global $wpdb;

        $table = $wpdb->prefix . 'rsosesu_license_state';
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- The license row is mutable authentication state and must not be object-cached.
        $row = $wpdb->get_row($wpdb->prepare('SELECT * FROM %i LIMIT 1', $table), ARRAY_A);

        if (!$row || empty($row['activation_id']) || empty($row['instance_id'])) {
            return new WP_Error('missing_activation_state', 'Activation state incomplete');
        }

        $signedBody = $this->create_signed_request(array(
            'action' => 'capability',
            'activation_id' => (string)$row['activation_id'],
            'instance_id' => (string)$row['instance_id'],
            'app_code' => (string)RSOSESU_APP_CODE,
            'email' => (string)$row['email'],
        ), (string)($row['instance_secret'] ?? ''));

        if (is_wp_error($signedBody)) {
            return $signedBody;
        }

        $response = wp_remote_post(
            rsosesu_apps_server_url() . 'api/license/capability',
            [
                'timeout' => 15,
                'body' => $signedBody,
            ]
        );

        if (is_wp_error($response)) {
            return $response;
        }

        $statusCode = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
        $responseData = json_decode($body, true);

        if ($statusCode < 200 || $statusCode >= 300) {
            $message = is_array($responseData)
                ? ($responseData['error']['message'] ?? $responseData['message'] ?? 'Capability request failed')
                : 'Capability request failed';
            $this->apply_remote_license_failure($message);
            return new WP_Error('capability_failed', $message, ['status' => $statusCode]);
        }

        if (!is_array($responseData) || empty($responseData['data']['ok'])) {
            return new WP_Error('capability_failed', 'Invalid response from license server');
        }

        $data = $responseData['data'];

        $expiresAt = gmdate('Y-m-d H:i:s', time() + (int)$data['expires_in']);

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Writes refreshed capability data to the plugin-owned table.
        $wpdb->update(
            $table,
            [
                'cap' => $data['cap'],
                'cap_expires_at' => $expiresAt,
                'license_status' => 'active',
                'last_verify_at' => current_time('mysql'),
                'updated_at' => current_time('mysql'),
            ],
            [
                'id' => $row['id'],
             
            ],
            ['%s', '%s', '%s', '%s', '%s'],
            ['%d']
        );

        return $data['cap'];
    }

    /** Bypasses the short UI cache after an explicit administrator request. */
    public function refreshCapability()
    {
        $this->requestCapabilityResolved = false;
        $this->requestCapability = null;

        return $this->rememberRequestCapability($this->fetch_capability());
    }

    /** The capability remains server-side; browsers only call the WP REST bridge. */
    public function analyzeDocument(string $title, string $html, string $url, bool $isFrontPage = false, bool $fetchRendered = true)
    {
        if (($html === '' && $url === '') || strlen($html) > 250000) {
            return new WP_Error('analysis_document_invalid', 'The selected content is empty or too large for analysis.');
        }

        $cap = $this->get_or_refresh_cap();
        if (is_wp_error($cap)) {
            return $cap;
        }
        $response = wp_remote_post(
            rsosesu_apps_server_url() . 'api/rso/analyze',
            array(
                'timeout' => 30,
                'body' => array(
                    'cap' => $cap,
                    'title' => $title,
                    'html' => $html,
                    'url' => $url,
                    'fetch_rendered' => $fetchRendered,
                    'is_front_page' => $isFrontPage,
                ),
            )
        );

        if (is_wp_error($response)) {
            return $response;
        }

        $status = wp_remote_retrieve_response_code($response);
        $data = json_decode(wp_remote_retrieve_body($response), true);
        if ($status < 200 || $status >= 300 || !is_array($data) || empty($data['status'])) {
            $message = is_array($data) ? ($data['error']['message'] ?? 'Premium analysis failed.') : 'Premium analysis failed.';
            return new WP_Error('premium_analysis_failed', $message, array('status' => $status));
        }

        return $data['data'];
    }

    /** Sends support through the signed server-to-server channel. */
    public function submitSupportRequest(string $email, string $message, string $diagnostics = '', string $website = '')
    {
        $state = $this->get_license_state();
        if (
            !$state
            || empty($state['activation_id'])
            || empty($state['instance_id'])
            || empty($state['instance_secret'])
        ) {
            return new WP_Error('support_activation_missing', 'A registered plugin installation is required.');
        }

        $siteUrl = rtrim((string)site_url(), '/');
        $signedBody = $this->create_signed_request(array(
            'action' => 'support',
            'activation_id' => (string)$state['activation_id'],
            'instance_id' => (string)$state['instance_id'],
            'app_code' => (string)RSOSESU_APP_CODE,
            'site_url' => $siteUrl,
            'email' => $email,
            'subject' => 'RSO plugin support request',
            'message' => $message,
            'diagnostics' => $diagnostics,
            'website' => $website,
        ), (string)$state['instance_secret']);
        if (is_wp_error($signedBody)) {
            return $signedBody;
        }

        $response = wp_remote_post(
            rsosesu_apps_server_url() . 'api/support',
            array('timeout' => 20, 'body' => $signedBody)
        );
        if (is_wp_error($response)) {
            return $response;
        }

        $status = wp_remote_retrieve_response_code($response);
        $payload = json_decode(wp_remote_retrieve_body($response), true);
        if ($status < 200 || $status >= 300 || !is_array($payload) || empty($payload['data']['ok'])) {
            return new WP_Error('support_request_failed', 'The support service rejected the request.', array('status' => $status));
        }

        return true;
    }

    /** @param array<int, array{ref:string,title:string,html:string,url:string}> $documents */
    public function analyzeDocuments(array $documents)
    {
        if ($documents === array() || count($documents) > 25) {
            return new WP_Error('analysis_batch_invalid', 'Select between one and 25 items for a premium analysis batch.');
        }

        $cap = $this->get_or_refresh_cap();
        if (is_wp_error($cap)) {
            return $cap;
        }
        $response = wp_remote_post(
            rsosesu_apps_server_url() . 'api/rso/analyze-batch',
            array('timeout' => 60, 'body' => array('cap' => $cap, 'documents' => $documents))
        );
        if (is_wp_error($response)) {
            return $response;
        }

        $status = wp_remote_retrieve_response_code($response);
        $data = json_decode(wp_remote_retrieve_body($response), true);
        if ($status < 200 || $status >= 300 || !is_array($data) || empty($data['status']) || !isset($data['data']['results'])) {
            $message = is_array($data) ? ($data['error']['message'] ?? 'Premium crawler analysis failed.') : 'Premium crawler analysis failed.';
            return new WP_Error('premium_crawler_failed', $message, array('status' => $status));
        }

        return $data['data']['results'];
    }

    /** Requests deterministic metadata suggestions from the licensed RSG API. */
    public function generateMetaDocuments(array $documents)
    {
        if ($documents === array() || count($documents) > 25) {
            return new WP_Error('meta_generation_batch_invalid', 'Select between one and 25 items for metadata generation.');
        }

        $cap = $this->get_or_refresh_cap();
        if (is_wp_error($cap)) {
            return $cap;
        }
        $response = wp_remote_post(
            rsosesu_apps_server_url() . 'api/rso/generate-meta-batch',
            array('timeout' => 60, 'body' => array('cap' => $cap, 'documents' => $documents))
        );
        if (is_wp_error($response)) {
            return $response;
        }

        $status = wp_remote_retrieve_response_code($response);
        $data = json_decode(wp_remote_retrieve_body($response), true);
        if ($status < 200 || $status >= 300 || !is_array($data) || empty($data['status']) || !isset($data['data']['results'])) {
            $message = is_array($data) ? ($data['error']['message'] ?? 'Metadata generation failed.') : 'Metadata generation failed.';
            return new WP_Error('meta_generation_failed', $message, array('status' => $status));
        }

        return $data['data']['results'];
    }

    /** Requests a page-aware, reviewable optimization plan from the licensed RSO API. */
    public function planSearchOpportunity(array $document)
    {
        $query = sanitize_text_field((string)($document['query'] ?? ''));
        $queries = array();
        foreach (array_slice(array_filter((array)($document['queries'] ?? array()), 'is_array'), 0, 50) as $item) {
            $itemQuery = sanitize_text_field((string)($item['query'] ?? ''));
            if ($itemQuery === '' || mb_strlen($itemQuery) > 300) {
                continue;
            }
            $queries[] = array(
                'query' => $itemQuery,
                'clicks' => max(0, (float)($item['clicks'] ?? 0)),
                'impressions' => max(0, (float)($item['impressions'] ?? 0)),
                'ctr' => max(0, min(1, (float)($item['ctr'] ?? 0))),
                'position' => max(0, (float)($item['position'] ?? 0)),
                'active_days' => max(0, absint($item['active_days'] ?? 0)),
                'page_count' => max(1, absint($item['page_count'] ?? 1)),
            );
        }
        $url = esc_url_raw((string)($document['url'] ?? ''));
        $html = (string)($document['html'] ?? '');
        if ($query === '' || $queries === array() || mb_strlen($query) > 300 || $url === '' || $html === '' || strlen($html) > 250000) {
            return new WP_Error('search_opportunity_invalid', 'The selected Search Console opportunity cannot be analyzed.');
        }

        $cap = $this->get_or_refresh_cap();
        if (is_wp_error($cap)) {
            return $cap;
        }
        $body = array(
            'cap' => $cap,
            'locale' => Localization::locale(),
            'language' => Localization::language(),
            'query' => $query,
            'queries' => wp_json_encode($queries),
            'url' => $url,
            'html' => $html,
            'current_title' => sanitize_text_field((string)($document['current_title'] ?? '')),
            'current_description' => sanitize_text_field((string)($document['current_description'] ?? '')),
            'current_keywords' => sanitize_text_field((string)($document['current_keywords'] ?? '')),
            'clicks' => max(0, (float)($document['clicks'] ?? 0)),
            'impressions' => max(0, (float)($document['impressions'] ?? 0)),
            'ctr' => max(0, min(1, (float)($document['ctr'] ?? 0))),
            'position' => max(0, (float)($document['position'] ?? 0)),
            'active_days' => max(0, absint($document['active_days'] ?? 0)),
            'page_count' => max(1, absint($document['page_count'] ?? 1)),
        );
        $response = wp_remote_post(
            rsosesu_apps_server_url() . 'api/rso/search-opportunity',
            array('timeout' => 45, 'body' => $body)
        );
        if (is_wp_error($response)) {
            return $response;
        }

        $status = wp_remote_retrieve_response_code($response);
        $payload = json_decode(wp_remote_retrieve_body($response), true);
        $plan = is_array($payload) ? ($payload['data']['plan'] ?? null) : null;
        if ($status < 200 || $status >= 300 || empty($payload['status']) || !is_array($plan)) {
            $message = is_array($payload) ? ($payload['error']['message'] ?? 'Search opportunity analysis failed.') : 'Search opportunity analysis failed.';
            return new WP_Error('search_opportunity_failed', sanitize_text_field((string)$message), array('status' => $status));
        }
        return $plan;
    }

    /** Requests a deterministic, website-wide image optimization plan. */
    public function planImageOptimization(array $document)
    {
        $scope = sanitize_key((string)($document['scope'] ?? 'all'));
        if (!in_array($scope, array('all', 'high', 'missing_alt', 'large', 'modern_format'), true)) {
            return new WP_Error('image_plan_scope_invalid', 'Select a valid image-plan scope.');
        }
        $placements = array_slice(array_filter((array)($document['placements'] ?? array()), 'is_array'), 0, 250);
        if ($placements === array()) {
            return new WP_Error('image_plan_empty', 'The selected report scope contains no image placements.');
        }

        $validated = array();
        foreach ($placements as $placement) {
            $pageUrl = esc_url_raw((string)($placement['page_url'] ?? ''));
            if (!$pageUrl || !absint($placement['post_id'] ?? 0)) {
                continue;
            }
            $issueCodes = array_values(array_intersect(
                array('missing_alt', 'dimensions', 'responsive', 'modern_format', 'large', 'lazy_first'),
                array_map('sanitize_key', (array)($placement['issue_codes'] ?? array()))
            ));
            $validated[] = array(
                'post_id' => absint($placement['post_id']),
                'image_index' => absint($placement['image_index'] ?? 0),
                'page_url' => $pageUrl,
                'page_title' => sanitize_text_field((string)($placement['post_title'] ?? '')),
                'attachment_id' => absint($placement['attachment_id'] ?? 0),
                'src' => esc_url_raw((string)($placement['src'] ?? '')),
                'filename' => sanitize_file_name((string)($placement['filename'] ?? '')),
                'format' => sanitize_key((string)($placement['format'] ?? '')),
                'file_size' => max(0, (int)($placement['file_size'] ?? 0)),
                'width' => absint($placement['width'] ?? 0),
                'height' => absint($placement['height'] ?? 0),
                'intrinsic_width' => absint($placement['intrinsic_width'] ?? 0),
                'intrinsic_height' => absint($placement['intrinsic_height'] ?? 0),
                'responsive' => !empty($placement['responsive']),
                'loading' => sanitize_key((string)($placement['loading'] ?? '')),
                'alt' => sanitize_text_field((string)($placement['alt'] ?? '')),
                'decorative' => !empty($placement['decorative']),
                'caption' => sanitize_text_field((string)($placement['caption'] ?? '')),
                'context' => sanitize_textarea_field((string)($placement['context'] ?? '')),
                'suggested_alt' => sanitize_text_field((string)($placement['suggested_alt'] ?? '')),
                'priority' => sanitize_key((string)($placement['priority'] ?? '')),
                'score' => max(0, min(100, absint($placement['score'] ?? 0))),
                'issue_codes' => $issueCodes,
            );
        }
        if ($validated === array()) {
            return new WP_Error('image_plan_empty', 'The selected report scope contains no valid local image placements.');
        }

        $cap = $this->get_or_refresh_cap();
        if (is_wp_error($cap)) {
            return $cap;
        }
        $body = array(
            'cap' => $cap,
            'site_url' => home_url('/'),
            'scope' => $scope,
            'placements' => wp_json_encode($validated),
            'previous_summary' => wp_json_encode((array)($document['previous_summary'] ?? array())),
        );
        $response = wp_remote_post(
            rsosesu_apps_server_url() . 'api/rso/image-optimization-plan',
            array('timeout' => 45, 'body' => $body)
        );
        if (is_wp_error($response)) {
            return $response;
        }

        $status = wp_remote_retrieve_response_code($response);
        $payload = json_decode(wp_remote_retrieve_body($response), true);
        $plan = is_array($payload) ? ($payload['data']['plan'] ?? null) : null;
        if ($status < 200 || $status >= 300 || empty($payload['status']) || !is_array($plan)) {
            $message = is_array($payload) ? ($payload['error']['message'] ?? 'Image optimization planning failed.') : 'Image optimization planning failed.';
            return new WP_Error('image_plan_failed', sanitize_text_field((string)$message), array('status' => $status));
        }
        return $plan;
    }

    /**
     * Loads the centrally maintained FAQ catalogue without exposing the
     * capability to the browser. A local constant remains the offline fallback.
     */
    public function getFaqs(): array
    {
        $fallback = Constants::INDEX_FAQS;

        $cap = $this->get_or_refresh_cap();
        if (is_wp_error($cap)) {
            return $fallback;
        }

        $response = wp_remote_post(
            rsosesu_apps_server_url() . 'api/rso/faqs',
            array(
                'timeout' => 10,
                'body' => array(
                    'cap' => $cap,
                    'locale' => Localization::locale(),
                ),
            )
        );
        if (is_wp_error($response)) {
            return $fallback;
        }

        $status = wp_remote_retrieve_response_code($response);
        $payload = json_decode(wp_remote_retrieve_body($response), true);
        $faqs = is_array($payload) ? ($payload['data']['faqs'] ?? null) : null;
        if ($status < 200 || $status >= 300 || empty($payload['status']) || !is_array($faqs)) {
            return $fallback;
        }

        $validated = array();
        foreach ($faqs as $faq) {
            if (!is_array($faq)) {
                continue;
            }
            $question = sanitize_text_field((string)($faq['q'] ?? ''));
            $answer = sanitize_textarea_field((string)($faq['a'] ?? ''));
            $type = sanitize_text_field((string)($faq['type'] ?? ''));
            $link = sanitize_text_field((string)($faq['link'] ?? ''));
            if ($question === '' || $answer === '' || !preg_match('/^[\p{L}\p{N} _-]{2,30}$/u', $type)) {
                continue;
            }
            if ($link !== '' && !preg_match('/^admin\.php\?page=rsosesu_[a-z0-9_-]+$/', $link)) {
                $link = '';
            }
            $validated[] = array('q' => $question, 'a' => $answer, 'link' => $link, 'type' => $type);
        }

        return $validated;
    }

    private function apply_remote_license_failure(string $reason): void
    {
        $statusByReason = array(
            'ORDER_INACTIVE' => 'inactive',
            'LICENSE_INACTIVE' => 'inactive',
            'LICENSE_EXPIRED' => 'expired',
            'ACTIVATION_REVOKED' => 'revoked',
            'ACTIVATION_NOT_FOUND' => 'invalid',
        );

        $normalizedReason = strtoupper(trim($reason));
        if (isset($statusByReason[$normalizedReason])) {
            $this->clear_capability_cache($statusByReason[$normalizedReason]);
        }
    }

    private function create_signed_request(array $fields, string $instanceSecret)
    {
        if (!function_exists('sodium_crypto_sign_seed_keypair')) {
            return new WP_Error('signing_unavailable', 'The Sodium PHP extension is required for license verification');
        }

        $seed = ctype_xdigit($instanceSecret) && strlen($instanceSecret) === 64
            ? hex2bin($instanceSecret)
            : false;
        if ($seed === false || strlen($seed) !== SODIUM_CRYPTO_SIGN_SEEDBYTES) {
            return new WP_Error('signing_key_invalid', 'Plugin instance signing key is invalid');
        }

        $keypair = sodium_crypto_sign_seed_keypair($seed);
        $publicKey = base64_encode(sodium_crypto_sign_publickey($keypair));
        $secretKey = sodium_crypto_sign_secretkey($keypair);
        $timestamp = (string)time();
        $nonce = bin2hex(random_bytes(32));

        $signedPayload = $fields;
        $signedPayload['request_timestamp'] = $timestamp;
        $signedPayload['request_nonce'] = $nonce;
        $signedPayload['public_key'] = $publicKey;
        $message = wp_json_encode($signedPayload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if (!is_string($message)) {
            sodium_memzero($secretKey);
            return new WP_Error('signing_failed', 'Could not encode license request');
        }

        $signedPayload['request_signature'] = base64_encode(
            sodium_crypto_sign_detached($message, $secretKey)
        );
        sodium_memzero($secretKey);

        return $signedPayload;
    }

    private function clear_capability_cache(string $licenseStatus): void
    {
        global $wpdb;

        $state = $this->get_license_state();
        if (!$state || empty($state['id'])) {
            return;
        }

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Invalidates mutable authentication state in the plugin-owned table.
        $wpdb->update(
            $wpdb->prefix . 'rsosesu_license_state',
            array(
                'license_status' => $licenseStatus,
                'cap' => null,
                'cap_expires_at' => null,
                'last_verify_at' => current_time('mysql'),
                'updated_at' => current_time('mysql'),
            ),
            array('id' => $state['id']),
            array('%s', '%s', '%s', '%s', '%s'),
            array('%d')
        );
    }
}
