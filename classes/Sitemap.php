<?php

namespace Raschgroup\SeoSuite;


use Exception;
use Raschgroup\SeoSuite\Helper;
use DOMDocument;
use Raschgroup\SeoSuite\Caching;

use XSLTProcessor;
use Raschgroup\SeoSuite\xml\XmlGenerator;
use Raschgroup\SeoSuite\CacheItem;

class Sitemap
{



    private static ?string $xslStylesheet = RSOSESU_PLUGIN_URL . 'sitemap.xsl';


    public  function __construct(){
        add_action('rsosesu-render_sitemap_dynamically',array($this,'generateSitemapDynamically'));
        add_filter('rsosesu-generate_sitemaps',function(){
            try {

                $header = null;
                $body = null;
                $error = false;

                $is_writable = wp_is_writable(RSOSESU_PLUGIN_DIR);


                if (!$is_writable) {
                    $header = 'Generate Xml failed';
                    $body = '<p><strong>' . RSOSESU_PLUGIN_DIR . '</strong> is not writable.<br>In order to be able to generate the XML or PDF files, the path <i class="fa fa-info-circle" title="' . RSOSESU_PLUGIN_DIR . '" ></i><span class="info-bubble bg-info"></span> must be writable</p>';
                    $error = true;
                } else {


                    $posts = Helper::sortAllPostsByPostType();
                    $posts['category'] = Helper::getWpCategories();

                    $filtered_posts = apply_filters('rsosesu-filter_posts_by_options',$posts);
                    $url_per_page = max(1, (int) Helper::getOption('sitemap_url_per_page'));
                    $type_count = array();


                    foreach ($filtered_posts as $key => $value) {


                        $i = 1;
                        if (count($value) > $url_per_page) {

                            $pages = array_chunk($value, $url_per_page);
                            $pages_count = count($pages);

                            while ($i <= $pages_count) {

                                self::generateSitemapFromLinks($pages[$i - 1], $key, $key . '-sitemap-' . $i, RSOSESU_PLUGIN_DIR, $i);

                                $i++;
                            }
                        } else {
                            self::generateSitemapFromLinks($value, $key, $key . '-sitemap');
                        }

                        $type_count[$key] = $i;
                    }


                    self::generateIndexSitemap($filtered_posts);


                    $body['links'][] = self::getSitemapDownloadLink('index', RSOSESU_PLUGIN_URL);


                    foreach ($type_count as $tc_key => $tc_value) {
                        $i = 1;

                        if ($tc_value == 1) {
                            $body['links'][] = self::getSitemapDownloadLink($tc_key, RSOSESU_PLUGIN_URL);
                        } else {
                            while ($i <= $tc_value) {
                                $body['links'][] = self::getSitemapDownloadLink($tc_key, RSOSESU_PLUGIN_URL, $i);
                                $i++;
                            }
                        }
                    }
                }


                return array('body' => $body, 'header' => $header, 'error' => $error);
            } catch (Exception $e) {
                return $e;
            }
        });

        add_filter('rsosesu-deactivate_sitemaps',function(){
            try {
                $old_settings = get_option('rsosesu_options', array());
                if (!is_array($old_settings)) {
                    $old_settings = array();
                }
                $old_settings['rsosesu_disable_wp_sitemap'] = true;
                update_option('rsosesu_options', $old_settings);

                return true;
            } catch (Exception $e) {
                return $e;
            }
        });
    }
    private static function setPHPini()
    {
        // Resource limits remain under control of the WordPress host.
    }
    public static function generateSitemapFromLinks($links, $post_type, $name = 'sitemap', $path = RSOSESU_PLUGIN_DIR, $page = 1)
    {

        self::setPHPini();

        $cache = new Caching();

        $cache_type = $post_type . '_' . $page;

        if(Helper::getOption('sm_static_source')!==Helper::getOption('sm_dynamic_source')){
            $cache_type .= '_static';
        }

       

        $links = $cache->getSitemapCache(function (CacheItem $item) use ($links) {
            $item->expiresAfter((int)Helper::getOption('sitemap_caching_limit'));
            return Helper::extendWpPosts($links, Helper::getOption('sm_static_source') == 'html');;
        }, $cache_type);


        self::generateSitemap($links, $name, $path, $post_type);
    }


    public static function generateSitemapFromUrl($name = 'sitemap', $path = RSOSESU_PLUGIN_DIR)
    {

        self::setPHPini();

        $indexPageLinks = Helper::getAnchorTags(true);
        $inheritLinks = Helper::filterInheritPages($indexPageLinks, Helper::$baseurl);
        $indexedLinks = Helper::filterNoindexCanonicalPages($inheritLinks);
        Helper::$anchors = $indexedLinks;

        Helper::getAnchorsRecursive($indexedLinks, true);

        $anchors = Helper::$anchors;

        self::generateSitemap($anchors, $name, $path);
    }

    private static function generateSitemap($anchors, $name, $path, $post_type = null)
    {


        $xmlStructureArray = self::getXmlStructureArray($anchors, $post_type);


        XmlGenerator::generateXmlFromArray('urlset', $xmlStructureArray, $name, $path, true);
    }


    private static function getXmlStructureArray($anchors, $post_type, $dynamicaly = false)
    {

        $xmlStructureArray = array(
            '@attributes' => array(
                'xmlns:xsi' => "http://www.w3.org/2001/XMLSchema-instance",
                'xmlns:image' => "http://www.google.com/schemas/sitemap-image/1.1",
                'xsi:schemaLocation' => "http://www.sitemaps.org/schemas/sitemap/0.9 http://www.sitemaps.org/schemas/sitemap/0.9/sitemap.xsd http://www.google.com/schemas/sitemap-image/1.1 http://www.google.com/schemas/sitemap-image/1.1/sitemap-image.xsd",
                'xmlns' => "http://www.sitemaps.org/schemas/sitemap/0.9",
                'xmlns:xhtml' => $dynamicaly ? "http://www.w3.org/1999/xhtml" : "http://www.w3.org/TR/xhtml11/xhtml11_schema.html"
            ),

        );


        $calculate_priority_enabled = Helper::getOption('pr_method') == 'comment';

        $cf_home = Helper::getOption('cf_home');
        $pr_home = Helper::getOption('pr_home');

        $cf_post_type = Helper::getOption('cf_' . $post_type);

        $default_pr_post_type = Helper::getOption('pr_' . $post_type);


        $pr_post_type = $calculate_priority_enabled ? Helper::calculatePostTypePriority($post_type) : $default_pr_post_type;

        if ($anchors && !empty($anchors)) {

            foreach ($anchors as $anchor) {

                $curl = $anchor['curlData'] ?? null;

                $has_curl = !is_null($curl);


                $dom = null;
                $images = array();
                
                $links = array();
                $videos = array();

                if ($has_curl) {
                    $dom =  Helper::loadHtmlDom($curl['body']);
                } elseif (!empty($anchor['post_content'])) {
                    Helper::loadHtmlDom($anchor['post_content']);
                }

                $images = Helper::getImgTags($dom, $anchor['href']);
                
                $links = Helper::getLinkTags($dom);
                $videos = Helper::getVideoTags($dom);



                $thumbnail_url = get_the_post_thumbnail_url($anchor['post_id']);

                if ($thumbnail_url) {
                    $images[] = $thumbnail_url;
                }



                $post_id = $anchor['post_id'];

                $is_home = get_option('page_on_front') == $post_id;



                $urlArray = array(
                    'loc' => $anchor['href']
                );


                $urlArray['lastmod'] = $anchor['post_modified'];
                $urlArray['changefreq'] = $is_home ? $cf_home : $cf_post_type;
                $urlArray['priority'] = $is_home ? $pr_home : $pr_post_type;


                if ($images && !empty($images)) {
                    foreach ($images as $image) {
                        $urlArray['image:image'][] = array(
                            'image:loc' => $image
                        );
                    }
                }


                if ($videos && !empty($videos)) {
                    foreach ($videos as $video) {
                        $urlArray['video:video'][] = array(
                            'video:thumbnail_loc' => $video['poster'],
                            'video:title' => $video['title'],
                            'video:description' => $video['description'],
                            'video:player_loc' => $video['videoSrc']
                        );
                    }
                }


                if ($links && !empty($links)) {
                    foreach ($links as $link) {
                        if ($link['rel'] == 'alternate') {
                            $urlArray['xhtml:link'][] = array(
                                '@attributes' => array(
                                    'rel' => 'alternate',
                                    'hreflang' => $link['hrefLang'],
                                    'href' => $link['href']
                                )
                            );
                        }
                    }
                }



                if ($has_curl) {
                    if (isset($curl['header']['link']) && !empty($curl['header']['link'])) {
                        $headerLink = $curl['header']['link'];
                        $headerLinks = explode(',', $headerLink);
                        if ($headerLinks && !empty($headerLinks)) {
                            foreach ($headerLinks as $hlValue) {
                                $headerUrls = explode(';', $hlValue);

                                $urlArray['xhtml:link'][] = array(
                                    '@attributes' => array(
                                        'rel' => 'alternate',
                                        'hreflang' => str_replace('"', '', explode('=', $headerUrls[2])[0]),
                                        'href' => $headerUrls[0]
                                    )
                                );
                            }
                        }
                    }
                }


                $xmlStructureArray['url'][] = $urlArray;
            }
        }

        return $xmlStructureArray;
    }


    public static function getSitemapDownloadLink($key, $path, $page = null)
    {

        $sitemapName = '';
        $sitemapPath = '';

        if ($key == 'index') {
            $sitemapName = 'index';
            $sitemapPath = $path . '/sitemap_index.xml';
        } else {
            $sitemapName = $key;

            $sitemapPath = $page ? $path . '/' . $key . '-sitemap-' . $page . '.xml' : $path . '/' . $key . '-sitemap.xml';
        }


        return [
            'sitemap_path'=>$sitemapPath,
            'sitemap_name'=>$sitemapName,
            'sitemap_suffix'=>$key !== 'index' ? $page : '' 
        ];
    }


    public static function generateIndexSitemap($posts, $filePath = RSOSESU_PLUGIN_DIR, $filename = 'sitemap_index')
    {

        $xmlString = self::getIndexXmlString($posts, false);

        $dom = new DOMDocument;
        $dom->preserveWhiteSpace = false;
        $dom->loadXML($xmlString);

        $dom->save($filePath . '/' . $filename . '.xml');
    }


    private static function getXmlString($array)
    {

        $xmlString = '<?xml version="1.0" encoding="UTF-8"?><?xml-stylesheet type="text/xsl" href="' . self::$xslStylesheet . '"?>';

        $xmlString .= '<urlset ';

        $attributes = array_filter($array, function ($key) {
            return $key == '@attributes';
        }, ARRAY_FILTER_USE_KEY);

        if ($attributes && !empty($attributes)) {
            $attributes = array_values($attributes)[0];

            foreach ($attributes as $attrKey => $attrVal) {
                $xmlString .= ' ' . $attrKey . '="' . $attrVal . '" ';
            }
        }
        $xmlString .= ' >';




        $urls = array_filter($array, function ($key) {
            return $key == 'url';
        }, ARRAY_FILTER_USE_KEY);

        if ($urls && !empty($urls)) {

            $urls = array_values($urls)[0];

            foreach ($urls as $url) {

                $xmlString .= '<url>';
                $xmlString .= '<loc>';
                $xmlString .= isset($url['loc']) ? htmlspecialchars($url['loc']) : '';
                $xmlString .= '</loc>';

                $xhtmls = isset($url['xhtml:link']) ? $url['xhtml:link'] : null;
                $images = isset($url['image:image']) ? $url['image:image'] : null;
                $videos = isset($url['video:video']) ? $url['video:video'] : null;

                $xmlString .= self::getLastModString($url['lastmod']);
                $xmlString .= self::getChangeFrequencyString($url['changefreq']);
                $xmlString .= self::getPriorityString($url['priority']);

                if ($images && !empty($images)) {
                    $xmlString .= self::getImageString($images);
                }

                if ($videos && !empty($videos)) {
                    $xmlString .= self::getVideoString($videos);
                }

                if ($xhtmls && !empty($xhtmls)) {
                    $xmlString .= self::getXhtmlString($xhtmls);
                }


                $xmlString .= '</url>';
            }
        }

        $xmlString .= '</urlset>';

        return $xmlString;
    }

    private static function getLastModString($lm)
    {
        return '<lastmod>' . $lm . '</lastmod>';
    }
    private static function getChangeFrequencyString($cf)
    {

        return '<changefreq>' . $cf . '</changefreq>';
    }
    private static function getPriorityString($pr)
    {

        return '<priority>' . $pr . '</priority>';
    }

    private static function getVideoString($videos)
    {
        $xmlString = '';


        foreach ($videos as $video) {
            $xmlString .= '<video:video>';

            $xmlString .= '<video:thumbnail_loc>' . htmlspecialchars($video['video:thumbnail_loc']) . '</video:thumbnail_loc>';
            $xmlString .= '<video:title>' . $video['video:title'] . '</video:title>';
            $xmlString .= '<video:description>' . $video['video:description'] . '</video:description>';
            $xmlString .= '<video:player_loc>' . $video['video:player_loc'] . '</video:player_loc>';

            $xmlString .= '</video:video>';
        }

        return $xmlString;
    }
    private static function getImageString($images)
    {

        $xmlString = '';
        foreach ($images as $image) {

            $xmlString .= '<image:image>';

            $xmlString .= '<image:loc>' . htmlspecialchars($image['image:loc']) . '</image:loc>';

            $xmlString .= '</image:image>';
        }

        return $xmlString;
    }

    private static function getXhtmlString($xhtmls)
    {
        $xmlString = '';
        foreach ($xhtmls as $xhtml) {

            $xmlString .= '<xhtml:link ';
            $attributes = isset($xhtml['@attributes']) ? $xhtml['@attributes'] : null;

            if ($attributes && !empty($attributes)) {
                $rel = $attributes['rel'];
                $hreflang = $attributes['hreflang'];
                $href = $attributes['href'];

                $xmlString .= ' rel="' . $rel . '" hreflang="' . $hreflang . '" href="' . htmlspecialchars($href) . '"';
            }

            $xmlString .= ' />';
        }

        return $xmlString;
    }

    public static function getIndexXmlString($posts, $withStylesheet = true)
    {

        $xmlString = '<?xml version="1.0" encoding="UTF-8"?>';

        if ($withStylesheet) {
            $xmlString .= '<?xml-stylesheet type="text/xsl" href="' . self::$xslStylesheet . '"?>';
        }

        $xmlString .= '<sitemapindex
          xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"
          xmlns:mobile="http://www.google.com/schemas/sitemap-mobile/1.0"
          xmlns:xhtml="http://www.w3.org/1999/xhtml"
          xmlns:video="http://www.google.com/schemas/sitemap-video/1.1"
          xmlns:news="http://www.google.com/schemas/sitemap-news/0.9">';

        $url_per_page = max(1, (int) Helper::getOption('sitemap_url_per_page'));
        foreach ($posts as $key => $post) {
            if (!is_array($post) || $post === array()) {
                continue;
            }
            $i = 1;
            if (count($post) > $url_per_page) {

                $pages = array_chunk($post, $url_per_page);
                $pages_count = count($pages);

                while ($i <= $pages_count) {
                    $sitemap_url = site_url('sitemap-' . $key . '-' . $i . '.xml');
                    $xmlString .= '<sitemap><loc>' . $sitemap_url . '</loc><lastmod>' . wp_date('c') . '</lastmod></sitemap>';
                    $i++;
                }
            } else {
                $sitemap_url = site_url('sitemap-' . $key . '.xml');
                $xmlString .= '<sitemap><loc>' . $sitemap_url . '</loc><lastmod>' . wp_date('c') . '</lastmod></sitemap>';
            }
        }

        $xmlString .= '</sitemapindex>';

        return $xmlString;
    }
    public static function generateSitemapDynamically($type, $page = 1)
    {


        self::setPHPini();
        $page = max(1, (int) $page);

        $posts = Helper::sortAllPostsByPostType();
        $posts['category'] = Helper::getWpCategories();


        $filtered_posts = apply_filters('rsosesu-filter_posts_by_options',$posts);
        $format_setting = Helper::getOption('html_format');

        $dom = null;
        $xmlString = null;


        $html = $format_setting && class_exists('XSLTProcessor');

        $cache = new Caching();


        if ($type == 'index') {


            $xmlString = self::getIndexXmlString($filtered_posts);
        } else {
            if (!isset($filtered_posts[$type]) || !is_array($filtered_posts[$type]) || $filtered_posts[$type] === array()) {
                status_header(404);
                return;
            }

            $post_type_permalinks = $filtered_posts[$type];


            $url_per_page = max(1, (int) Helper::getOption('sitemap_url_per_page'));
            $permalinks_chunk = array_chunk($post_type_permalinks, $url_per_page);

            if (!isset($permalinks_chunk[$page - 1])) {
                status_header(404);
                return;
            }

            $cache_type = $type . '_' . $page;

            $permalinks = $cache->getSitemapCache(function (CacheItem $item) use ($permalinks_chunk, $page) {
                $item->expiresAfter((int)Helper::getOption('sitemap_caching_limit'));
                return Helper::extendWpPosts($permalinks_chunk[$page - 1], Helper::getOption('sm_dynamic_source') == 'html');
            }, $cache_type);

            foreach ($permalinks as $permalink) {

                if (!get_post_meta($permalink['post_id'], '_rsosesu_sitemap_' . $type . '_page', true)) {

                    add_post_meta($permalink['post_id'], '_rsosesu_sitemap_' . $type . '_page', $page);
                } else {
                    update_post_meta($permalink['post_id'], '_rsosesu_sitemap_' . $type . '_page', $page);
                }
            }


            $xmlStructureArray = self::getXmlStructureArray($permalinks, $type, !$html);

            $xmlString = self::getXmlString($xmlStructureArray);
        }



        if ($xmlString) {


            $dom = new DOMDocument;
            $dom->preserveWhiteSpace = false;
            $dom->loadXML($xmlString);
            $dom->formatOutput = true;


            if (!$html) {
                header('Content-Type: text/xml; charset=utf-8');
                // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- DOMDocument produces the XML response.
                echo $dom->saveXML();
            } else {

                //IF HTML OUTPUT

                $xsl_doc = new DOMDocument();
                $xsl_doc->load(RSOSESU_PLUGIN_DIR . 'sitemap.xsl');

                $proc = new XSLTProcessor();
                $proc->importStylesheet($xsl_doc);
                $output = $proc->transformToDoc($dom);


                // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- XSLTProcessor produces the sitemap response.
                echo $output->saveXML();
            }
        }
    }
}
