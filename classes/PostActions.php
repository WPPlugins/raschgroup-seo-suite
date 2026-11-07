<?php

namespace Raschgroup\SeoSuite;

use Raschgroup\SeoSuite\Helper;
use Raschgroup\SeoSuite\Caching;
use Raschgroup\SeoSuite\MetaBox;
use Google\Auth\Credentials\ServiceAccountCredentials;




class PostActions
{
    private static ?postActions $instance = null;

    public static function get_instance(): postActions
    {
        if (null == static::$instance) {
            static::$instance = new static();
        }
        return static::$instance;
    }

    public function __construct()
    {

        add_action('save_post', array($this, 'onSavePost'), 10, 3);
        add_action('delete_post', array($this, 'onDeletePost'), 10, 3);

    }

    public function onDeletePost($post_id, $post)
    {     

        self::sendGoogleIndexingRequest(get_permalink($post_id), $post_id,'URL_DELETED');

        $cache = new Caching();

        $cache->deleteCrawlingCaches();

        $post_type = $post->post_type;

        $sitemap_page = get_post_meta($post_id, '_rsosesu_sitemap_' . $post_type . '_page', true);

        $cache_key = $sitemap_page ? $post->post_type . '_' . $sitemap_page : $post->post_type . '_1';

        $cache->deleteSitemapCache($cache_key,$post_id);
        $cache->deleteSitemapCache($cache_key . '_static',$post_id);


        $post_categories = wp_get_post_categories($post_id);


        do_action('rsosesu-delete_post_categories_cache',$post_categories,$post_id);

        $cache->deleteSeoCache($post_id);
    }
    public function onSavePost($post_id, $post)
    {
        if (wp_is_post_revision($post_id) || wp_is_post_autosave($post_id) || $post->post_status === 'auto-draft') {
            return;
        }        if ($post->post_status === 'publish') {
            self::sendIndexNowRequest($post_id);
        }

        $cache = new Caching();

        $cache->deleteCrawlingCaches();

        $post_type = $post->post_type;

        $sitemap_page = get_post_meta($post_id, '_rsosesu_sitemap_' . $post_type . '_page', true);

        $cache_key = $sitemap_page ? $post->post_type . '_' . $sitemap_page : $post->post_type . '_1';

        $cache->deleteSitemapCache($cache_key,$post_id);
        $cache->deleteSitemapCache($cache_key . '_static',$post_id);


        $post_categories = wp_get_post_categories($post_id);


        do_action('rsosesu-delete_post_categories_cache',$post_categories,$post_id);


        $meta_box=new MetaBox();
        $meta_box->onPostSave($post_id);

        $cache->deleteSeoCache($post_id);
    }

    private static function sendIndexNowRequest($post_id)
    {

        if (!Helper::getOption('enable_indexnow')) {
            return;
        }

        $rsosesu_meta=get_post_meta($post_id,'_rsosesu_meta',true);

        $is_indexnow_disable=is_array($rsosesu_meta)&& isset($rsosesu_meta['disable_indexnow']) && $rsosesu_meta['disable_indexnow'];
        

        if($is_indexnow_disable){
            return;
        }

        $search_engines = array(
            'bing',
            'yandex',
            'google'
        );

        $body = array(
            'host' => site_url(),
            'key' => Helper::getOption('indexnow_key'),
            'urllist' => array(
                get_permalink($post_id)
            )
        );

        foreach ($search_engines as $search_engine) {

            if ($search_engine == 'google') {

                self::sendGoogleIndexingRequest(get_permalink($post_id),$post_id);
            } else {

                $url = 'https://www.' . $search_engine . '.com';

                $response = Helper::curl(
                    $url,
                    json_encode($body),
                    array(
                        'Content-Type: application/json'
                    )
                );
            }
        }
    }

    private static function sendGoogleIndexingRequest($url, $post_id,$type = 'URL_UPDATED')
    {

        if (!Helper::getOption('enable_google_indexing')) {
            return;
        }

        $rsosesu_meta=get_post_meta($post_id,'_rsosesu_meta',true);
        
        $is_google_indexing_disable=is_array($rsosesu_meta)&& isset($rsosesu_meta['disable_google_indexing']) && $rsosesu_meta['disable_google_indexing'];

        if($is_google_indexing_disable){
            return;
        }



        $google_indexing_json=Helper::getOption('google_indexing_json');

        $json = Helper::decryptString($google_indexing_json);
        $credentialsConfig = is_string($json) ? json_decode($json, true) : null;
        if (!is_array($credentialsConfig) && is_string($json)) {
            // Compatibility for credentials that previously arrived with an
            // additional escaping layer before encryption.
            $credentialsConfig = json_decode(stripslashes($json), true);
        }
        if (
            !is_array($credentialsConfig)
            || empty($credentialsConfig['client_email'])
            || empty($credentialsConfig['private_key'])
        ) {
            do_action('rsosesu_integration_error', 'google_indexing', 'invalid_configuration');
            return;
        }

        try {
            $tokenCacheKey = 'rsosesu_google_indexing_token_' . hash(
                'sha256',
                (string)$credentialsConfig['client_email'] . (string)$credentialsConfig['private_key']
            );
            $accessToken = get_transient($tokenCacheKey);
            if (!is_string($accessToken) || $accessToken === '') {
                $credentials = new ServiceAccountCredentials(
                    array('https://www.googleapis.com/auth/indexing'),
                    $credentialsConfig
                );
                $tokenData = $credentials->fetchAuthToken();
                $accessToken = is_array($tokenData) ? (string)($tokenData['access_token'] ?? '') : '';
                if ($accessToken === '') {
                    throw new \RuntimeException('Google did not return an access token.');
                }
                $expiresIn = max(300, (int)($tokenData['expires_in'] ?? 3600) - 300);
                set_transient($tokenCacheKey, $accessToken, $expiresIn);
            }
        } catch (\Throwable $exception) {
            do_action('rsosesu_integration_error', 'google_indexing', 'authentication_failed');
            return;
        }

        $endpoint = 'https://indexing.googleapis.com/v3/urlNotifications:publish';


        $content = array(
            'url' => $url,
            'type' => $type
        );

        $response = wp_remote_post($endpoint, array(
            'timeout' => 15,
            'headers' => array(
                'Authorization' => 'Bearer ' . $accessToken,
                'Content-Type' => 'application/json',
            ),
            'body' => wp_json_encode($content),
        ));
        if (is_wp_error($response)) {
            do_action('rsosesu_integration_error', 'google_indexing', 'request_failed');
        }
    }
}
