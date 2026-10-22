<?php

namespace Raschgroup\SeoSuite\traits;

use DateTime;

trait HtmlParser
{

    public static $anchors = array();


    public static function extendAnchorTags($anchors, $withCurl)
    {

        $linkTags = $anchors;

        $links = array();

        foreach ($linkTags as $linkTag) {

            $href = $linkTag->getAttribute('href');
            $rel = $linkTag->getAttribute('rel');

            if (!self::hasHypertextProtocol($href)) {
                continue;
            }

            $exists = false;

            foreach ($links as $l_key => $l_value) {
                if (rtrim($l_value['href'], '/') == rtrim($href, '/')) {
                    $links[$l_key]['frequent']++;
                    $exists = true;
                };
            }

            if ($exists) {
                continue;
            }


            $links[] = array(
                'href' => $href,
                'rel' => $rel,
                'parent' => self::$baseurl,
                'frequent' => 1

            );
        }

        if ($withCurl) {
            $urls = array_map(function ($link) {
                return $link['href'];
            }, $links);

            $multiResponse = self::doMultiRequests($urls);
            $responses = $multiResponse['responses'];

            $links = array_map(function ($link) use ($responses) {

                $href = $link['href'];

                $matches = array_values(array_filter($responses, function ($response) use ($href) {
                    return $response['url'] === $href;
                }));
                $link['curlData'] = $matches[0] ?? null;

                return $link;
            }, $links);
        }


        return $links;
    }
    public static function getAnchorTags($withCurl = false, $domStructure = null)
    {

        $dom = $domStructure ? $domStructure : self::$dom;

        if (!$dom) {
            return array();
        }


        $linkTags = $dom->getElementsByTagName('a');


        $links = self::extendAnchorTags($linkTags, $withCurl);

        self::$anchors = $links;

        return $links;
    }


    public static function getAnchorsRecursive($links, $recursively = false)
    {

        $toSaveLinks = array();


        foreach ($links as $link) {


            $curl = $link['curlData'] ?? null;


            if (!is_array($curl) || empty($curl['status'])) {
                continue;
            }


            $dom = self::loadHtmlDom($curl['body']);

            $linkTags = $dom->getElementsByTagName('a');

            if (!$linkTags || empty($linkTags)) {
                continue;
            }


            foreach ($linkTags as $linkTag) {

                $href = $linkTag->getAttribute('href');
                $rel = $linkTag->getAttribute('rel');

                if (!self::hasHypertextProtocol($href)) {
                    continue;
                }


                if (self::isInLinksArray($href, self::$anchors) || self::isInLinksArray($href, $toSaveLinks)) {
                    continue;
                }


                if (self::isCanonicalOrNoIndex($rel)) {
                    continue;
                }

                if (!self::isInHost($href, self::$baseurl)) {

                    continue;
                }


                $curl = self::curl($href);

                if (!$curl['status']) {
                    continue;
                }



                $toSaveLinks[] = array(
                    'href' => $href,
                    'rel' => $rel,
                    'curlData' => $curl,
                    'parent' => $link

                );
            }
        }


        if (!empty($toSaveLinks)) {
            self::$anchors = array_merge(self::$anchors, $toSaveLinks);

            if ($recursively) {
                self::getAnchorsRecursive($toSaveLinks);
            }
        }
    }

    public static function getSubAnchors($anchors, $parentAnchor)
    {

        return array_filter($anchors, function ($anchor) use ($parentAnchor) {

            $anchor['parent'] == $parentAnchor;
        });
    }



    public static function isNews($date)
    {

        $now = new DateTime();

        $lm = new \DateTime($date);
        return $lm->diff($now)->days < 2;
    }




















    public static function getImgTags($domStructure = null, $baseUrl = null, $asArray = false)
    {

        $dom = $domStructure ? $domStructure : self::$dom;
        $baseurl = $baseUrl ? $baseUrl : self::$baseurl;

        if (!$dom) {
            return array();
        }

        $srcs = array();

        $imgs = $dom->getElementsByTagName('img');
        foreach ($imgs as $img) {
            $src = $img->getAttribute('src');
            $title = $img->getAttribute('title');
            $alt = $img->getAttribute('alt');
            if (!empty($src)) {
                $tagSrc = self::hasHypertextProtocol($src) ? $src : $baseurl . $src;
                $image_size = @getimagesize($tagSrc);
                $image_id = attachment_url_to_postid($tagSrc);
                $srcs[] = $asArray ? array(
                    'src' => $tagSrc,
                    'title' => $title ? $title : get_the_title($image_id),
                    'alt' => $alt ? $alt : get_post_meta($image_id, '_wp_attachment_image_alt', true),
                    'image_size' => $image_size
                ) : $tagSrc;
            }
        }

        return $srcs;
    }


    public static function getLinkTags($domStructure = null)
    {

        $dom = $domStructure ? $domStructure : self::$dom;

        if (!$dom) {
            return array();
        }

        $links = array();

        $linkTags = $dom->getElementsByTagName('link');

        foreach ($linkTags as $linkTag) {

            $href = $linkTag->getAttribute('href');
            $rel = $linkTag->getAttribute('rel');
            $hrefLang = $linkTag->getAttribute('hreflang');

            $links[] = array(
                'href' => $href,
                'rel' => $rel,
                'hrefLang' => $hrefLang
            );
        }

        return $links;
    }







    public static function getVideoTags($domStructure = null)
    {

        $dom = $domStructure ? $domStructure : self::$dom;

        if (!$dom) {
            return array();
        }

        $videos = array();

        $videoTags = $dom->getElementsByTagName('video');



        foreach ($videoTags as $videoTag) {

            $sources = $videoTag->getElementsByTagName('source');
            $videoSrc = array();
            if ($sources) {
                foreach ($sources as $source) {
                    $videoSrc[] = array(
                        'src' => $source->getAttribute('src'),
                        'type' => $source->getAttribute('type')
                    );
                }
            }


            $title = $videoTag->getAttribute('title');
            $poster = $videoTag->getAttribute('poster');
            $description = $videoTag->textContent;

            $videos[] = array(
                'videoSrc' => $videoSrc,
                'title' => $title,
                'poster' => $poster,
                'description' => $description
            );
        }

        return $videos;
    }



}
