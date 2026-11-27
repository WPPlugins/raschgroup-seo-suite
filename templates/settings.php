<?php
defined('ABSPATH') || exit;

if (isset($_POST['rsosesu_license_refresh'])) {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('You are not allowed to refresh the license status.', 'raschgroup-seo-suite'), 403);
    }
    check_admin_referer('rsosesu_refresh_license', 'rsosesu_license_refresh_nonce');

    $rsosesuLicenseRefreshResult = \Raschgroup\SeoSuite\License::getInstance()->refreshCapability();
    if (is_wp_error($rsosesuLicenseRefreshResult)) {
        add_settings_error(
            'rsosesu_license',
            $rsosesuLicenseRefreshResult->get_error_code(),
            $rsosesuLicenseRefreshResult->get_error_message(),
            'error'
        );
    } else {
        add_settings_error('rsosesu_license', 'refreshed', 'License status refreshed successfully.', 'success');
    }
}

if (
    isset($_POST['app_token'])
    && isset($_POST['app_email'])
    && isset($_POST['app_orderid'])
) {
    $rsosesuLicenseSaveResult = \Raschgroup\SeoSuite\License::getInstance()->savePluginCredentials();

    if (is_wp_error($rsosesuLicenseSaveResult)) {
        add_settings_error(
            'rsosesu_license',
            $rsosesuLicenseSaveResult->get_error_code(),
            $rsosesuLicenseSaveResult->get_error_message(),
            'error'
        );
    } else {
        add_settings_error('rsosesu_license', 'saved', 'License activated successfully', 'success');
    }
}

if (isset($_POST['rsosesu_analysis_source_submit'])) {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('You are not allowed to change crawler settings.', 'raschgroup-seo-suite'), 403);
    }
    check_admin_referer('rsosesu_save_analysis_source', 'rsosesu_analysis_source_nonce');

    $rsosesuSubmittedAnalysisSource = sanitize_key((string)wp_unslash($_POST['rsosesu_analysis_source'] ?? 'rendered'));
    if (!in_array($rsosesuSubmittedAnalysisSource, array('rendered', 'content'), true)) {
        $rsosesuSubmittedAnalysisSource = 'rendered';
    }
    $rsosesuOptions = get_option('rsosesu_options', array());
    $rsosesuOptions = is_array($rsosesuOptions) ? $rsosesuOptions : array();
    $rsosesuOptions['rsosesu_analysis_source'] = $rsosesuSubmittedAnalysisSource;
    update_option('rsosesu_options', $rsosesuOptions);
    \Raschgroup\SeoSuite\RemoteAnalysisAdapter::clearCachedResults();
    add_settings_error('rsosesu_analysis_source', 'saved', 'Crawler-Analysequelle wurde gespeichert.', 'success');
}

$rsosesuAnalysisSource = \Raschgroup\SeoSuite\Helper::getOption('analysis_source') === 'content' ? 'content' : 'rendered';

$rsosesuLicenseCredentials = \Raschgroup\SeoSuite\License::getInstance()->getLicenseCredentials();
$rsosesuHasCredentials = !empty($rsosesuLicenseCredentials);
$rsosesuEmail = $rsosesuHasCredentials ? ($rsosesuLicenseCredentials['email'] ?? '') : '';
$rsosesuOrderId = $rsosesuHasCredentials ? ($rsosesuLicenseCredentials['orderid'] ?? '') : '';

$rsosesuLicenseState = \Raschgroup\SeoSuite\License::getInstance()->getLicenseState();

$rsosesuLicenseStatus = (string)($rsosesuLicenseState['license_status'] ?? 'not activated');
$rsosesuLicenseExpiresAt = $rsosesuLicenseState['license_expires_at'] ?? null;
$rsosesuLicenseExpiresTimestamp = \Raschgroup\SeoSuite\License::parseUtcTimestamp($rsosesuLicenseExpiresAt);
$rsosesuIsLicenseExpired = !empty($rsosesuLicenseExpiresAt)
    && ($rsosesuLicenseExpiresTimestamp === null || $rsosesuLicenseExpiresTimestamp <= time());
if ($rsosesuLicenseStatus === 'active' && $rsosesuIsLicenseExpired) {
    $rsosesuLicenseStatus = 'expired';
}
$rsosesuIsLicenseActive = $rsosesuLicenseStatus === 'active';
$rsosesuStatusLabel = $rsosesuIsLicenseActive ? 'Active' : ucwords(str_replace(array('_', '-'), ' ', $rsosesuLicenseStatus));
$rsosesuStatusClass = $rsosesuIsLicenseActive ? 'is-active' : 'needs-activation';
$rsosesuDashboardUrl = 'https://dashboard.raschgroup.com';
?>

<div class="wrap rsosesu-license-page">
    <div class="rsosesu-license-page__heading">
        <div>
            <span class="rsosesu-onboarding__kicker">RSO access</span>
            <h1>License settings</h1>
            <p>Connect this WordPress installation to your RSO account to unlock the premium workspace.</p>
        </div>
        <div class="rsosesu-license-status-actions">
            <div class="rsosesu-license-status <?php echo esc_attr($rsosesuStatusClass); ?>" role="status">
                <span aria-hidden="true"></span>
                <div>
                    <small>License status</small>
                    <strong><?php echo esc_html($rsosesuStatusLabel); ?></strong>
                </div>
            </div>
            <?php if ($rsosesuHasCredentials) : ?>
                <form method="post" action="<?php echo esc_url(admin_url('admin.php?page=rsosesu_settings')); ?>">
                    <?php wp_nonce_field('rsosesu_refresh_license', 'rsosesu_license_refresh_nonce'); ?>
                    <button type="submit" name="rsosesu_license_refresh" value="1" class="rsosesu-license-refresh">
                        <span class="dashicons dashicons-update" aria-hidden="true"></span>
                        Refresh license status
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <?php settings_errors('rsosesu_license'); ?>
    <?php settings_errors('rsosesu_analysis_source'); ?>

    <div class="rsosesu-license-layout">
        <section class="rsosesu-license-card" aria-labelledby="rsosesu-license-form-title">
            <div class="rsosesu-license-card__header">
                <div class="rsosesu-license-card__icon" aria-hidden="true">
                    <span class="dashicons dashicons-lock"></span>
                </div>
                <div>
                    <h2 id="rsosesu-license-form-title"><?php echo $rsosesuIsLicenseActive ? 'Update license credentials' : 'Activate RSO Premium'; ?></h2>
                    <p>Your credentials are verified securely by the RSO license API.</p>
                </div>
            </div>

            <form class="rsosesu-license-form" action="<?php echo esc_url(admin_url('admin.php?page=rsosesu_settings')); ?>" method="post">
                <?php wp_nonce_field('rsosesu_save_license', 'rsosesu_license_nonce'); ?>

                <div class="rsosesu-field rsosesu-field--full">
                    <label for="rsosesu-license-token">License token</label>
                    <div class="rsosesu-secret-input">
                        <span class="dashicons dashicons-admin-network" aria-hidden="true"></span>
                        <input
                            id="rsosesu-license-token"
                            type="password"
                            name="app_token"
                            required
                            autocomplete="new-password"
                            spellcheck="false"
                            aria-describedby="rsosesu-token-help"
                            placeholder="Enter your personal license token"
                        >
                        <button type="button" class="rsosesu-secret-toggle" aria-controls="rsosesu-license-token" aria-pressed="false">
                            <span class="dashicons dashicons-visibility" aria-hidden="true"></span>
                            <span class="screen-reader-text">Show token</span>
                        </button>
                    </div>
                    <p id="rsosesu-token-help" class="rsosesu-field__help">The token is only used for activation and is never displayed again.</p>
                </div>

                <div class="rsosesu-field">
                    <label for="rsosesu-license-email">Account email</label>
                    <div class="rsosesu-input-with-icon">
                        <span class="dashicons dashicons-email-alt" aria-hidden="true"></span>
                        <input
                            id="rsosesu-license-email"
                            type="email"
                            name="app_email"
                            value="<?php echo esc_attr($rsosesuEmail); ?>"
                            required
                            autocomplete="email"
                            placeholder="name@example.com"
                        >
                    </div>
                    <p class="rsosesu-field__help">Use the email address connected to your order.</p>
                </div>

                <div class="rsosesu-field">
                    <label for="rsosesu-license-order">Order ID</label>
                    <div class="rsosesu-input-with-icon">
                        <span class="dashicons dashicons-cart" aria-hidden="true"></span>
                        <input
                            id="rsosesu-license-order"
                            type="text"
                            name="app_orderid"
                            value="<?php echo esc_attr($rsosesuOrderId); ?>"
                            required
                            autocomplete="off"
                            spellcheck="false"
                            placeholder="Enter your order ID"
                        >
                    </div>
                    <p class="rsosesu-field__help">You can find this next to the license in your dashboard.</p>
                </div>

                <div class="rsosesu-field rsosesu-field--full">
                    <label class="rsosesu-service-consent">
                        <input type="checkbox" name="rsosesu_service_consent" value="1" required>
                        <span>
                            <?php esc_html_e('I understand that activation credentials and, when I request an analysis, the selected website content are transmitted to the RSO service.', 'raschgroup-seo-suite'); ?>
                            <a href="<?php echo esc_url('https://raschgroup.com/datenschutz/'); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Privacy policy', 'raschgroup-seo-suite'); ?></a>
                            ·
                            <a href="<?php echo esc_url('https://raschgroup.com/agb/'); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Terms', 'raschgroup-seo-suite'); ?></a>
                        </span>
                    </label>
                </div>

                <div class="rsosesu-license-form__footer">
                    <div class="rsosesu-secure-note">
                        <span class="dashicons dashicons-shield-alt" aria-hidden="true"></span>
                        Signed activation request over HTTPS
                    </div>
                    <button type="submit" name="change" class="rsosesu-button rsosesu-button--primary">
                        <?php echo $rsosesuIsLicenseActive ? 'Verify and update' : 'Activate license'; ?>
                        <span aria-hidden="true">&rarr;</span>
                    </button>
                </div>
            </form>
        </section>

        <aside class="rsosesu-license-guide" aria-labelledby="rsosesu-license-guide-title">
            <span class="rsosesu-license-guide__eyebrow">Quick setup</span>
            <h2 id="rsosesu-license-guide-title">Where do I find these details?</h2>
            <ol>
                <li><span>1</span><div><strong>Sign in</strong><p>Open your RSO customer dashboard.</p></div></li>
                <li><span>2</span><div><strong>Select your order</strong><p>Copy the assigned token and order ID.</p></div></li>
                <li><span>3</span><div><strong>Activate here</strong><p>The premium interface becomes available immediately.</p></div></li>
            </ol>
            <a href="<?php echo esc_url($rsosesuDashboardUrl); ?>" target="_blank" rel="noopener noreferrer">
                Open customer dashboard <span aria-hidden="true">&nearr;</span>
            </a>
            <?php if ($rsosesuLicenseExpiresTimestamp !== null) : ?>
                <div class="rsosesu-license-guide__expiry">
                    <span>Current expiration</span>
                    <strong><?php echo esc_html(wp_date(get_option('date_format'), $rsosesuLicenseExpiresTimestamp)); ?></strong>
                </div>
            <?php endif; ?>
        </aside>
    </div>

    <section class="rsosesu-license-card rsosesu-analysis-source-card" aria-labelledby="rsosesu-analysis-source-title">
        <div class="rsosesu-license-card__header">
            <div class="rsosesu-license-card__icon" aria-hidden="true"><span class="dashicons dashicons-search"></span></div>
            <div>
                <h2 id="rsosesu-analysis-source-title">Page analysis source</h2>
                <p>Choose which content the crawler sends to RSO for analysis.</p>
            </div>
        </div>
        <form method="post" action="<?php echo esc_url(admin_url('admin.php?page=rsosesu_settings')); ?>">
            <?php wp_nonce_field('rsosesu_save_analysis_source', 'rsosesu_analysis_source_nonce'); ?>
            <div class="rsosesu-analysis-source-options">
                <label class="rsosesu-analysis-source-option">
                    <input type="radio" name="rsosesu_analysis_source" value="rendered" <?php checked($rsosesuAnalysisSource, 'rendered'); ?>>
                    <span><strong>Fetch the full page</strong><small>Analyzes the public HTML, including PHP-rendered custom blocks, template parts, and meta tags. Recommended.</small></span>
                </label>
                <label class="rsosesu-analysis-source-option">
                    <input type="radio" name="rsosesu_analysis_source" value="content" <?php checked($rsosesuAnalysisSource, 'content'); ?>>
                    <span><strong>Use post_content only</strong><small>Faster, but excludes block content generated dynamically by PHP and complete page templates.</small></span>
                </label>
            </div>
            <div class="rsosesu-license-form__footer">
                <span class="rsosesu-secure-note"><span class="dashicons dashicons-update" aria-hidden="true"></span>Saving resets the analysis cache.</span>
                <button class="rsosesu-button rsosesu-button--primary" type="submit" name="rsosesu_analysis_source_submit" value="1">Save analysis source <span aria-hidden="true">&rarr;</span></button>
            </div>
        </form>
    </section>

    <div id="react-app-settings"></div>
</div>
