<?php

namespace Raschgroup\SeoSuite;

use Raschgroup\SeoSuite\Helper;

class RobotsTxt
{


    private static ?robotsTxt $instance = null;

    public static function get_instance(): robotsTxt
    {
        if (null == static::$instance) {
            static::$instance = new static();
        }
        return static::$instance;
    }


    public function __construct()
    {

        add_action('rsosesu-add_robots_txt',array(self::class,'addRobotsTxt'));
    }


    public static function addRobotsTxt()
    {



        $virtual_robots = Helper::getOption('virtual_robots');


        if ($virtual_robots) {
            /**
             * Add Disallow for some file types.
             * Add "Disallow: /wp-login.php/\n".
             * Remove "Allow: /wp-admin/admin-ajax.php\n".
             * Calculate and add a "Sitemap:" link.
             */
            add_filter('robots_txt', function ($output, $public) {
                /**
                 * If "Search engine visibility" is disabled,
                 * strongly tell all robots to go away.
                 */
                if ('0' == $public) {

                    $output = "User-agent: *\nDisallow: /\nDisallow: /*\nDisallow: /*?\n";
                } else {

                    /**
                     * Get site path.
                     */
                    $site_url = wp_parse_url(site_url());

                    $output .= Helper::getOption('robots_additional_content') . "\n";

                    /**
                     * Remove line that allows robots to access AJAX interface.
                     */
                    $robots = preg_replace('/Allow: [^\0\s]*\/wp-admin\/admin-ajax\.php\n/', '', $output);

                    /**
                     * If no error occurred, replace $output with modified value.
                     */
                    if (null !== $robots) {
                        $output = $robots;
                    }

                    if (Helper::getOption('sitemap_in_robots')) {
                        /**
                         * Calculate and add a "Sitemap:" link.
                         * Modify as needed.
                         */
                        $output .= "Sitemap: ".site_url('sitemap_index.xml')."\n";
                        $output .= "Sitemap: ".site_url('sitemap.xml')."\n";
                    }
                }

                return $output;
            }, 99, 2);  // Priority 99, Number of Arguments 2.

        }
    }
}
