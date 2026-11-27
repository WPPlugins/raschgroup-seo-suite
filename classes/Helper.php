<?php


namespace Raschgroup\SeoSuite;

use Exception;

use DOMDocument;

use Raschgroup\SeoSuite\Caching;
use DateTimeZone;
use Raschgroup\SeoSuite\Constants;
use Raschgroup\SeoSuite\traits\Curl;
use Raschgroup\SeoSuite\traits\Filter;
use Raschgroup\SeoSuite\traits\Encrypt;
use Raschgroup\SeoSuite\traits\WpQuery;
use Raschgroup\SeoSuite\traits\HtmlParser;


class Helper
{


    public static $dom = null;
    public static $baseurl = null;

    public static $curlData = null;


    use Curl;
    use Filter;
    use WpQuery;
    use HtmlParser;
    use Encrypt;


    public  function __construct()
    {

        self::initOptions();
        self::migrateStoredCredentials();
        self::sanitizeStoredAuditData();

        add_filter('rsosesu-update_settings', function ($request) {
            try {
                $body = json_decode($request->get_body(), true);

                if (is_array($body) && !empty($body)) {
                    $result = self::saveResetOptions($body, 'save');
                    if (is_wp_error($result)) {
                        return $result;
                    }
                }


                return true;
            } catch (Exception $e) {
                return $e;
            }
        });


        add_filter('rsosesu-reset_settings', function ($request) {
            try {
                return self::saveResetOptions(array(), 'reset');
            } catch (Exception $e) {
                return $e;
            }
        });



        add_filter('rsosesu-get_info_modal_content', function ($request) {
            try {
                $subject = $request->get_param('subject');

                $body = null;
                $header = null;

                switch ($subject) {
                    case 'google_indexing':
                        $header = 'How to activate google indexing';
                        $body = '<div>
                        <p>The Indexing API allows any site owner to directly notify Google when pages are added or removed. This allows Google to schedule pages for a fresh crawl, which can lead to higher quality user traffic.</p>
                          <p>1.<a href="https://developers.google.com/search/apis/indexing-api/v3/prereqs#create-project" target="_blank" class="index-links" >Create a project for your client</a></p>
                          <p>2.<a href="https://developers.google.com/search/apis/indexing-api/v3/prereqs#create-service-account" target="_blank" class="index-links" >Create a service account</a></p>
                          <p>3.<a href="https://developers.google.com/search/apis/indexing-api/v3/prereqs#verify-site" target="_blank" class="index-links" >Add your service account as a site owner</a></p>
                          <p>4.<a href="https://developers.google.com/search/apis/indexing-api/v3/prereqs#oauth" target="_blank" class="index-links" >Get an access token</a></p>
                          <p>5.Copy your json in textarea</p>
                          <p>For more info visit google indexing page <a href="https://developers.google.com/search/apis/indexing-api/v3/quickstart" target="_blank" class="index-links" >Indexing API Quickstart</a></p>
                        </div>';

                        break;
                }


                return array('body' => $body, 'header' => $header);
            } catch (Exception $e) {
                return $e;
            }
        });


        add_filter('rsosesu-filter_posts_by_options', array(self::class, 'filterPostsByPluginOptions'));
        add_filter('pre_get_document_title', array(self::class, 'filterDocumentTitle'), 20);

        add_action('rsosesu-load_custom_head', function () {
            if (is_category() || is_tag() || is_tax()) {
                $term = get_queried_object();
                $taxonomy = $term instanceof \WP_Term ? get_taxonomy($term->taxonomy) : null;
                if ($term instanceof \WP_Term && $taxonomy && $taxonomy->public) {
                    $description = CategorySeo::description($term);
                    if ($description !== '') {
                        echo '<meta name="description" content="' . esc_attr($description) . '">' . "\n";
                    }
                }
                return;
            }

            if (is_home() && get_option('show_on_front') !== 'page') {
                $description = ArchiveSeo::description('home');
                if ($description !== '') {
                    echo '<meta name="description" content="' . esc_attr($description) . '">' . "\n";
                }
                return;
            }

            if (is_post_type_archive()) {
                $postType = get_queried_object();
                if ($postType instanceof \WP_Post_Type && $postType->public && $postType->has_archive) {
                    $description = ArchiveSeo::description('post_type:' . $postType->name);
                    if ($description !== '') {
                        echo '<meta name="description" content="' . esc_attr($description) . '">' . "\n";
                    }
                }
                return;
            }

            $is_singular = is_singular();
            $is_posts_page = is_home() && get_option('show_on_front') === 'page';
            if (!$is_singular && !$is_posts_page) {
                return;
            }

            // The posts index is not singular: its configured page must be
            // resolved via page_for_posts, not the current query object.
            $post_id = $is_posts_page ? (int)get_option('page_for_posts') : get_queried_object_id();
            if (!$post_id) {
                return;
            }
            $meta_value = get_post_meta($post_id, '_rsosesu_meta', true);

            if (is_array($meta_value)) {
                if (isset($meta_value['keywords']) && !empty($meta_value['keywords']) && !is_null($meta_value['keywords'])):

                    echo '<meta name="keywords" content="' . esc_attr($meta_value['keywords']) . '">' . "\n";

                endif;

                if (isset($meta_value['description']) && !empty($meta_value['description']) && !is_null($meta_value['description'])):

                    echo '<meta name="description" content="' . esc_attr($meta_value['description']) . '">' . "\n";

                endif;

                $print_structured_data = $is_singular && self::getOption('enable_schema') && (!isset($meta_value['structured_data_method']) || isset($meta_value['structured_data_method']) && !empty($meta_value['structured_data_method']) && !is_null($meta_value['structured_data_method']) && $meta_value['structured_data_method'] !== 'none');
                if ($print_structured_data):


                    $schema = new Schema();
                    $method = in_array(($meta_value['structured_data_method'] ?? 'plugin'), array('plugin', 'custom', 'mixed'), true) ? ($meta_value['structured_data_method'] ?? 'plugin') : 'plugin';

                    $function = 'render_' . $method . '_structured_data';
                    if (method_exists($schema, $function)) {
                        $schema->$function(true, $post_id);
                    }

                endif;
            }
        });


        add_action('rsosesu-activate_plugin', function () {
        
        });
        add_action('rsosesu-deactivate_plugin', function () {
           
        });
        add_action('rsosesu-uninstall_plugin', function () {
            
        });
    }

    /** Uses a reviewed SEO title without changing the visible WordPress title. */
    public static function filterDocumentTitle(string $title): string
    {
        if (is_admin() || is_feed()) {
            return $title;
        }
        $isPostsPage = is_home() && get_option('show_on_front') === 'page';
        if (!is_singular() && !$isPostsPage) {
            return $title;
        }
        $postId = $isPostsPage ? (int)get_option('page_for_posts') : get_queried_object_id();
        if (!$postId) {
            return $title;
        }
        $meta = get_post_meta($postId, '_rsosesu_meta', true);
        $seoTitle = is_array($meta) ? trim(wp_strip_all_tags((string)($meta['title'] ?? ''))) : '';
        return $seoTitle !== '' ? $seoTitle : $title;
    }

    public static function getOption($option_name)
    {

        $options = get_option('rsosesu_options');
        return is_array($options) ? ($options[RSOSESU_OPTION_PREFIX . $option_name] ?? null) : null;
    }

    public static function sanitizeStoredAuditData(): void
    {
        $options = get_option('rsosesu_options');
        if (!is_array($options) || empty($options['rsosesu_last_change']['user'])) {
            return;
        }

        $user = $options['rsosesu_last_change']['user'];
        if ($user instanceof \WP_User) {
            $options['rsosesu_last_change']['user'] = array(
                'ID' => (int)$user->ID,
                'display_name' => sanitize_text_field((string)$user->display_name),
                'roles' => array_values(array_map('sanitize_key', (array)$user->roles)),
            );
            update_option('rsosesu_options', $options);
        }
    }


    public static function saveResetOptions(array $submitted = array(), string $action = '')
    {
        if (!current_user_can('manage_options')) {
            return new \WP_Error('forbidden', 'You are not allowed to update RSO settings.', array('status' => 403));
        }

        if (!in_array($action, array('save', 'reset'), true)) {
            return new \WP_Error('invalid_settings_action', 'Unknown RSO settings action.', array('status' => 400));
        }

        $not_reset = array(
            'rsosesu_indexnow_key',
            'rsosesu_disable_wp_sitemap',
            'rsosesu_cronjob_reports',
            'rsosesu_plugin_version',
            'rsosesu_analysis_source',
        );



        $default_settings = self::initOptions();

        $new_settings = array();

        $cronjob = new Cronjob();

        if ($action === 'save') {

                    $currentSettings = get_option('rsosesu_options');
                    $googleIndexingJson = null;
                    if (!empty($submitted['rsosesu_google_indexing_json'])) {
                        $submittedGoogleJson = (string)$submitted['rsosesu_google_indexing_json'];
                        $storedGoogleJson = is_array($currentSettings)
                            ? (string) ($currentSettings['rsosesu_google_indexing_json'] ?? '')
                            : '';

                        if (self::jsonValidator($submittedGoogleJson)) {
                            $googleIndexingJson = self::encryptString($submittedGoogleJson);
                            if (!is_string($googleIndexingJson) || $googleIndexingJson === '') {
                                return new \WP_Error(
                                    'google_indexing_encryption_unavailable',
                                    'Google Indexing credentials could not be encrypted securely.',
                                    array('status' => 500)
                                );
                            }
                        } elseif ($storedGoogleJson !== '' && hash_equals($storedGoogleJson, $submittedGoogleJson)) {
                            $googleIndexingJson = $storedGoogleJson;
                        } else {
                            return new \WP_Error(
                                'invalid_google_indexing_json',
                                'Google Indexing credentials must be a valid JSON object.',
                                array('status' => 422)
                            );
                        }
                    }
                    foreach ($default_settings as $key => $value) {

                        if (in_array($key, $not_reset)) {
                            $new_settings[$key] = isset(get_option('rsosesu_options')[$key]) ? get_option('rsosesu_options')[$key] : null;
                        } else {

                            if ($key === 'rsosesu_google_indexing_json') {
                                $new_settings[$key] = is_string($googleIndexingJson)
                                    ? $googleIndexingJson
                                    : (is_array($currentSettings) ? ($currentSettings[$key] ?? '') : '');
                            } else {
                                $submittedValue = $submitted[$key] ?? null;
                                if (preg_match('/^rsosesu_.+_cronjob_next_run$/', $key)) {
                                    if (is_numeric($submittedValue)) {
                                        $nextRunTimestamp = (int)$submittedValue;
                                    } else {
                                        $nextRunDate = date_create_immutable(
                                            sanitize_text_field((string)$submittedValue),
                                            wp_timezone()
                                        );
                                        $nextRunTimestamp = $nextRunDate ? $nextRunDate->getTimestamp() : 0;
                                    }

                                    if ($nextRunTimestamp <= 0) {
                                        return new \WP_Error(
                                            'invalid_cronjob_next_run',
                                            'The next cronjob run must be a valid date and time in the WordPress timezone.',
                                            array('status' => 422)
                                        );
                                    }
                                    $new_settings[$key] = $nextRunTimestamp;
                                } elseif (is_bool($value)) {
                                    $new_settings[$key] = rest_sanitize_boolean($submittedValue);
                                } elseif (is_int($value)) {
                                    $new_settings[$key] = absint($submittedValue);
                                } elseif (is_array($value)) {
                                    $new_settings[$key] = is_array($submittedValue)
                                        ? array_values(map_deep($submittedValue, 'sanitize_text_field'))
                                        : array();
                                } elseif ($key === 'rsosesu_robots_additional_content') {
                                    $new_settings[$key] = sanitize_textarea_field((string)$submittedValue);
                                } else {
                                    $new_settings[$key] = sanitize_text_field((string)$submittedValue);
                                }
                            }
                        }
                    }

                    update_option('rsosesu_options', $new_settings);
                    $cronjob->updateCronjobs();
        } elseif ($action === 'reset') {

                    update_option('rsosesu_options', $default_settings);
                    $cronjob->resetCronjobs();
        }

                $rsosesu_options = get_option('rsosesu_options');
                $user = wp_get_current_user();
                $rsosesu_options['rsosesu_last_change'] = array(
                    'date' => wp_date('Y-m-d\TH:iO A'),
                    'type' => $action,
                    'user' => array(
                        'ID' => (int)$user->ID,
                        'display_name' => sanitize_text_field((string)$user->display_name),
                        'roles' => array_values(array_map('sanitize_key', (array)$user->roles)),
                    ),
                );

                update_option('rsosesu_options', $rsosesu_options);

        return true;
    }


    private static function getRobotsAdditionalContent()
    {
        $output = '';

        $site_url = wp_parse_url(site_url());
        $path = (!empty($site_url['path'])) ? $site_url['path'] : '';


        $output .= "Disallow: $path/wp-login.php\n";


        foreach (['jpeg', 'jpg', 'gif', 'png', 'mp4', 'webm', 'woff', 'woff2', 'ttf', 'eot'] as $ext) {
            $output .= "Disallow: /*.{$ext}$\n";
        }


        return $output;
    }

    public static function initOptions()
    {


        if (!get_option('rsosesu-api_key')) {
            add_action('rsosesu-api_key', '');
        }

        $uuid36 = wp_generate_uuid4();
        $uuid32 = str_replace('-', '', $uuid36);

        $default_settings = array(
            'rsosesu_inc_types' => array('post', 'page'),
            'rsosesu_html_format' => false,
            'rsosesu_ex_cats' => array(),
            'rsosesu_ex_posts' => '',
            'rsosesu_sitemap_in_robots' => true,
            'rsosesu_indexnow_key' => $uuid32,
            'rsosesu_enable_indexnow' => false,
            'rsosesu_disable_wp_sitemap' => false,
            'rsosesu_pr_home' => '1.0',
            'rsosesu_pr_category' => '0.7',
            'rsosesu_pr_post' => '0.2',
            'rsosesu_pr_page' => '0.5',
            'rsosesu_pr_method' => 'static',
            'rsosesu_cf_home' => 'always',
            'rsosesu_cf_post' => 'always',
            'rsosesu_cf_page' => 'always',
            'rsosesu_cf_category' => 'always',
            'rsosesu_sitemap_url_per_page' => 1000,
            'rsosesu_sm_static_source' => 'content',
            'rsosesu_sm_dynamic_source' => 'content',
            'rsosesu_virtual_robots' => true,
            'rsosesu_robots_additional_content' => self::getRobotsAdditionalContent(),
            'rsosesu_pdf_posts_pre_page' => 30,
            'rsosesu_analysis_source' => 'rendered',
            'rsosesu_cronjob_reports' => array(),
            'rsosesu_plugin_version' => RSOSESU_PLUGIN_VERSION,
            'rsosesu_google_indexing_json' => '',
            'rsosesu_enable_google_indexing' => false,
            'rsosesu_last_change' => array(),
            'rsosesu_enable_schema' => true

        );



        foreach (Constants::CRONJOBS as $rsosesu_cronjob) {
            $default_settings['rsosesu_' . $rsosesu_cronjob . '_cronjob_frequency'] = Constants::CRONJOB_DEFAULT_RECURRENCE;
            $default_settings['rsosesu_' . $rsosesu_cronjob . '_cronjob_next_run'] = RSOSESU_CRONJOB_DEFAULT_NEXT_RUN;
            $default_settings['rsosesu_' . $rsosesu_cronjob . '_disabled'] = false;
            $default_settings['rsosesu_cronjob_reports'][$rsosesu_cronjob] = 'No Reports';
        }


        foreach (Constants::TO_CACHE as $tc) {
            $default_settings['rsosesu_' . $tc . '_caching_limit'] = RSOSESU_DAY;
        }

        $cpt_types = self::getCptTypes();

        if (!empty($cpt_types)) {
            foreach ($cpt_types as $cpt_key => $cpt_value) {
                $default_settings['rsosesu_pr_' . $cpt_key] = '0.8';
                $default_settings['rsosesu_cf_' . $cpt_key] = 'always';
            }
        }


        $old_options = get_option('rsosesu_options');

        if (!$old_options) {

            add_option('rsosesu_options', $default_settings);
        } else {

            foreach ($default_settings as $ds_key => $ds_value) {
                if (!in_array($ds_key, array_keys($old_options))) {
                    $old_options[$ds_key] = $ds_value;
                }
            }
            update_option('rsosesu_options', $old_options);
        }

        return $default_settings;
    }


    public static function readPageData($url = null)
    {

        if ($url) {
            self::$baseurl = trim(htmlspecialchars($url));
        }

        if (!self::$baseurl) {
            return;
        }

        self::$curlData = self::curl(self::$baseurl);

        self::$dom = self::loadHtmlDom();
    }


    public static function loadHtmlDom($body = null)
    {
        $content = $body !== null ? (string)$body : (string)(self::$curlData['body'] ?? '');

        $dom = new DOMDocument;

        if (trim($content) !== '') {
            @$dom->loadHTML($content);
        }

        return $dom;
    }

    public static function formatTimeString($timeString, $format = 'd-m-Y')
    {
        return wp_date($format, strtotime($timeString));
    }


    public static function isNginx()
    {
        if (!isset($_SERVER['SERVER_SOFTWARE'])) {
            return false;
        }

        $software = sanitize_text_field(wp_unslash($_SERVER['SERVER_SOFTWARE']));

        return stripos($software, 'nginx') !== false;
    }


    public static function readJson($json_path)
    {
        $jsonString = file_get_contents($json_path);

        return json_decode($jsonString);
    }

    public static function jsonValidator($data)
    {
        if (!empty($data)) {
            $data = stripslashes($data);
            return is_string($data) &&
                is_array(json_decode($data, true)) ? true : false;
        }
        return false;
    }

    public static function IsNumericarr($arr)
    {
        if (!is_array($arr)) {
            return false;
        } else {
            foreach (array_keys($arr) as $ar) {
                if (!is_numeric($ar)) {
                    return false;
                }
            }
            return true;
        }
    }

    public static function getTimezones()
    {
        $timezones = [];
        $response = [];

        foreach (timezone_identifiers_list() as $timezone) {
            $datetime = new \DateTime('now', new DateTimeZone($timezone));
            $timezones[] = [
                'sort' => str_replace(':', '', $datetime->format('P')),
                'offset' => $datetime->format('P'),
                'name' => str_replace('_', ' ', implode(', ', explode('/', $timezone))),
                'timezone' => $timezone,
            ];
        }

        usort($timezones, function ($a, $b) {
            return $a['sort'] - $b['sort'] ?: strcmp($a['name'], $b['name']);
        });



        foreach ($timezones as $timezone) {
            $response['(UTC ' . $timezone['offset'] . ') ' . $timezone['name']] = $timezone['offset'];
        }

        return $response;
    }

    public static function getTimeConstantsInSecond()
    {

        return array(
            'Minute' => RSOSESU_MINUTE,
            'Hour' => RSOSESU_HOUR,
            'Day' => RSOSESU_DAY,
            'Week' => RSOSESU_WEEK,
            'Month' => RSOSESU_MONTH,
            'Year' => RSOSESU_YEAR
        );
    }
}
