<?php

namespace Raschgroup\SeoSuite;

use Exception;
use Raschgroup\SeoSuite\Helper;

class AdminPages
{

    private static ?AdminPages $instance = null;

    public static function get_instance(): AdminPages
    {
        if (null == static::$instance) {
            static::$instance = new static();
        }
        return static::$instance;
    }

    public function __construct()
    {

        add_action('admin_menu', array($this, 'register_admin_pages'));


        add_action('rsosesu-register_admin_scripts', function ($hookSuffix) {
            if (!$this->shouldLoadAssets($hookSuffix)) {
                return;
            }
            $localizationScript = RSOSESU_PLUGIN_DIR . 'assets/js/i18n.js';
            wp_register_script(
                'rsosesu-i18n',
                RSOSESU_PLUGIN_URL . 'assets/js/i18n.js',
                array(),
                (string)(filemtime($localizationScript) ?: RSOSESU_PLUGIN_VERSION),
                true
            );
            wp_localize_script('rsosesu-i18n', 'rsosesuI18nData', Localization::scriptData());
            wp_enqueue_script('rsosesu-i18n');

            wp_register_script(
                'rash-seo-js',
                RSOSESU_PLUGIN_URL . 'assets/js/dist/bundle.min.js',
                array('jquery', 'rsosesu-i18n'),
                RSOSESU_PLUGIN_VERSION,
                true
            );


            wp_register_style(
                'rash-seo-style',
                RSOSESU_PLUGIN_URL . 'assets/css/dist/style.min.css',
                array(),
                RSOSESU_PLUGIN_VERSION
            );

            wp_register_style(
                'rsosesu-local-admin',
                RSOSESU_PLUGIN_URL . 'assets/css/admin-local.css',
                array(),
                (string)(filemtime(RSOSESU_PLUGIN_DIR . 'assets/css/admin-local.css') ?: RSOSESU_PLUGIN_VERSION)
            );

            // Image SEO is server-rendered and does not need the shared React
            // bundle or the compiled application stylesheet.
            if ($this->requestKey('page') === 'rsosesu_image_seo') {
                wp_enqueue_style('rsosesu-local-admin');
                $imageSeoScript = RSOSESU_PLUGIN_DIR . 'assets/js/image-seo.js';
                wp_enqueue_script(
                    'rsosesu-image-seo',
                    RSOSESU_PLUGIN_URL . 'assets/js/image-seo.js',
                    array('rsosesu-i18n'),
                    (string)(filemtime($imageSeoScript) ?: RSOSESU_PLUGIN_VERSION),
                    true
                );
                return;
            }

            wp_enqueue_script('rash-seo-js');


            wp_enqueue_style('rash-seo-style');

            if ($this->requestKey('page') === 'rsosesu_settings') {
                wp_enqueue_script(
                    'rsosesu-license-form',
                    RSOSESU_PLUGIN_URL . 'assets/js/license-form.js',
                    array('rsosesu-i18n'),
                    RSOSESU_PLUGIN_VERSION,
                    true
                );
            }

            if ($this->requestKey('page') === 'rsosesu_search_opportunities') {
                $scoreGuideScript = RSOSESU_PLUGIN_DIR . 'assets/js/search-opportunities.js';
                wp_enqueue_script(
                    'rsosesu-search-opportunities',
                    RSOSESU_PLUGIN_URL . 'assets/js/search-opportunities.js',
                    array('rsosesu-i18n'),
                    (string)(filemtime($scoreGuideScript) ?: RSOSESU_PLUGIN_VERSION),
                    true
                );
            }


            wp_localize_script(
                'rash-seo-js',
                'rsosesu_globals',
                array(
                    'ajax_url' => admin_url('admin-ajax.php'),
                    'ajax_nonce' => wp_create_nonce('rsosesu-admin-ajax-nonce'),
                    'plugin_url' => RSOSESU_PLUGIN_URL,
                    'rest_api' => rest_url('rsosesu_rest')

                )
            );

            $adminPage = $this->requestKey('page');
            // Every executable admin asset is shipped with the plugin. The
            // external RSO service returns analysis data only.
            if ($adminPage === 'rsosesu_base') {
                $this->loadGui(null, 'index');
            }
            if ($adminPage === 'rsosesu_settings') {
                $this->loadGui(null, 'settings');
            }

            if (in_array($adminPage, array('rsosesu_crawler', 'rsosesu_premium_analysis'), true)) {
                $crawlerModernScript = RSOSESU_PLUGIN_DIR . 'assets/js/crawler-modern.js';
                wp_enqueue_script(
                    'rsosesu-crawler-modern',
                    RSOSESU_PLUGIN_URL . 'assets/js/crawler-modern.js',
                    array('rsosesu-i18n'),
                    (string)(filemtime($crawlerModernScript) ?: RSOSESU_PLUGIN_VERSION),
                    true
                );
            }

            if (in_array($hookSuffix, array('post.php', 'post-new.php'), true)) {
                $this->loadGui(null, 'post-meta-box');
            }

            // Load the local hardening layer after every compiled GUI stylesheet.
            // This keeps the plugin usable inside a narrow WordPress content area,
            // even when the browser viewport itself is still wide.
            wp_enqueue_style('rsosesu-local-admin');


            wp_add_inline_script(
                'rash-seo-js',
                'window.rsosesu_object = ' . wp_json_encode(
                array(
                    'rest_api' => rest_url('rsosesu_rest/'),
                    'token' => wp_create_nonce('wp_rest')
                )
                ) . ';',
                'before'
            );
        });
    }


    private function shouldLoadAssets(string $hookSuffix): bool
    {
        $page = $this->requestKey('page');
        if (in_array($page, array('rsosesu_base', 'rsosesu_settings', 'rsosesu_archive_seo', 'rsosesu_crawler', 'rsosesu_premium_analysis', 'rsosesu_search_opportunities', 'rsosesu_image_seo'), true)) {
            return current_user_can('manage_options');
        }

        if (!in_array($hookSuffix, array('post.php', 'post-new.php'), true)) {
            return false;
        }

        global $typenow;
        $requestedPostType = $this->requestKey('post_type');
        $postType = $requestedPostType !== '' ? $requestedPostType : (get_post_type() ?: $typenow);
        $postTypes = Helper::getAllPostTypes();
        unset($postTypes['category']);

        return $postType && in_array($postType, $postTypes, true) && current_user_can('edit_posts');
    }

    private function requestKey(string $key): string
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only admin routing; no state is changed.
        return isset($_GET[$key]) ? sanitize_key(wp_unslash($_GET[$key])) : '';
    }

    public function loadGui($errors = null, string $appName = 'error')
    {
        if (!in_array($appName, array('error', 'index', 'settings', 'post-meta-box'), true)) {
            return;
        }
        $app_base_dir = RSOSESU_PLUGIN_DIR . 'templates/gui/' . $appName . '/';
        $app_base_url = RSOSESU_PLUGIN_URL . 'templates/gui/' . $appName . '/';
        $rsosesu_apps = is_dir($app_base_dir) ? array($appName) : null;

        $guiDataLoaded = false;

        if ($rsosesu_apps && !empty($rsosesu_apps)) {
            foreach ($rsosesu_apps as $rsosesu_app) {
                if ($rsosesu_app == '.' || $rsosesu_app == '..') {
                    continue;
                } else {

                    $app_css_folder = $app_base_dir . 'css/';
                    $app_js_folder = $app_base_dir . 'js/';


                    $app_css_files = array();
                    $app_js_files = array();


                    if (is_dir($app_css_folder)) {
                        $app_css_files = scandir($app_css_folder);
                    }
                    if (is_dir($app_js_folder)) {
                        $app_js_files = scandir($app_js_folder);
                    }


                    if ($app_css_files && !empty($app_css_files)) {
                        foreach ($app_css_files as $app_css_file) {
                            if ($app_css_file == '.' || $app_css_file == '..') {
                                continue;
                            } else {
                                $pathinfo = pathinfo($app_css_folder . $app_css_file);
                                if ($pathinfo['extension'] == 'css') {
                                    wp_register_style(
                                        $pathinfo['filename'],
                                        $app_base_url . 'css/' . $app_css_file,
                                        array(),
                                        RSOSESU_PLUGIN_VERSION
                                    );
                                    wp_enqueue_style($pathinfo['filename']);
                                }
                            }
                        }
                    }

                    if ($app_js_files && !empty($app_js_files)) {
                        foreach ($app_js_files as $app_js_file) {
                            if ($app_js_file == '.' || $app_js_file == '..') {
                                continue;
                            } else {
                                $pathinfo = pathinfo($app_js_folder . $app_js_file);
                                if ($pathinfo['extension'] == 'js') {
                                    wp_register_script(
                                        $pathinfo['filename'],
                                        $app_base_url . 'js/' . $app_js_file,
                                        array('jquery', 'rsosesu-i18n'),
                                        RSOSESU_PLUGIN_VERSION,
                                        true
                                    );
                                    wp_enqueue_script($pathinfo['filename']);

                                    if (!$guiDataLoaded) {
                                        wp_localize_script(
                                            $pathinfo['filename'],
                                            'rsosesuGuiData',
                                            array(
                                                'errors' => $errors?:null,
                                                'support' => rest_url('rsosesu_rest/support'),
                                                'supportNonce' => wp_create_nonce('wp_rest')
                                            )
                                        );
                                        $guiDataLoaded = true;
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }
    }

    public function register_admin_pages()
    {
        add_menu_page(__('Raschgroup SEO Suite', 'raschgroup-seo-suite'), 'RSO', 'manage_options', 'rsosesu_base', array($this, 'getPluginIndexTemplate'), 'dashicons-admin-tools');
        add_submenu_page('rsosesu_base', __('Settings', 'raschgroup-seo-suite'), __('Settings', 'raschgroup-seo-suite'), 'manage_options', 'rsosesu_settings', array($this, 'getSettingsTemplate'));
        add_submenu_page('rsosesu_base', __('Archive SEO', 'raschgroup-seo-suite'), __('Archive SEO', 'raschgroup-seo-suite'), 'manage_options', 'rsosesu_archive_seo', array(ArchiveSeo::class, 'renderPage'));
        add_submenu_page('rsosesu_base', __('Crawler', 'raschgroup-seo-suite'), __('Crawler', 'raschgroup-seo-suite'), 'manage_options', 'rsosesu_crawler', array($this, 'getCrawlerTemplate'));
        add_submenu_page('rsosesu_base', __('RSO Analysis Service', 'raschgroup-seo-suite'), __('Analysis Service', 'raschgroup-seo-suite'), 'manage_options', 'rsosesu_premium_analysis', array($this, 'getPremiumAnalysisTemplate'));
        add_submenu_page('rsosesu_base', __('Search Opportunities', 'raschgroup-seo-suite'), __('Search Opportunities', 'raschgroup-seo-suite'), 'manage_options', 'rsosesu_search_opportunities', array($this, 'getSearchOpportunitiesTemplate'));
        add_submenu_page('rsosesu_base', __('Image SEO', 'raschgroup-seo-suite'), __('Image SEO', 'raschgroup-seo-suite'), 'manage_options', 'rsosesu_image_seo', array($this, 'getImageSeoTemplate'));
    }

    public function getPluginIndexTemplate()
    {
        include RSOSESU_PLUGIN_DIR . 'templates/plugin-index.php';
    }

    public function getSettingsTemplate()
    {

        include RSOSESU_PLUGIN_DIR . 'templates/settings.php';
    }

    public function getCrawlerTemplate()
    {
        include RSOSESU_PLUGIN_DIR . 'templates/crawler.php';
    }

    public function getPremiumAnalysisTemplate()
    {
        include RSOSESU_PLUGIN_DIR . 'templates/premium-analysis.php';
    }

    public function getSearchOpportunitiesTemplate()
    {
        include RSOSESU_PLUGIN_DIR . 'templates/search-opportunities.php';
    }

    public function getImageSeoTemplate()
    {
        include RSOSESU_PLUGIN_DIR . 'templates/image-seo.php';
    }

}
