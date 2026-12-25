<?php
defined('ABSPATH') || exit;

if (!current_user_can('manage_options')) {
    wp_die(esc_html__('You are not allowed to access Search Opportunities.', 'raschgroup-seo-suite'), 403);
}

$rsosesuSearchConsole = \Raschgroup\SeoSuite\SearchConsole::getInstance();
$rsosesuSearchOptimization = \Raschgroup\SeoSuite\SearchOpportunityOptimization::getInstance();
$rsosesuSearchSettings = $rsosesuSearchConsole->getSettings();
$rsosesuSearchState = $rsosesuSearchConsole->getState();
$rsosesuSearchNotice = $rsosesuSearchConsole->pullNotice();
$rsosesuOptimizationNotice = $rsosesuSearchOptimization->pullNotice();
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only lookup of a short-lived server-side review plan.
$rsosesuPlanToken = isset($_GET['plan']) ? preg_replace('/[^a-zA-Z0-9]/', '', (string)wp_unslash($_GET['plan'])) : '';
$rsosesuOptimizationPlan = $rsosesuPlanToken !== '' ? $rsosesuSearchOptimization->getPlan($rsosesuPlanToken) : null;
$rsosesuSearchProperties = $rsosesuSearchConsole->cachedProperties();
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only report filters; no state is changed.
$rsosesuSearchDays = isset($_GET['days']) ? absint($_GET['days']) : 28;
$rsosesuSearchDays = in_array($rsosesuSearchDays, array(28, 90), true) ? $rsosesuSearchDays : 28;
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only report pagination; no state is changed.
$rsosesuSearchPage = isset($_GET['paged']) ? max(1, absint($_GET['paged'])) : 1;
// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only report filters; no state is changed.
$rsosesuSearchFilters = array(
    'search' => isset($_GET['search']) ? sanitize_text_field(wp_unslash($_GET['search'])) : '',
    'clicks' => isset($_GET['clicks']) ? sanitize_key(wp_unslash($_GET['clicks'])) : 'all',
    'position' => isset($_GET['position']) ? sanitize_key(wp_unslash($_GET['position'])) : 'all',
    'min_impressions' => isset($_GET['min_impressions']) ? absint($_GET['min_impressions']) : 0,
    'sort' => isset($_GET['sort']) ? sanitize_key(wp_unslash($_GET['sort'])) : 'impressions',
);
// phpcs:enable WordPress.Security.NonceVerification.Recommended
$rsosesuSearchDashboard = $rsosesuSearchConsole->getDashboard($rsosesuSearchDays, $rsosesuSearchPage, 50, $rsosesuSearchFilters);
$rsosesuOptimizationHistories = array();
foreach ((array)($rsosesuSearchDashboard['opportunities'] ?? array()) as $rsosesuHistoryOpportunity) {
    $rsosesuHistoryPostId = url_to_postid((string)($rsosesuHistoryOpportunity['page_url'] ?? ''));
    if ($rsosesuHistoryPostId && !isset($rsosesuOptimizationHistories[$rsosesuHistoryPostId])) {
        $rsosesuPostHistory = $rsosesuSearchOptimization->getHistory($rsosesuHistoryPostId);
        if ($rsosesuPostHistory !== array()) {
            $rsosesuOptimizationHistories[$rsosesuHistoryPostId] = $rsosesuPostHistory;
        }
    }
}
$rsosesuSearchFilters = $rsosesuSearchDashboard['filters'] ?? $rsosesuSearchFilters;
$rsosesuSearchSummary = $rsosesuSearchDashboard['summary'];
$rsosesuSearchProperty = (string)$rsosesuSearchSettings['property'];
$rsosesuSearchEnabled = !empty($rsosesuSearchSettings['enabled']);
$rsosesuSearchHasCredentials = $rsosesuSearchConsole->hasCredentials();
$rsosesuSearchHasConsent = !empty($rsosesuSearchSettings['consent_at']);
$rsosesuSearchPropertyValid = $rsosesuSearchProperty !== '' && (str_starts_with($rsosesuSearchProperty, 'sc-domain:') || filter_var($rsosesuSearchProperty, FILTER_VALIDATE_URL));
$rsosesuSearchConfigured = $rsosesuSearchHasCredentials && $rsosesuSearchHasConsent && $rsosesuSearchPropertyValid;
$rsosesuSearchVerified = !empty($rsosesuSearchState['connection_verified_at']);
$rsosesuSearchStatusLabel = $rsosesuSearchEnabled
    ? 'Automatic sync active'
    : ($rsosesuSearchConfigured ? 'Manual sync ready' : ($rsosesuSearchVerified ? 'API verified' : 'Not connected'));
$rsosesuSearchLicenseState = \Raschgroup\SeoSuite\License::getInstance()->getLicenseState();
$rsosesuSearchLicenseExpiryValue = trim((string)($rsosesuSearchLicenseState['license_expires_at'] ?? ''));
$rsosesuSearchLicenseExpiry = \Raschgroup\SeoSuite\License::parseUtcTimestamp($rsosesuSearchLicenseExpiryValue);
$rsosesuSearchLicenseActive = ($rsosesuSearchLicenseState['license_status'] ?? '') === 'active'
    && ($rsosesuSearchLicenseExpiryValue === '' || ($rsosesuSearchLicenseExpiry !== null && $rsosesuSearchLicenseExpiry > time()));

$rsosesuSearchSelectedPropertyListed = false;
foreach ($rsosesuSearchProperties as $rsosesuProperty) {
    if (($rsosesuProperty['site_url'] ?? '') === $rsosesuSearchProperty) {
        $rsosesuSearchSelectedPropertyListed = true;
        break;
    }
}

$rsosesuSearchPageUrl = static function (int $page, int $days) use ($rsosesuSearchFilters) {
    return add_query_arg(
        array_merge(
            array('page' => 'rsosesu_search_opportunities', 'days' => $days, 'paged' => max(1, $page)),
            array_filter($rsosesuSearchFilters, static fn($value, $key) => !($value === '' || $value === 0 || ($key !== 'sort' && $value === 'all') || ($key === 'sort' && $value === 'impressions')), ARRAY_FILTER_USE_BOTH)
        ),
        admin_url('admin.php')
    );
};
?>

<div class="wrap rsosesu-search-opportunities">
    <header class="rsosesu-search-hero">
        <div>
            <span class="rsosesu-search-kicker">Google Search performance</span>
            <h1>Search Opportunities</h1>
            <p>Turn real queries, impressions, clicks and positions into prioritized SEO work.</p>
        </div>
        <div class="rsosesu-search-connection-status <?php echo $rsosesuSearchConfigured ? 'is-connected' : 'is-disconnected'; ?>">
            <span class="dashicons <?php echo $rsosesuSearchConfigured ? 'dashicons-yes-alt' : 'dashicons-warning'; ?>" aria-hidden="true"></span>
            <div>
                <small>Search Console</small>
                <strong><?php echo esc_html($rsosesuSearchStatusLabel); ?></strong>
            </div>
        </div>
    </header>

    <?php if ($rsosesuSearchNotice) : ?>
        <div class="notice inline notice-<?php echo esc_attr($rsosesuSearchNotice['type']); ?> is-dismissible rsosesu-search-notice">
            <p>
                <?php echo esc_html($rsosesuSearchNotice['message']); ?>
                <?php if (!empty($rsosesuSearchNotice['action_url'])) : ?>
                    <a class="rsosesu-search-notice__action" href="<?php echo esc_url($rsosesuSearchNotice['action_url']); ?>" target="_blank" rel="noopener noreferrer">
                        <?php echo esc_html($rsosesuSearchNotice['action_label'] ?? 'Open Google Cloud'); ?>
                    </a>
                <?php endif; ?>
            </p>
        </div>
    <?php endif; ?>

    <?php if ($rsosesuOptimizationNotice) : ?>
        <div class="notice inline notice-<?php echo esc_attr($rsosesuOptimizationNotice['type']); ?> is-dismissible rsosesu-search-notice"><p><?php echo esc_html($rsosesuOptimizationNotice['message']); ?></p></div>
    <?php endif; ?>

    <?php if ($rsosesuOptimizationPlan) :
        $rsosesuPlanChanges = is_array($rsosesuOptimizationPlan['changes'] ?? null) ? $rsosesuOptimizationPlan['changes'] : array();
        $rsosesuPlanIntent = is_array($rsosesuOptimizationPlan['intent'] ?? null) ? $rsosesuOptimizationPlan['intent'] : array();
        $rsosesuPlanSourceQueries = array_values(array_filter((array)($rsosesuOptimizationPlan['source_queries'] ?? array()), 'is_array'));
        $rsosesuPlanHasMetadataChanges = !empty($rsosesuPlanChanges['seo_title']['changed'])
            || !empty($rsosesuPlanChanges['meta_description']['changed'])
            || !empty($rsosesuPlanChanges['keywords']['changed']);
        $rsosesuSuggestionEngine = ($rsosesuOptimizationPlan['suggestion_engine'] ?? 'rules') === 'ai' ? 'ai' : 'rules';
        ?>
        <section class="rsosesu-optimization-plan" aria-labelledby="rsosesu-optimization-plan-title">
            <div class="rsosesu-optimization-plan__header">
                <div>
                    <span class="rsosesu-search-kicker">Licensed optimization plan</span>
                    <h2 id="rsosesu-optimization-plan-title"><?php echo esc_html((string)($rsosesuOptimizationPlan['page_title'] ?? 'Page optimization plan')); ?></h2>
                    <p class="rsosesu-optimization-plan__primary-query"><strong>Primary query:</strong> <?php echo esc_html((string)($rsosesuOptimizationPlan['query'] ?? '')); ?></p>
                    <p><?php echo esc_html((string)($rsosesuOptimizationPlan['summary'] ?? '')); ?></p>
                </div>
                <div class="rsosesu-optimization-plan__badges">
                    <span><?php echo $rsosesuSuggestionEngine === 'ai' ? 'AI generated' : 'Rule based'; ?></span>
                    <span><?php echo esc_html(ucfirst((string)($rsosesuPlanIntent['primary'] ?? 'informational'))); ?> intent</span>
                    <span><?php echo esc_html(ucfirst((string)($rsosesuOptimizationPlan['confidence'] ?? 'medium'))); ?> confidence</span>
                </div>
            </div>

            <?php if (!empty($rsosesuOptimizationPlan['ai_fallback'])) : ?>
                <?php $rsosesuAiFallbackMessage = sanitize_text_field((string)($rsosesuOptimizationPlan['ai_fallback']['message'] ?? '')); ?>
                <div class="notice inline notice-warning rsosesu-search-notice"><p><strong>AI suggestions are currently unavailable. Rule-based recommendations are shown instead.</strong><?php if ($rsosesuAiFallbackMessage !== '') : ?> <?php echo esc_html($rsosesuAiFallbackMessage); ?><?php endif; ?></p></div>
            <?php endif; ?>

            <?php if ($rsosesuSuggestionEngine === 'ai' || !empty($rsosesuOptimizationPlan['ai_fallback'])) : ?>
                <form class="rsosesu-ai-regenerate" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                    <input type="hidden" name="action" value="rsosesu_search_optimization_generate">
                    <input type="hidden" name="post_id" value="<?php echo esc_attr((string)absint($rsosesuOptimizationPlan['post_id'] ?? 0)); ?>">
                    <input type="hidden" name="page_url" value="<?php echo esc_attr((string)($rsosesuOptimizationPlan['url'] ?? '')); ?>">
                    <input type="hidden" name="days" value="<?php echo esc_attr((string)absint($rsosesuOptimizationPlan['report_days'] ?? 28)); ?>">
                    <input type="hidden" name="force_refresh" value="1">
                    <?php wp_nonce_field('rsosesu_search_optimization_generate'); ?>
                    <button class="button" type="submit"><span class="dashicons dashicons-update" aria-hidden="true"></span>Generate new variants</button>
                </form>
            <?php endif; ?>

            <?php if ($rsosesuPlanSourceQueries !== array()) : ?>
                <div class="rsosesu-optimization-query-portfolio">
                    <div>
                        <strong>Query portfolio</strong>
                        <span><?php echo esc_html((string)absint($rsosesuOptimizationPlan['source_query_count'] ?? count($rsosesuPlanSourceQueries))); ?> visible queries from the selected reporting period<?php if (absint($rsosesuOptimizationPlan['source_query_count'] ?? 0) > count($rsosesuPlanSourceQueries)) : ?>; strongest 12 shown<?php endif; ?></span>
                    </div>
                    <ul>
                        <?php foreach ($rsosesuPlanSourceQueries as $rsosesuPlanQuery) :
                            $rsosesuPlanQueryIsPrimary = mb_strtolower((string)($rsosesuPlanQuery['query'] ?? '')) === mb_strtolower((string)($rsosesuOptimizationPlan['query'] ?? ''));
                            ?>
                            <li class="<?php echo $rsosesuPlanQueryIsPrimary ? 'is-primary' : ''; ?>">
                                <strong><?php echo esc_html((string)($rsosesuPlanQuery['query'] ?? '')); ?></strong>
                                <span><?php echo esc_html(number_format_i18n((float)($rsosesuPlanQuery['impressions'] ?? 0), 0)); ?> impressions · position <?php echo esc_html(number_format_i18n((float)($rsosesuPlanQuery['position'] ?? 0), 1)); ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <div class="rsosesu-optimization-diagnostics">
                <?php foreach ((array)($rsosesuOptimizationPlan['diagnostics'] ?? array()) as $rsosesuDiagnostic) : ?>
                    <article class="is-<?php echo esc_attr(sanitize_key((string)($rsosesuDiagnostic['status'] ?? 'observe'))); ?>">
                        <strong><?php echo esc_html(ucwords(str_replace('_', ' ', (string)($rsosesuDiagnostic['key'] ?? 'Signal')))); ?></strong>
                        <span><?php echo esc_html((string)($rsosesuDiagnostic['value'] ?? '')); ?></span>
                        <p><?php echo esc_html((string)($rsosesuDiagnostic['message'] ?? '')); ?></p>
                    </article>
                <?php endforeach; ?>
            </div>

            <form class="rsosesu-optimization-review" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <input type="hidden" name="action" value="rsosesu_search_optimization_apply">
                <input type="hidden" name="plan_token" value="<?php echo esc_attr($rsosesuPlanToken); ?>">
                <?php wp_nonce_field('rsosesu_search_optimization_apply'); ?>

                <?php foreach (array(
                    'title' => array('field' => 'seo_title', 'label' => 'SEO title'),
                    'description' => array('field' => 'meta_description', 'label' => 'Meta description'),
                    'keywords' => array('field' => 'keywords', 'label' => 'Focus keywords'),
                ) as $rsosesuApplyName => $rsosesuFieldConfig) :
                    $rsosesuChange = is_array($rsosesuPlanChanges[$rsosesuFieldConfig['field']] ?? null) ? $rsosesuPlanChanges[$rsosesuFieldConfig['field']] : array();
                    $rsosesuChangeIsDifferent = !empty($rsosesuChange['changed']);
                    $rsosesuChoices = array_values(array_unique(array_filter(array_merge(array((string)($rsosesuChange['suggested'] ?? '')), (array)($rsosesuChange['alternatives'] ?? array())))));
                    $rsosesuDescriptionLengths = array();
                    if ($rsosesuApplyName === 'description') {
                        foreach (array('current', 'suggested') as $rsosesuDescriptionSide) {
                            $rsosesuDescriptionLengths[$rsosesuDescriptionSide] = mb_strlen((string)($rsosesuChange[$rsosesuDescriptionSide] ?? ''));
                        }
                    }
                    ?>
                    <article class="rsosesu-optimization-change <?php echo $rsosesuChangeIsDifferent ? 'has-change' : 'is-unchanged'; ?>">
                        <label>
                            <input type="checkbox" name="apply_<?php echo esc_attr($rsosesuApplyName); ?>" value="1" <?php checked($rsosesuChangeIsDifferent); ?> <?php disabled(!$rsosesuChangeIsDifferent); ?>>
                            <strong>Apply <?php echo esc_html($rsosesuFieldConfig['label']); ?></strong>
                            <?php if (!$rsosesuChangeIsDifferent) : ?><span class="rsosesu-optimization-change__status">No change needed</span><?php endif; ?>
                        </label>
                        <div class="rsosesu-optimization-change__values">
                            <div><small>Current</small><p><?php echo esc_html((string)($rsosesuChange['current'] ?? 'Not set')); ?></p><?php if (isset($rsosesuDescriptionLengths['current'])) : ?><small class="rsosesu-description-assessment"><?php echo esc_html($rsosesuDescriptionLengths['current'] . ' characters'); ?></small><?php endif; ?></div>
                            <div><small>Proposed</small><p><?php echo esc_html((string)($rsosesuChange['suggested'] ?? '') ?: 'No reliable suggestion available'); ?></p><?php if (isset($rsosesuDescriptionLengths['suggested'])) : ?><small class="rsosesu-description-assessment"><?php echo esc_html($rsosesuDescriptionLengths['suggested'] . ' characters'); ?></small><?php endif; ?>
                                <?php if (count($rsosesuChoices) > 1) : ?><label class="rsosesu-variant-select">Choose variant<select name="selected_<?php echo esc_attr($rsosesuApplyName); ?>"><?php foreach ($rsosesuChoices as $rsosesuChoice) : ?><option value="<?php echo esc_attr($rsosesuChoice); ?>"><?php echo esc_html($rsosesuChoice); ?></option><?php endforeach; ?></select></label><?php else : ?><input type="hidden" name="selected_<?php echo esc_attr($rsosesuApplyName); ?>" value="<?php echo esc_attr((string)($rsosesuChange['suggested'] ?? '')); ?>"><?php endif; ?>
                            </div>
                        </div>
                        <p class="rsosesu-optimization-change__reason"><?php echo esc_html((string)($rsosesuChange['reason'] ?? '')); ?></p>
                    </article>
                <?php endforeach; ?>

                <?php if (!empty($rsosesuPlanChanges['content_sections'])) : ?>
                    <div class="rsosesu-optimization-sections">
                        <h3>Recommended content work</h3>
                        <p>These structural recommendations remain review-only and are not inserted automatically.</p>
                        <ol>
                            <?php foreach ((array)$rsosesuPlanChanges['content_sections'] as $rsosesuSection) : ?>
                                <li><strong><?php echo esc_html((string)($rsosesuSection['heading'] ?? 'Section')); ?></strong><span><?php echo esc_html((string)($rsosesuSection['purpose'] ?? '')); ?></span></li>
                            <?php endforeach; ?>
                        </ol>
                    </div>
                <?php endif; ?>

                <div class="rsosesu-optimization-review__actions">
                    <?php if (!empty($rsosesuOptimizationPlan['edit_url'])) : ?><a class="button" href="<?php echo esc_url($rsosesuOptimizationPlan['edit_url']); ?>"><span class="dashicons dashicons-edit" aria-hidden="true"></span>Open editor</a><?php endif; ?>
                    <button type="submit" class="button button-primary" <?php disabled(!$rsosesuPlanHasMetadataChanges); ?>><?php echo $rsosesuPlanHasMetadataChanges ? 'Apply selected metadata' : 'Metadata already aligned'; ?></button>
                </div>
                <p class="rsosesu-optimization-review__note">The page is checked again before saving. If an editor changed it after this plan was created, the update is stopped.</p>
            </form>
        </section>
    <?php endif; ?>

    <?php if (!$rsosesuSearchHasCredentials) : ?>
        <div class="notice inline notice-warning rsosesu-search-notice"><p>
            Add the Google service-account JSON under
            <a href="<?php echo esc_url(admin_url('admin.php?page=rsosesu_settings#nav-indexing')); ?>">Settings → Indexing</a>
            before connecting Search Console.
        </p></div>
    <?php endif; ?>

    <?php if ($rsosesuSearchVerified && !$rsosesuSearchConfigured) : ?>
        <div class="notice inline notice-info rsosesu-search-notice"><p>
            The Google API connection was verified. Select the authorization checkbox and save the connection to enable manual synchronization. Automatic daily synchronization is optional.
        </p></div>
    <?php endif; ?>

    <section class="rsosesu-search-setup" aria-labelledby="rsosesu-search-setup-title">
        <div class="rsosesu-search-section-heading">
            <div>
                <span class="dashicons dashicons-google" aria-hidden="true"></span>
                <div>
                    <h2 id="rsosesu-search-setup-title">Google connection</h2>
                    <p>The plugin reads performance data directly from Google and stores it locally.</p>
                </div>
            </div>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <input type="hidden" name="action" value="rsosesu_search_console_test">
                <?php wp_nonce_field('rsosesu_search_console_test'); ?>
                <button type="submit" class="button button-secondary" <?php disabled(!$rsosesuSearchHasCredentials); ?>>
                    Test connection and load properties
                </button>
            </form>
        </div>

        <form class="rsosesu-search-settings-form" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <input type="hidden" name="action" value="rsosesu_search_console_save">
            <?php wp_nonce_field('rsosesu_search_console_save'); ?>

            <label class="rsosesu-search-field">
                <span>Search Console property</span>
                <?php if ($rsosesuSearchProperties) : ?>
                    <select name="property" required>
                        <?php if ($rsosesuSearchProperty !== '' && !$rsosesuSearchSelectedPropertyListed) : ?>
                            <option value="<?php echo esc_attr($rsosesuSearchProperty); ?>" selected><?php echo esc_html($rsosesuSearchProperty); ?></option>
                        <?php endif; ?>
                        <?php foreach ($rsosesuSearchProperties as $rsosesuProperty) : ?>
                            <option value="<?php echo esc_attr($rsosesuProperty['site_url']); ?>" <?php selected($rsosesuSearchProperty, $rsosesuProperty['site_url']); ?>>
                                <?php echo esc_html($rsosesuProperty['site_url']); ?> (<?php echo esc_html($rsosesuProperty['permission']); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                <?php else : ?>
                    <input type="text" name="property" value="<?php echo esc_attr($rsosesuSearchProperty); ?>" placeholder="sc-domain:example.com" required>
                <?php endif; ?>
                <small>Use “Test connection” to retrieve properties available to the service account.</small>
            </label>

            <label class="rsosesu-search-field">
                <span>Search type</span>
                <select name="search_type">
                    <?php foreach (array('web' => 'Web', 'image' => 'Images', 'video' => 'Video', 'news' => 'News') as $rsosesuType => $rsosesuLabel) : ?>
                        <option value="<?php echo esc_attr($rsosesuType); ?>" <?php selected($rsosesuSearchSettings['search_type'], $rsosesuType); ?>><?php echo esc_html($rsosesuLabel); ?></option>
                    <?php endforeach; ?>
                </select>
                <small>Each search type has separate Search Console metrics.</small>
            </label>

            <label class="rsosesu-search-toggle">
                <input type="checkbox" name="enabled" value="1" <?php checked($rsosesuSearchEnabled); ?>>
                <span>
                    <strong>Enable automatic synchronization</strong>
                    <small>Finalized data is refreshed once per day.</small>
                </span>
            </label>

            <label class="rsosesu-search-consent">
                <input type="checkbox" name="google_consent" value="1" <?php checked($rsosesuSearchHasConsent); ?>>
                <span>I authorize this site to request query, page, click, impression and position data directly from the Google Search Console API.</span>
            </label>

            <div class="rsosesu-search-form-actions">
                <button type="submit" class="button button-primary" <?php disabled(!$rsosesuSearchHasCredentials); ?>>Save connection</button>
            </div>
        </form>
    </section>

    <section class="rsosesu-search-sync-bar" aria-label="Synchronization status">
        <div>
            <span class="dashicons dashicons-update" aria-hidden="true"></span>
            <p>
                <strong>Last successful synchronization:</strong>
                <?php echo !empty($rsosesuSearchState['last_success_at'])
                    ? esc_html(mysql2date(get_option('date_format') . ' ' . get_option('time_format'), (string)$rsosesuSearchState['last_success_at'], true))
                    : 'Not synchronized yet'; ?>
                <?php if (!empty($rsosesuSearchState['last_rows'])) : ?>
                    <small><?php echo esc_html(number_format_i18n((int)$rsosesuSearchState['last_rows'])); ?> rows processed</small>
                <?php endif; ?>
            </p>
        </div>
        <div class="rsosesu-search-sync-actions">
            <?php if ($rsosesuSearchConfigured) : ?>
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                    <input type="hidden" name="action" value="rsosesu_search_console_sync">
                    <?php wp_nonce_field('rsosesu_search_console_sync'); ?>
                    <button type="submit" class="button button-primary">Synchronize 180 days</button>
                </form>
                <?php if ($rsosesuSearchEnabled) : ?>
                    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                        <input type="hidden" name="action" value="rsosesu_search_console_disconnect">
                        <?php wp_nonce_field('rsosesu_search_console_disconnect'); ?>
                        <button type="submit" class="button button-link-delete">Disable automatic synchronization</button>
                    </form>
                <?php endif; ?>
            <?php endif; ?>
            <?php if ((int)$rsosesuSearchDashboard['total'] > 0) : ?>
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                    <input type="hidden" name="action" value="rsosesu_search_console_clear">
                    <?php wp_nonce_field('rsosesu_search_console_clear'); ?>
                    <button type="submit" class="button button-link-delete">Delete local report data</button>
                </form>
            <?php endif; ?>
        </div>
    </section>

    <?php if (!empty($rsosesuSearchState['last_error'])) : ?>
        <div class="notice inline notice-error rsosesu-search-notice"><p><strong>Last synchronization error:</strong> <?php echo esc_html($rsosesuSearchState['last_error']); ?></p></div>
    <?php endif; ?>

    <form class="rsosesu-search-filters" method="get" action="<?php echo esc_url(admin_url('admin.php')); ?>">
        <input type="hidden" name="page" value="rsosesu_search_opportunities">
        <input type="hidden" name="days" value="<?php echo esc_attr((string)$rsosesuSearchDays); ?>">

        <label class="rsosesu-search-filter rsosesu-search-filter--text">
            <span>Query or target URL</span>
            <input type="search" name="search" value="<?php echo esc_attr((string)$rsosesuSearchFilters['search']); ?>" placeholder="Search query or URL">
        </label>

        <label class="rsosesu-search-filter">
            <span>Clicks</span>
            <select name="clicks">
                <option value="all" <?php selected($rsosesuSearchFilters['clicks'], 'all'); ?>>All</option>
                <option value="zero" <?php selected($rsosesuSearchFilters['clicks'], 'zero'); ?>>No clicks</option>
                <option value="clicked" <?php selected($rsosesuSearchFilters['clicks'], 'clicked'); ?>>With clicks</option>
            </select>
        </label>

        <label class="rsosesu-search-filter">
            <span>Google position</span>
            <select name="position">
                <option value="all" <?php selected($rsosesuSearchFilters['position'], 'all'); ?>>All positions</option>
                <option value="top10" <?php selected($rsosesuSearchFilters['position'], 'top10'); ?>>1–10</option>
                <option value="11-20" <?php selected($rsosesuSearchFilters['position'], '11-20'); ?>>11–20</option>
                <option value="21-50" <?php selected($rsosesuSearchFilters['position'], '21-50'); ?>>21–50</option>
                <option value="over50" <?php selected($rsosesuSearchFilters['position'], 'over50'); ?>>Over 50</option>
            </select>
        </label>

        <label class="rsosesu-search-filter">
            <span>Minimum impressions</span>
            <input type="number" name="min_impressions" min="0" step="1" value="<?php echo esc_attr((string)$rsosesuSearchFilters['min_impressions']); ?>">
        </label>

        <label class="rsosesu-search-filter">
            <span>Sort by</span>
            <select name="sort">
                <option value="impressions" <?php selected($rsosesuSearchFilters['sort'], 'impressions'); ?>>Most impressions</option>
                <option value="clicks" <?php selected($rsosesuSearchFilters['sort'], 'clicks'); ?>>Most clicks</option>
                <option value="position" <?php selected($rsosesuSearchFilters['sort'], 'position'); ?>>Best position</option>
                <option value="query" <?php selected($rsosesuSearchFilters['sort'], 'query'); ?>>Query A–Z</option>
            </select>
        </label>

        <div class="rsosesu-search-filter-actions">
            <button type="submit" class="button button-primary">Apply filters</button>
            <a class="button" href="<?php echo esc_url(add_query_arg(array('page' => 'rsosesu_search_opportunities', 'days' => $rsosesuSearchDays), admin_url('admin.php'))); ?>">Reset</a>
        </div>
    </form>

    <div class="rsosesu-search-toolbar">
        <div>
            <h2>Opportunity overview</h2>
            <?php if ($rsosesuSearchDashboard['start_date']) : ?>
                <p><?php echo esc_html($rsosesuSearchDashboard['start_date']); ?> – <?php echo esc_html($rsosesuSearchDashboard['end_date']); ?></p>
            <?php endif; ?>
        </div>
        <div class="rsosesu-search-periods" aria-label="Report period">
            <a class="<?php echo $rsosesuSearchDays === 28 ? 'is-active' : ''; ?>" href="<?php echo esc_url($rsosesuSearchPageUrl(1, 28)); ?>">28 days</a>
            <a class="<?php echo $rsosesuSearchDays === 90 ? 'is-active' : ''; ?>" href="<?php echo esc_url($rsosesuSearchPageUrl(1, 90)); ?>">90 days</a>
        </div>
    </div>

    <div class="rsosesu-search-metrics">
        <article><span class="dashicons dashicons-visibility" aria-hidden="true"></span><div><small>Impressions</small><strong><?php echo esc_html(number_format_i18n((float)($rsosesuSearchSummary['impressions'] ?? 0), 0)); ?></strong></div></article>
        <article title="Property-level clicks reported by Google Search Console. Google may hide individual query rows for privacy."><span class="dashicons dashicons-external" aria-hidden="true"></span><div><small>Clicks</small><strong><?php echo esc_html(number_format_i18n((float)($rsosesuSearchSummary['clicks'] ?? 0), 0)); ?></strong><?php if ((float)($rsosesuSearchSummary['unattributed_clicks'] ?? 0) > 0) : ?><span class="rsosesu-search-metric-note"><?php echo esc_html(number_format_i18n((float)($rsosesuSearchSummary['visible_query_clicks'] ?? 0), 0)); ?> attributed to visible queries</span><?php endif; ?></div></article>
        <article><span class="dashicons dashicons-search" aria-hidden="true"></span><div><small>Query topics</small><strong><?php echo esc_html(number_format_i18n((int)($rsosesuSearchSummary['query_clusters'] ?? 0))); ?></strong></div></article>
        <article><span class="dashicons dashicons-chart-line" aria-hidden="true"></span><div><small>Zero-click signals</small><strong><?php echo esc_html(number_format_i18n((int)($rsosesuSearchSummary['zero_click_opportunities'] ?? 0))); ?></strong></div></article>
    </div>

    <section class="rsosesu-search-results" aria-labelledby="rsosesu-search-results-title">
        <div class="rsosesu-search-results__header">
            <div>
                <h2 id="rsosesu-search-results-title">Prioritized queries</h2>
                <p>Similar punctuation variants are grouped. Low-volume queries remain in observation until the signal is reliable.</p>
            </div>
            <div class="rsosesu-search-results__meta">
                <span><?php echo esc_html(number_format_i18n((int)$rsosesuSearchDashboard['total'])); ?> query/page combinations</span>
                <button type="button" class="rsosesu-score-guide-trigger" data-rsosesu-score-guide-open aria-haspopup="dialog" aria-controls="rsosesu-score-guide-dialog">
                    <span class="dashicons dashicons-info-outline" aria-hidden="true"></span>
                    Score guide
                </button>
            </div>
        </div>

        <dialog id="rsosesu-score-guide-dialog" class="rsosesu-score-guide-dialog" aria-labelledby="rsosesu-score-guide-title">
            <div class="rsosesu-score-guide-dialog__panel">
                <header>
                    <div>
                        <span class="rsosesu-score-guide-dialog__kicker">Search opportunity</span>
                        <h2 id="rsosesu-score-guide-title">How the priority score works</h2>
                    </div>
                    <button type="button" class="rsosesu-score-guide-dialog__close" data-rsosesu-score-guide-close aria-label="Close score guide">
                        <span class="dashicons dashicons-no-alt" aria-hidden="true"></span>
                    </button>
                </header>
                <div class="rsosesu-score-guide-dialog__body">
                    <strong>Optimization priority, not SEO quality</strong>
                    <p>A higher score identifies a stronger opportunity to improve the selected query and page combination.</p>
                    <ul>
                        <li><b>40%</b><span>Impressions</span></li>
                        <li><b>30%</b><span>Ranking position</span></li>
                        <li><b>20%</b><span>Gap from the expected click-through rate</span></li>
                        <li><b>10%</b><span>Impression trend</span></li>
                    </ul>
                    <p>Queries below 5 impressions are capped at 20; queries below 20 impressions are capped at 49.</p>
                    <p>A successful optimization can lower the score after new Search Console data is synchronized.</p>
                    <h3>Table columns</h3>
                    <dl class="rsosesu-score-guide-dialog__columns">
                        <div><dt>Query and target page</dt><dd>The Google search query and the page that appeared for it.</dd></div>
                        <div><dt>Clicks</dt><dd>Visits from this query during the selected reporting period.</dd></div>
                        <div><dt>Impressions</dt><dd>How often the page appeared for the query. <b>Previous</b> shows the immediately preceding period of the same length.</dd></div>
                        <div><dt>CTR</dt><dd>The percentage of impressions that resulted in a click.</dd></div>
                        <div><dt>Position</dt><dd>The page's average Google ranking position for the query.</dd></div>
                        <div><dt>Priority score</dt><dd>The optimization opportunity calculated from impressions, position, CTR gap and trend.</dd></div>
                        <div><dt>Assessment</dt><dd>The current opportunity category and the recommended next action.</dd></div>
                        <div><dt>Optimization</dt><dd>Creates a licensed, reviewable metadata and content recommendation plan.</dd></div>
                    </dl>
                </div>
                <footer>
                    <button type="button" class="button button-primary" data-rsosesu-score-guide-close>Close</button>
                </footer>
            </div>
        </dialog>

        <?php if (!$rsosesuSearchDashboard['opportunities']) : ?>
            <div class="rsosesu-search-empty">
                <span class="dashicons dashicons-chart-area" aria-hidden="true"></span>
                <h3>No Search Console data available yet</h3>
                <p>Connect a property and run the first synchronization. The first report compares the most recent 28 days with the previous period.</p>
            </div>
        <?php else : ?>
            <div class="rsosesu-search-table-wrap">
                <table class="widefat striped rsosesu-search-table">
                    <thead><tr>
                        <th>Query and target page</th>
                        <th>Clicks</th>
                        <th>Impressions</th>
                        <th>CTR</th>
                        <th>Position</th>
                        <th>Priority score</th>
                        <th>Assessment</th>
                        <th>Optimization</th>
                    </tr></thead>
                    <tbody>
                    <?php $rsosesuRenderedPagePlans = array(); ?>
                    <?php foreach ($rsosesuSearchDashboard['opportunities'] as $rsosesuOpportunity) :
                        $rsosesuPostId = url_to_postid($rsosesuOpportunity['page_url']);
                        $rsosesuEditLink = $rsosesuPostId ? get_edit_post_link($rsosesuPostId, 'raw') : '';
                        $rsosesuPagePlanKey = $rsosesuPostId ? 'post-' . $rsosesuPostId : 'url-' . hash('sha256', (string)$rsosesuOpportunity['page_url']);
                        $rsosesuShowPagePlanAction = !isset($rsosesuRenderedPagePlans[$rsosesuPagePlanKey]);
                        $rsosesuRenderedPagePlans[$rsosesuPagePlanKey] = true;
                        ?>
                        <tr>
                            <td class="rsosesu-search-query-cell">
                                <strong><?php echo esc_html($rsosesuOpportunity['query']); ?></strong>
                                <a href="<?php echo esc_url($rsosesuOpportunity['page_url']); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html($rsosesuOpportunity['page_url']); ?></a>
                                <?php if ($rsosesuEditLink) : ?><a class="rsosesu-search-edit-link" href="<?php echo esc_url($rsosesuEditLink); ?>">Edit page</a><?php endif; ?>
                            </td>
                            <td><?php echo esc_html(number_format_i18n($rsosesuOpportunity['clicks'], 0)); ?></td>
                            <td>
                                <?php echo esc_html(number_format_i18n($rsosesuOpportunity['impressions'], 0)); ?>
                                <?php if ($rsosesuOpportunity['previous_impressions'] > 0) : ?>
                                    <small class="rsosesu-search-previous">previous: <?php echo esc_html(number_format_i18n($rsosesuOpportunity['previous_impressions'], 0)); ?></small>
                                <?php endif; ?>
                            </td>
                            <td><?php echo esc_html(number_format_i18n($rsosesuOpportunity['ctr'] * 100, 1)); ?>%</td>
                            <td><?php echo esc_html(number_format_i18n($rsosesuOpportunity['position'], 1)); ?></td>
                            <td><span class="rsosesu-search-score"><?php echo esc_html((string)$rsosesuOpportunity['score']); ?></span></td>
                            <td class="rsosesu-search-assessment">
                                <span class="rsosesu-search-status status-<?php echo esc_attr($rsosesuOpportunity['status']); ?>"><?php echo esc_html($rsosesuOpportunity['label']); ?></span>
                                <p><?php echo esc_html($rsosesuOpportunity['recommendation']); ?></p>
                            </td>
                            <td class="rsosesu-search-optimize">
                                <div class="rsosesu-search-optimize__actions">
                                    <?php if (!$rsosesuShowPagePlanAction) : ?>
                                        <small>Included in this page plan.</small>
                                    <?php elseif (!$rsosesuSearchLicenseActive) : ?>
                                        <a class="button button-secondary" href="<?php echo esc_url(admin_url('admin.php?page=rsosesu_settings')); ?>">Activate license</a>
                                    <?php elseif (!$rsosesuPostId) : ?>
                                        <small>Automatic application is available for local WordPress posts and pages.</small>
                                    <?php else : ?>
                                        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                                            <input type="hidden" name="action" value="rsosesu_search_optimization_generate">
                                            <input type="hidden" name="post_id" value="<?php echo esc_attr((string)$rsosesuPostId); ?>">
                                            <input type="hidden" name="page_url" value="<?php echo esc_url($rsosesuOpportunity['page_url']); ?>">
                                            <input type="hidden" name="days" value="<?php echo esc_attr((string)$rsosesuSearchDays); ?>">
                                            <?php wp_nonce_field('rsosesu_search_optimization_generate'); ?>
                                            <button type="submit" class="button button-primary">Create page optimization plan</button>
                                        </form>
                                    <?php endif; ?>
                                    <?php if ($rsosesuShowPagePlanAction && $rsosesuPostId && !empty($rsosesuOptimizationHistories[$rsosesuPostId])) : ?>
                                        <button type="button" class="button rsosesu-history-trigger" data-rsosesu-history-open="rsosesu-history-<?php echo esc_attr((string)$rsosesuPostId); ?>" aria-haspopup="dialog">
                                            <span class="dashicons dashicons-backup" aria-hidden="true"></span>
                                            History (<?php echo esc_html((string)count($rsosesuOptimizationHistories[$rsosesuPostId])); ?>)
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($rsosesuSearchDashboard['pages'] > 1) : ?>
                <nav class="rsosesu-search-pagination" aria-label="Opportunity pages">
                    <?php if ($rsosesuSearchDashboard['page'] > 1) : ?><a class="button" href="<?php echo esc_url($rsosesuSearchPageUrl($rsosesuSearchDashboard['page'] - 1, $rsosesuSearchDays)); ?>"><span class="dashicons dashicons-arrow-left-alt2" aria-hidden="true"></span>Previous</a><?php endif; ?>
                    <span>Page <?php echo esc_html((string)$rsosesuSearchDashboard['page']); ?> of <?php echo esc_html((string)$rsosesuSearchDashboard['pages']); ?></span>
                    <?php if ($rsosesuSearchDashboard['page'] < $rsosesuSearchDashboard['pages']) : ?><a class="button" href="<?php echo esc_url($rsosesuSearchPageUrl($rsosesuSearchDashboard['page'] + 1, $rsosesuSearchDays)); ?>">Next<span class="dashicons dashicons-arrow-right-alt2" aria-hidden="true"></span></a><?php endif; ?>
                </nav>
            <?php endif; ?>
        <?php endif; ?>

        <?php foreach ($rsosesuOptimizationHistories as $rsosesuHistoryPostId => $rsosesuHistoryEntries) : ?>
            <dialog id="rsosesu-history-<?php echo esc_attr((string)$rsosesuHistoryPostId); ?>" class="rsosesu-score-guide-dialog rsosesu-history-dialog" aria-labelledby="rsosesu-history-title-<?php echo esc_attr((string)$rsosesuHistoryPostId); ?>">
                <div class="rsosesu-score-guide-dialog__panel">
                    <header>
                        <div>
                            <span class="rsosesu-score-guide-dialog__kicker">Metadata history</span>
                            <h2 id="rsosesu-history-title-<?php echo esc_attr((string)$rsosesuHistoryPostId); ?>"><?php echo esc_html(get_the_title($rsosesuHistoryPostId)); ?></h2>
                        </div>
                        <button type="button" class="rsosesu-score-guide-dialog__close" data-rsosesu-history-close aria-label="Close history"><span class="dashicons dashicons-no-alt" aria-hidden="true"></span></button>
                    </header>
                    <div class="rsosesu-score-guide-dialog__body rsosesu-history-dialog__body">
                        <?php foreach ($rsosesuHistoryEntries as $rsosesuHistoryEntry) :
                            $rsosesuHistoryUser = !empty($rsosesuHistoryEntry['user_id']) ? get_userdata((int)$rsosesuHistoryEntry['user_id']) : false;
                            $rsosesuHistoryAction = ($rsosesuHistoryEntry['action'] ?? 'apply') === 'undo' ? 'Undo' : 'Applied';
                            $rsosesuHistoryChanges = array();
                            foreach (array('title' => 'SEO title', 'description' => 'Meta description', 'keywords' => 'Focus keywords') as $rsosesuHistoryField => $rsosesuHistoryLabel) {
                                $rsosesuHistoryBefore = (string)($rsosesuHistoryEntry['before'][$rsosesuHistoryField] ?? '');
                                $rsosesuHistoryAfter = (string)($rsosesuHistoryEntry['after'][$rsosesuHistoryField] ?? '');
                                if ($rsosesuHistoryBefore !== $rsosesuHistoryAfter) {
                                    $rsosesuHistoryChanges[$rsosesuHistoryLabel] = array($rsosesuHistoryBefore, $rsosesuHistoryAfter);
                                }
                            }
                            ?>
                            <article class="rsosesu-history-entry is-<?php echo esc_attr(strtolower($rsosesuHistoryAction)); ?>">
                                <div class="rsosesu-history-entry__heading">
                                    <div><span><?php echo esc_html($rsosesuHistoryAction); ?></span><strong><?php echo esc_html((string)($rsosesuHistoryEntry['query'] ?? 'Metadata optimization')); ?></strong></div>
                                    <small><?php echo esc_html(mysql2date(get_option('date_format') . ' ' . get_option('time_format'), (string)($rsosesuHistoryEntry['applied_at'] ?? ''), true)); ?><?php echo $rsosesuHistoryUser ? ' · ' . esc_html($rsosesuHistoryUser->display_name) : ''; ?></small>
                                </div>
                                <?php if ($rsosesuHistoryChanges === array()) : ?>
                                    <p>No metadata value differences were recorded.</p>
                                <?php else : ?>
                                    <?php foreach ($rsosesuHistoryChanges as $rsosesuHistoryLabel => $rsosesuHistoryValues) : ?>
                                        <section class="rsosesu-history-change">
                                            <h3><?php echo esc_html($rsosesuHistoryLabel); ?></h3>
                                            <div><small>Before</small><p><?php echo esc_html($rsosesuHistoryValues[0] !== '' ? $rsosesuHistoryValues[0] : 'Not set'); ?></p></div>
                                            <div><small>After</small><p><?php echo esc_html($rsosesuHistoryValues[1] !== '' ? $rsosesuHistoryValues[1] : 'Not set'); ?></p></div>
                                        </section>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                                <?php if (!empty($rsosesuHistoryEntry['can_undo'])) : ?>
                                    <form class="rsosesu-history-entry__undo" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                                        <input type="hidden" name="action" value="rsosesu_search_optimization_undo">
                                        <input type="hidden" name="post_id" value="<?php echo esc_attr((string)$rsosesuHistoryPostId); ?>">
                                        <input type="hidden" name="history_token" value="<?php echo esc_attr((string)$rsosesuHistoryEntry['history_token']); ?>">
                                        <?php wp_nonce_field('rsosesu_search_optimization_undo'); ?>
                                        <button type="submit" class="button button-secondary">Undo latest change</button>
                                    </form>
                                <?php endif; ?>
                            </article>
                        <?php endforeach; ?>
                    </div>
                    <footer><button type="button" class="button button-primary" data-rsosesu-history-close>Close</button></footer>
                </div>
            </dialog>
        <?php endforeach; ?>
    </section>

    <section class="rsosesu-search-premium <?php echo $rsosesuSearchLicenseActive ? 'is-active' : ''; ?>">
        <span class="dashicons dashicons-superhero-alt" aria-hidden="true"></span>
        <div>
            <small>Licensed optimization workflow</small>
            <h2><?php echo $rsosesuSearchLicenseActive ? 'Premium analysis is available' : 'Turn assessments into prepared changes'; ?></h2>
            <p>The licensed workflow analyzes the selected target page, prepares metadata and content recommendations, and keeps every change reviewable before publication.</p>
        </div>
        <a class="button <?php echo $rsosesuSearchLicenseActive ? 'button-primary' : 'button-secondary'; ?>" href="<?php echo esc_url(admin_url('admin.php?page=' . ($rsosesuSearchLicenseActive ? 'rsosesu_premium_analysis' : 'rsosesu_settings'))); ?>">
            <span class="dashicons <?php echo $rsosesuSearchLicenseActive ? 'dashicons-chart-area' : 'dashicons-admin-network'; ?>" aria-hidden="true"></span>
            <?php echo $rsosesuSearchLicenseActive ? 'Open Analysis Service' : 'View license settings'; ?>
        </a>
    </section>
</div>
