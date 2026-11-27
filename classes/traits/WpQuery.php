<?php

namespace Raschgroup\SeoSuite\traits;

use Raschgroup\SeoSuite\Caching;
use Raschgroup\SeoSuite\CacheItem;

trait WpQuery
{

    public static function getWpPosts()
    {
        return get_posts();
    }
    public static function getWpPages()
    {
        return get_pages();
    }


    public static function getPostsOfType($post_type)
    {

        $wp_query = new \WP_Query(
            array(
                'posts_per_page' => -1,
                'post_status' => 'publish',
                'post_type' => $post_type
            )
        );

        return $wp_query->posts;
    }
    public static function getPublishedWpPosts()
    {

        $wp_query = new \WP_Query(
            array(
                'posts_per_page' => -1,
                'post_status' => 'publish',
                'post_type' => 'any'
            )
        );

        return $wp_query->posts;
    }

    public static function sortAllPostsByPostType()
    {

        $posts = self::getPublishedWpPosts();

        $sortedPosts = array();

        if ($posts && !empty($posts)) {

            foreach ($posts as $post) {

                $post->permalink = get_permalink($post->ID);

                $sortedPosts[$post->post_type][] = $post;
            }
        }


        return $sortedPosts;
    }


    public static function extendWpPosts($posts, $with_curl = false)
    {

        $extendedPermalinks = array();

        $cache = new Caching();

        $responses=null;

        if ($with_curl) {

            $permalinks = array_map(function ($post) {

                return $post->permalink;
            }, $posts);

            $multiCurl = self::doMultiRequests($permalinks);

            $responses = $multiCurl['responses'];
        }


        foreach ($posts as $post) {

            $permalink = $post->permalink;
            $post_id = property_exists($post, 'cat_ID') ? $post->cat_ID : $post->ID;
            $post_modified = $post->post_modified;
            $postModifiedDate = date_create_immutable((string)$post_modified, wp_timezone());
            $postModifiedIso = $postModifiedDate
                ? wp_date('c', $postModifiedDate->getTimestamp())
                : wp_date('c');

            if (!self::hasHypertextProtocol($permalink)) {
                continue;
            }


            if (self::isInLinksArray($permalink, $extendedPermalinks)) {
                continue;
            }

            $curl = null;

            if ($with_curl) {

                $curl = $cache->getCurlCache($post_id, function (CacheItem $item) use ($responses, $permalink) {
                    $item->expiresAfter(RSOSESU_HOUR);
                    $matches = array_values(array_filter($responses, function ($response) use ($permalink) {
                        return $response['url'] === $permalink;
                    }));
                    return $matches[0] ?? null;
                });
            }


            $extendedPermalinks[] = array(
                'href' => $permalink,
                'rel' => null,
                'parent' => self::$baseurl,
                'post_id' => $post_id,
                'post_modified' => $postModifiedIso,
                'post_content' => $post->post_content,
                'curlData' => $curl,
                'post_title' => property_exists($post, 'cat_name') ? $post->cat_name : $post->post_title,
                'comment_count' => property_exists($post, 'comment_count') ? max(0, (int) $post->comment_count) : 0,

            );
        }

        return $extendedPermalinks;
    }


    public static function getWpCategories()
    {
        $categories = get_categories();

        foreach ($categories as $key => $category) {
            $categories[$key]->permalink = get_category_link($category->cat_ID);
        }

        return $categories;
    }


    public static function getCptTypes()
    {

        $args = array(
            'public' => true,
            '_builtin' => false,
        );

        $output = 'names'; // names or objects, note names is the default
        $operator = 'and'; // 'and' or 'or'

        return get_post_types($args, $output, $operator);
    }


    public static function getAllPostTypes()
    {


        $args = array(
            'public' => true,
        );

        $output = 'names'; // names or objects, note names is the default
        $operator = 'and'; // 'and' or 'or'

        $post_types = get_post_types($args, $output, $operator);


        if (isset($post_types['attachment'])) {
            unset($post_types['attachment']);
        }

        if (!isset($post_types['category'])) {
            $post_types['category'] = 'category';
        }


        return $post_types;
    }


    public static function getPostCommentsCount($post_id)
    {
        return (int) get_comments(
            array(
                'post_id' => (int) $post_id,
                'status' => 'approve',
                'count' => true,
            )
        );
    }


    public static function getTotalCommentsCount()
    {

        $counts = wp_count_comments();

        return (int)$counts->approved;
    }

    public static function getPostTypeCommentsCount($post_type)
    {

        return (int) get_comments(
            array(
                'post_type' => sanitize_key($post_type),
                'status' => 'approve',
                'count' => true,
            )
        );
    }


    public static function getMaxPostTypeCommentsCount($post_type)
    {
        $post_type = sanitize_key($post_type);
        if ($post_type === '' || $post_type === 'category') {
            return 0;
        }

        $query = new \WP_Query(
            array(
                'post_type' => $post_type,
                'post_status' => 'publish',
                'posts_per_page' => 1,
                'orderby' => 'comment_count',
                'order' => 'DESC',
                'fields' => 'ids',
                'no_found_rows' => true,
                'ignore_sticky_posts' => true,
            )
        );

        if (empty($query->posts)) {
            return 0;
        }

        return max(0, (int) get_post_field('comment_count', (int) $query->posts[0]));
    }


    public static function calculateCommentPriority($comment_count, $max_comment_count, $fallback = 0.5)
    {
        $comment_count = max(0, (int) $comment_count);
        $max_comment_count = max(0, (int) $max_comment_count);
        $fallback = min(1.0, max(0.0, (float) $fallback));

        if ($max_comment_count === 0) {
            return number_format($fallback, 1, '.', '');
        }

        $priority = min(1.0, max(0.0, $comment_count / $max_comment_count));

        return number_format(round($priority, 1), 1, '.', '');
    }


    public static function calculatePostTypePriority($post_type)
    {

        $total_comments = self::getTotalCommentsCount();
        $comment_count = self::getPostTypeCommentsCount($post_type);

        if ($total_comments <= 0) {
            return 0.0;
        }

        return min(1.0, max(0.0, round($comment_count / $total_comments, 1)));
    }


    public static function getPostMetaWithMetaKey($meta_key)
    {
        global $wpdb;
        $meta_key = sanitize_key($meta_key);
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Retrieves rows for the plugin's bounded internal metadata maintenance.
        return $wpdb->get_results($wpdb->prepare(
            'SELECT * FROM %i WHERE meta_key = %s',
            $wpdb->postmeta,
            $meta_key
        ));
    }
}
