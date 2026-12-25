<?php


/**
 * Plugin Name: Raschgroup SEO Suite
 * Plugin URI: https://raschgroup.com/rso/
 * Version: 1.4.6
 * Requires at least: 6.2
 * Requires PHP: 8.2
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Author: Raschgroup
 * Author URI: https://raschgroup.com/
 * Text Domain: raschgroup-seo-suite
 * Domain Path: /languages
 * Description: Technical SEO, XML sitemaps, robots.txt and structured data with optional API-powered analysis.
 */


use Raschgroup\SeoSuite\Init;


defined('ABSPATH') || exit;


defined('RSOSESU_PLUGIN_VERSION') || define('RSOSESU_PLUGIN_VERSION', 2026122501);
defined('RSOSESU_BASE') || define('RSOSESU_BASE', plugin_basename(__FILE__));
defined('RSOSESU_PLUGIN_DIR') || define('RSOSESU_PLUGIN_DIR', plugin_dir_path(__FILE__));
defined('RSOSESU_PLUGIN_URL') || define('RSOSESU_PLUGIN_URL', plugin_dir_url(__FILE__));
defined('RSOSESU_CLASS_PATH') || define('RSOSESU_CLASS_PATH', RSOSESU_PLUGIN_DIR . 'classes/');
defined('RSOSESU_CLASS') || define('RSOSESU_CLASS', 'classes/');
defined('RSOSESU_DB_PREFIX') || define('RSOSESU_DB_PREFIX', 'rsosesu_db');
defined('RSOSESU_SLUG') || define('RSOSESU_SLUG', 'rsosesu');
defined('RSOSESU_OPTION_PREFIX') || define('RSOSESU_OPTION_PREFIX', 'rsosesu_');
defined('RSOSESU_CRONJOB_DEFAULT_NEXT_RUN') || define('RSOSESU_CRONJOB_DEFAULT_NEXT_RUN', strtotime('+1 day'));
defined('RSOSESU_MINUTE') || define('RSOSESU_MINUTE', 60);
defined('RSOSESU_HOUR') || define('RSOSESU_HOUR', 60 * RSOSESU_MINUTE);
defined('RSOSESU_DAY') || define('RSOSESU_DAY', 24 * RSOSESU_HOUR);
defined('RSOSESU_WEEK') || define('RSOSESU_WEEK', 7 * RSOSESU_DAY);
defined('RSOSESU_MONTH') || define('RSOSESU_MONTH', 30 * RSOSESU_DAY);
defined('RSOSESU_YEAR') || define('RSOSESU_YEAR', 365 * RSOSESU_DAY);
defined('RSOSESU_APP_CODE') || define('RSOSESU_APP_CODE', 'rso_wp_plugin_pro');

// The release builder writes this public endpoint configuration into the ZIP.
// Development installations may continue to use .env instead.
$rsosesu_runtime_config = RSOSESU_PLUGIN_DIR . 'config.php';
if (is_readable($rsosesu_runtime_config)) {
    require_once $rsosesu_runtime_config;
}

function rsosesu_apps_server_url(): string
{
    $environment_url = isset($_ENV['RSOSESU_APPS_SERVER'])
        ? sanitize_text_field(wp_unslash($_ENV['RSOSESU_APPS_SERVER']))
        : '';
    $url = defined('RSOSESU_APPS_SERVER') ? RSOSESU_APPS_SERVER : $environment_url;
    return trailingslashit(esc_url_raw((string)$url));
}



require RSOSESU_CLASS_PATH . 'autoload.php';
require RSOSESU_PLUGIN_DIR . 'vendor/autoload.php';

Raschgroup\SeoSuite\Localization::boot();
Raschgroup\SeoSuite\Migration::run();
Init::get_instance();
