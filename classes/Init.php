<?php

namespace Raschgroup\SeoSuite;

use Raschgroup\SeoSuite\Helper;
use Raschgroup\SeoSuite\Caching;
use Raschgroup\SeoSuite\Cronjob;
use Raschgroup\SeoSuite\MetaBox;
use Raschgroup\SeoSuite\Sitemap;
use Raschgroup\SeoSuite\PostActions;
use Raschgroup\SeoSuite\pdf\PdfGenerator;
use Raschgroup\SeoSuite\xml\XmlGenerator;



class Init
{


    private static ?init $instance = null;

    public static function get_instance(): init
    {
        if (null == static::$instance) {
            static::$instance = new static();
        }
        return static::$instance;
    }

    public function __construct()
    {

        $envFile = RSOSESU_PLUGIN_DIR . '.env';
        if (is_readable($envFile)) {
            $environment = parse_ini_file($envFile, false, INI_SCANNER_RAW);
            if (is_array($environment) && isset($environment['RSOSESU_APPS_SERVER'])) {
                $_ENV['RSOSESU_APPS_SERVER'] = sanitize_text_field((string)$environment['RSOSESU_APPS_SERVER']);
            }
        }

        new Cronjob();
        new Sitemap();
        new Caching();
        new PdfGenerator();
        new XmlGenerator();
        new Helper();
        new CategorySeo();
        new ArchiveSeo();
        // SEO evaluation is a licensed RSO API service. The adapter retains
        // only WordPress lookup, cache and legacy report compatibility.
        new RemoteAnalysisAdapter();
        new ActivationStateCallback();
        License::getInstance();
        AiSuggestions::getInstance();
        SearchConsole::getInstance();
        SearchOpportunityOptimization::getInstance();
        new ImageSeoAudit();
        new ReportDownload();
        MetaBox::sanitizeStoredPublishers();

       

        AdminPages::get_instance();
        Redirects::get_instance();
        RobotsTxt::get_instance();

        PostActions::get_instance();

        $api = new Api();
        $api->registerEndpoints();

        $deactivate_wp_sitemap = Helper::getOption('disable_wp_sitemap');
        if ($deactivate_wp_sitemap) {
            add_filter('wp_sitemaps_enabled', '__return_false');
        }
        if (Helper::getOption('enable_schema')) {
            add_filter('wpseo_json_ld_output', '__return_false');
        }


        add_action('admin_enqueue_scripts', function ($hook_suffix) {

            do_action('rsosesu-register_admin_scripts', $hook_suffix);
        });


        add_action('plugins_loaded', function () {

            $cronjob = new Cronjob();
            $cronjob->addCronjobHooks();
        });

        add_action('init', function () {

            $meta_box = new MetaBox();

            $meta_box->addMetaBox();

            do_action('rsosesu-add_robots_txt');
        });


        add_action('wp_head', function () {
            do_action('rsosesu-load_custom_head');
        });

        add_action('admin_init', array(self::class, 'addPrivacyPolicyContent'));
    }

    public static function addPrivacyPolicyContent(): void
    {
        if (!function_exists('wp_add_privacy_policy_content')) {
            return;
        }

        $content = '<p>' . esc_html__(
            'Raschgroup SEO Suite can connect to the RSO Analysis API after an administrator activates a service license or starts an analysis. Depending on the selected mode, page URLs, titles, rendered page HTML or post content, metadata, links, image and script URLs, response information, an installation identifier, and license account information may be transmitted to api.raschgroup.com for technical SEO analysis. Analysis results are cached in this WordPress installation for up to six hours. Administrators can clear this cache and can choose whether plugin data is removed during uninstall.',
            'raschgroup-seo-suite'
        ) . '</p>';
        $content .= '<p><a href="' . esc_url('https://raschgroup.com/datenschutz/') . '">' . esc_html__(
            'Raschgroup privacy policy',
            'raschgroup-seo-suite'
        ) . '</a></p>';

        $content .= '<p>' . esc_html__(
            'If an administrator explicitly enables Search Console synchronization, the plugin sends the configured property, date range, search type and reporting dimensions directly to the Google Search Console API. Google returns query, page, click, impression and average-position data. These reporting rows are stored locally in this WordPress installation for up to 180 days. The connection is disabled by default and can be disconnected from the Search Opportunities page.',
            'raschgroup-seo-suite'
        ) . '</p>';

        $content .= '<p>' . esc_html__(
            'When an administrator explicitly requests a licensed optimization plan from a Search Console result, the plugin sends the visible query portfolio for the selected target page, including imported click, impression, CTR and position metrics, together with the target URL, current page title, RSO metadata and page content to the Raschgroup analysis API. The service returns one consolidated, reviewable page optimization plan. Metadata changes are written only after an administrator selects and applies them.',
            'raschgroup-seo-suite'
        ) . '</p>';

        $content .= '<p>' . esc_html__(
            'When an administrator explicitly requests a licensed website image optimization plan and confirms the transfer, the plugin sends the selected local report rows to the Raschgroup analysis API. These rows can contain page and image URLs, filenames, dimensions, file sizes, formats, loading and responsive-markup status, existing alternative text, captions, nearby page text and technical finding codes. Image files and image pixels are not sent. The service performs rule-based grouping and prioritization without visual image recognition or AI, and returns review-only tasks. No image or page is changed automatically.',
            'raschgroup-seo-suite'
        ) . '</p>';

        $content .= '<p>' . esc_html__(
            'When an administrator optionally enables AI suggestions with their own provider API key, the plugin sends the selected page title, metadata, taxonomy terms, relevant Search Console query metrics and bounded page text directly from this WordPress installation to the configured AI provider. The API key is encrypted locally or can be supplied through wp-config.php. AI suggestions are review-only, are never applied automatically, and fall back to rule-based suggestions when the provider is unavailable.',
            'raschgroup-seo-suite'
        ) . '</p>';

        wp_add_privacy_policy_content(__('Raschgroup SEO Suite', 'raschgroup-seo-suite'), wp_kses_post(wpautop($content, false)));
    }

}
