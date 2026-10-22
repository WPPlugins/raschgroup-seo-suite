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

        wp_add_privacy_policy_content(__('Raschgroup SEO Suite', 'raschgroup-seo-suite'), wp_kses_post(wpautop($content, false)));
    }

}
