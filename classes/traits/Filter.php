<?php

namespace Raschgroup\SeoSuite\traits;

trait Filter
{

    public static function filterInheritPages($urls, $baseurl)
    {
        return array_filter($urls, function ($url) use ($baseurl) {
            return self::isInHost($url['href'], $baseurl);
        });

    }

    public static function isInHost($url, $baseurl)
    {

        $host = wp_parse_url($baseurl, PHP_URL_HOST);
        $host = str_replace('www.', '', $host);

        return strpos($url, $host) !== false;
    }


    public static function filterNoindexCanonicalPages($urls)
    {
        return array_filter($urls, function ($url) {
            $rel = $url['rel'];
            return !strpos($rel, 'canonical') && !strpos($rel, 'noindex');

        });

    }


    public static function isInLinksArray($url, $links)
    {
        return !empty(
            array_filter(
                $links,
                function ($link) use ($url) {
                    return rtrim($link['href'], '/') == rtrim($url, '/');
                }
            )
            );
    }

    public static function hasHypertextProtocol($href)
    {
        return strpos($href, 'https') !== false || strpos($href, 'http') !== false;
    }


    public static function isCanonicalOrNoIndex($rel)
    {

        return strpos($rel, 'canonical') !== false || strpos($rel, 'noindex') !== false;
    }


    public static function filterPostsByPluginOptions($posts)
    {


        $post_types_setting = self::getOption('inc_types');
        $excluded_categories_setting = self::getOption('ex_cats');
        $excluded_posts_setting = self::getOption('ex_posts');



        $filtered_posts = array_filter($posts, function ($key) use ($post_types_setting) {
            return is_array($post_types_setting) && in_array($key, $post_types_setting);
        }, ARRAY_FILTER_USE_KEY);


        if (isset($filtered_posts['category'])) {
            $filtered_posts['category'] = array_filter($filtered_posts['category'], function ($category) use ($excluded_categories_setting) {
                if (!is_array($excluded_categories_setting)) {
                    return true;
                }

                return !in_array($category->slug, $excluded_categories_setting);
            });
        }


        foreach ($filtered_posts as $key => $value) {

            if (is_array($value)) {

                if ($key == 'category') {
                    continue;
                }

                $filtered_posts[$key] = array_filter($filtered_posts[$key], function ($post) use ($excluded_posts_setting) {
                    return !in_array($post->ID, explode(',', $excluded_posts_setting));
                });

                $filtered_posts[$key] = array_filter($filtered_posts[$key], function ($post)  {
                    $rsosesu_meta=get_post_meta($post->ID,'_rsosesu_meta',true);

                    if(!is_array($rsosesu_meta)||!isset($rsosesu_meta['disable_sitemap'])){
                        return true;
                    }
                   
                    return  $rsosesu_meta['disable_sitemap']==false;
                });
            }
        }

        return $filtered_posts;
    }

    

}
