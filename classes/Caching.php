<?php


namespace Raschgroup\SeoSuite;

use Exception;
use Raschgroup\SeoSuite\Helper;

class Caching
{


    private $cache = null;

    private $sitemap_cache_key = null;

    private $curl_cache_key = null;



    public function __construct()
    {
        $this->cache = new TransientCache(3600);

        $host = isset($_SERVER['HTTP_HOST'])
            ? sanitize_text_field(wp_unslash($_SERVER['HTTP_HOST']))
            : (string)(wp_parse_url(home_url(), PHP_URL_HOST) ?? 'localhost');
        $this->sitemap_cache_key = md5('rsosesu_sitemap_results_' . wp_date('d@m@Y') . $host);
        $this->curl_cache_key = md5('rsosesu_curl_' . wp_date('d@m@Y') . $host);


        add_filter('rsosesu-reset_all_caches', function () {
            try {
                $this->cache->clear();
                RemoteAnalysisAdapter::clearCachedResults();
              
                return true;
            } catch (Exception $e) {
                return $e;
            }
        });


        add_filter('rsosesu-reset_caches', function ($request) {
            try {
                $cache_item = sanitize_key((string)$request->get_param('cache'));
                $allowed = array(
                    'seo' => 'resetSeoCaches',
                    'crawling' => 'resetCrawlingCaches',
                    'sitemap' => 'resetSitemapCaches',
                );
                if (!isset($allowed[$cache_item])) {
                    return new \WP_Error('invalid_cache', 'Unknown cache type.', array('status' => 400));
                }
                $this->{$allowed[$cache_item]}();

                return true;
            } catch (Exception $e) {
                return $e;
            }
        });


        add_filter('rsosesu-delete_caches', function ($request) {
            try {
                $cache_item = sanitize_key((string)$request->get_param('cache'));
                $allowed = array(
                    'seo' => 'deleteSeoCaches',
                    'crawling' => 'deleteCrawlingCaches',
                    'sitemap' => 'deleteSitemapCaches',
                );
                if (!isset($allowed[$cache_item])) {
                    return new \WP_Error('invalid_cache', 'Unknown cache type.', array('status' => 400));
                }
                $this->{$allowed[$cache_item]}();
                return true;
            } catch (Exception $e) {
                return $e;
            }
        });

        add_action('rsosesu-delete_post_categories_cache', function ($post_categories, $post_id) {
            if (!empty($post_categories)) {
                foreach ($post_categories as $post_category) {

                    $sitemap_page = get_post_meta($post_category, '_rsosesu_sitemap_category_page', true);

                    $cache_key = $sitemap_page ? 'category_' . $sitemap_page : 'category_1';

                    $this->deleteSitemapCache($cache_key, $post_id);
                    $this->deleteSitemapCache($cache_key . '_static', $post_id);
                }
            }
        }, 10, 2);
    }



    private function getCache($cache_key, $callback)
    {


        return $this->cache->get($cache_key, $callback);
    }
    private function resetCache($cache_key, $callback)
    {

        $this->cache->delete($cache_key);

        return $this->cache->get($cache_key, $callback);
    }

    private function deleteCache($cache_key)
    {
        $this->cache->delete($cache_key);
    }


    public function getCurlCache($post_id, $callback)
    {
        $curl_cache_key = $this->curl_cache_key . '_' . $post_id;
        return $this->getCache(md5($curl_cache_key), $callback);
    }

    public function deleteCurlCache($post_id)
    {
        $curl_cache_key = $this->curl_cache_key . '_' . $post_id;
        $this->deleteCache(md5($curl_cache_key));
    }

    public function resetSeoCaches()
    {
        $this->deleteSeoCaches();
        $result = (new RemoteAnalysisAdapter())->analyzePublishedPosts();
        return is_wp_error($result) ? $result : $this;
    }

    public function deleteSeoCache($post_id)
    {
        $this->deleteCurlCache($post_id);
        RemoteAnalysisAdapter::clearCachedResults((int)$post_id);
        return $this;
    }

    public function deleteSeoCaches()
    {
        RemoteAnalysisAdapter::clearCachedResults();
        foreach (Helper::getPublishedWpPosts() as $post) {
            $this->deleteCurlCache($post->ID);
        }
        return $this;
    }

    public function resetCrawlingCaches()
    {
        return $this->resetSeoCaches();
    }

    public function deleteCrawlingCaches()
    {
        RemoteAnalysisAdapter::clearCachedResults();
        return $this;
    }



    public function resetSitemapCache($callback, $type)
    {

        $sitemap_cache_key = $this->sitemap_cache_key . '_' . $type;
        return $this->resetCache($sitemap_cache_key, $callback);
    }

    public function getSitemapCache($callback, $type)
    {
        $sitemap_cache_key = $this->sitemap_cache_key . '_' . $type;
        return $this->getCache($sitemap_cache_key, $callback);
    }

    public function deleteSitemapCache($type, $post_id)
    {
        $sitemap_cache_key = $this->sitemap_cache_key . '_' . $type;
        $this->deleteCurlCache($post_id);
        $this->deleteCache($sitemap_cache_key);
    }


    public function deleteAllSitemapCaches()
    {

        $this->deleteSitemapCaches();

        return $this;
    }


    public function deleteSitemapCaches()
    {

        $post_types = Helper::getAllPostTypes();

        foreach ($post_types as $post_type) {
            $post_type_meta = Helper::getPostMetaWithMetaKey('_rsosesu_sitemap_' . $post_type . '_page');
            foreach ($post_type_meta as $pm) {
                $this->deleteSitemapCache($post_type . '_' . $pm->meta_value, $pm->post_id);
                $this->deleteSitemapCache($post_type . '_' . $pm->meta_value . '_static', $pm->post_id);
            }
        }
    }

    public function cacheAllSitemaps()
    {

        $posts = Helper::sortAllPostsByPostType();
        $posts['category'] = Helper::getWpCategories();


        $filtered_posts = apply_filters('rsosesu-filter_posts_by_options', $posts);

        $post_types = Helper::getAllPostTypes();

        foreach ($post_types as $post_type) {

            $post_type_permalinks = isset($filtered_posts[$post_type]) ? $filtered_posts[$post_type] : null;

            if (!$post_type_permalinks) {
                continue;
            }


            $url_per_page = max(1, (int) Helper::getOption('sitemap_url_per_page'));
            $permalinks_chunk = array_chunk($post_type_permalinks, $url_per_page);

            foreach ($permalinks_chunk as $pc_key => $pc_value) {
                $page = $pc_key + 1;

                $cache_type = $post_type . '_' . $page;

                $permalinks = $this->getSitemapCache(function (CacheItem $item) use ($permalinks_chunk, $page) {
                    $item->expiresAfter((int) Helper::getOption('sitemap_caching_limit'));
                    return Helper::extendWpPosts(isset($permalinks_chunk[$page - 1]) ? $permalinks_chunk[$page - 1] : $permalinks_chunk[0], Helper::getOption('sm_dynamic_source') == 'html');
                }, $cache_type);

                foreach ($permalinks as $permalink) {

                    if (!get_post_meta($permalink['post_id'], '_rsosesu_sitemap_' . $post_type . '_page', true)) {

                        add_post_meta($permalink['post_id'], '_rsosesu_sitemap_' . $post_type . '_page', $page);
                    } else {
                        update_post_meta($permalink['post_id'], '_rsosesu_sitemap_' . $post_type . '_page', $page);
                    }
                }
            }
        }
    }


    public function resetSitemapCaches()
    {
        $this->deleteAllSitemapCaches();
        $this->cacheAllSitemaps();
        return $this;
    }
}
