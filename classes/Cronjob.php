<?php


namespace Raschgroup\SeoSuite;

use Exception;
use Raschgroup\SeoSuite\Helper;
use Raschgroup\SeoSuite\Caching;
use Raschgroup\SeoSuite\Constants;


class Cronjob
{


    public  function __construct(){
        add_filter('rsosesu-run_cronjob',function($request){
            try {
                $job = sanitize_key((string)$request->get_param('job'));

                $function = $job . '_cronjob_handler';
                if (!in_array($job, Constants::CRONJOBS, true) || !method_exists($this, $function)) {
                    return new \WP_Error('invalid_cronjob', 'Unknown RSO cron job.');
                }

                $this->$function();


                return true;
            } catch (Exception $e) {
                return $e;
            }
        });

        add_action('rsosesu-register_cronjobs',array($this,'registerCronJobs'));
        add_action('rsosesu-unschedule_cronjobs',array($this,'unscheduleCronjobs'));
    }
   
    public function registerCronJobs()
    {
        $cronjobs = Constants::CRONJOBS;


        foreach ($cronjobs as $cronjob) {

            if (!wp_next_scheduled('rsosesu_' . $cronjob . '_hook')) {
                wp_schedule_event(RSOSESU_CRONJOB_DEFAULT_NEXT_RUN, Constants::CRONJOB_DEFAULT_RECURRENCE, 'rsosesu_' . $cronjob . '_hook');
            }
        }
    }


    public function addCronjobHooks()
    {

        $cronjobs = Constants::CRONJOBS;

        foreach ($cronjobs as $cronjob) {
            add_action('rsosesu_' . $cronjob . '_hook', array($this, $cronjob . '_cronjob_handler'));
        }
    }

    public function seo_caching_cronjob_handler()
    {

        if (Helper::getOption('seo_caching_disabled')) {
            return;
        }


        $cache = new Caching();

        $start_timestamp = time();
        $start_date = wp_date('Y-m-d\TH:iO A', $start_timestamp);


        $cache->resetSeoCaches();


        $end_timestamp = time();
        $end_date = wp_date('Y-m-d\TH:iO A', $end_timestamp);

        $duration = round(abs($end_timestamp - $start_timestamp) / 60, 2);

        $rsosesu_options = get_option('rsosesu_options');

        $rsosesu_options['rsosesu_cronjob_reports']['seo_caching'] = "last job start on: $start_date and end on: $end_date, duration: $duration minutes";


        update_option('rsosesu_options', $rsosesu_options);
    }

    public function crawling_caching_cronjob_handler()
    {

        if (Helper::getOption('crawling_caching_disabled')) {
            return;
        }

        $cache = new Caching();

        $start_timestamp = time();
        $start_date = wp_date('Y-m-d\TH:iO A', $start_timestamp);


        $cache->resetCrawlingCaches();


        $end_timestamp = time();
        $end_date = wp_date('Y-m-d\TH:iO A', $end_timestamp);

        $duration = round(abs($end_timestamp - $start_timestamp) / 60, 2);

        $rsosesu_options = get_option('rsosesu_options');

        $rsosesu_options['rsosesu_cronjob_reports']['crawling_caching'] = "last job start on: $start_date and end on: $end_date, duration: $duration minutes";


        update_option('rsosesu_options', $rsosesu_options);
    }

    public function sitemap_caching_cronjob_handler()
    {

        if (Helper::getOption('sitemap_caching_disabled')) {
            return;
        }


        $cache = new Caching();

        $start_timestamp = time();
        $start_date = wp_date('Y-m-d\TH:iO A', $start_timestamp);


        $cache->resetSitemapCaches();


        $end_timestamp = time();
        $end_date = wp_date('Y-m-d\TH:iO A', $end_timestamp);

        $duration = round(abs($end_timestamp - $start_timestamp) / 60, 2);

        $rsosesu_options = get_option('rsosesu_options');

        $rsosesu_options['rsosesu_cronjob_reports']['sitemap_caching'] = "last job start on: $start_date and end on: $end_date, duration: $duration minutes";


        update_option('rsosesu_options', $rsosesu_options);
    
    }

    public function unscheduleCronjobs()
    {

        $cronjobs = Constants::CRONJOBS;

        foreach ($cronjobs as $cronjob) {
            $timestamp = wp_next_scheduled('rsosesu_' . $cronjob . '_hook');
            wp_unschedule_event($timestamp, 'rsosesu_' . $cronjob . '_hook');
            wp_clear_scheduled_hook('rsosesu_' . $cronjob . '_hook');
        }
    }

    public function resetCronjobs()
    {
        $cronjobs = Constants::CRONJOBS;

        foreach ($cronjobs as $cronjob) {
            $timestamp = wp_next_scheduled('rsosesu_' . $cronjob . '_hook');
            wp_unschedule_event($timestamp, 'rsosesu_' . $cronjob . '_hook');
            wp_clear_scheduled_hook('rsosesu_' . $cronjob . '_hook');
            wp_schedule_event(RSOSESU_CRONJOB_DEFAULT_NEXT_RUN, Constants::CRONJOB_DEFAULT_RECURRENCE, 'rsosesu_' . $cronjob . '_hook');
        }
    }


    public function updateCronjobs()
    {

        $cronjobs = Constants::CRONJOBS;

        foreach ($cronjobs as $cronjob) {
            $nextRun = Helper::getOption($cronjob . '_cronjob_next_run');
            if (is_numeric($nextRun)) {
                $nextRunTimestamp = (int)$nextRun;
            } else {
                $nextRunDate = date_create_immutable((string)$nextRun, wp_timezone());
                $nextRunTimestamp = $nextRunDate ? $nextRunDate->getTimestamp() : 0;
            }
            if (!$nextRunTimestamp || $nextRunTimestamp <= time()) {
                $nextRunTimestamp = RSOSESU_CRONJOB_DEFAULT_NEXT_RUN;
            }

            $frequency = (string) Helper::getOption($cronjob . '_cronjob_frequency');
            if (!isset(wp_get_schedules()[$frequency])) {
                $frequency = Constants::CRONJOB_DEFAULT_RECURRENCE;
            }

            $timestamp = wp_next_scheduled('rsosesu_' . $cronjob . '_hook');
            if ($timestamp) {
                wp_unschedule_event($timestamp, 'rsosesu_' . $cronjob . '_hook');
            }
            wp_clear_scheduled_hook('rsosesu_' . $cronjob . '_hook');
            wp_schedule_event($nextRunTimestamp, $frequency, 'rsosesu_' . $cronjob . '_hook');
        }
    }
}
