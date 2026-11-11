<?php

namespace Raschgroup\SeoSuite\xml;

use Exception;
use Raschgroup\SeoSuite\Helper;
use Raschgroup\SeoSuite\ReportDownload;
use Raschgroup\SeoSuite\xml\Array2XML;
use Raschgroup\SeoSuite\xml\XML2Array;

class XmlGenerator
{

    public  function __construct(){
        add_filter('rsosesu-generate_xml',function($request){
            try {
                $postIds = $this->requestedPostIds($request);

                $header = null;
                $body = null;

                $is_writable = wp_is_writable(ReportDownload::directory());

                if (!$is_writable) {

                    $header = 'Generate Xml failed';
                    $body = '<p>The private report directory is not writable.</p>';
                } else {
                    if (count($postIds) === 1) {
                        $body = $this->exportPostReportsAsXml($postIds[0]);
                        $header = 'PostDetailsXml is generated';
                        $filename = 'post-details';
                    } elseif ($postIds !== array()) {
                        $body = $this->exportSelectedReportsAsXml($postIds);
                        $header = 'SelectedCrawlerReportsXml is generated';
                        $filename = 'crawler-selection';
                    } else {
                        $body = $this->exportAllReportsAsXml();
                        $header = 'CrawlerReportsXml is generated';
                        $filename = 'crawler-reports';
                    }
                }

                return array(
                    'body' => $body,
                    'header' => $header,
                    'download_url' => isset($filename) ? ReportDownload::url($filename, 'xml') : null,
                    'filename' => isset($filename) ? $filename . '.xml' : null,
                );
            } catch (\Throwable $e) {
                return new \WP_Error('xml_generation_failed', $e->getMessage(), array('status' => 502));
            }
        });
    }
    public static function generateXmlFromArray(
        $root,
        $array,
        $filename,
        $filePath = '.',
        $download = false,
        $stylesheetUrl = null
    )
    {

        $xml = Array2XML::createXML($root, $array);

        if (is_string($stylesheetUrl) && $stylesheetUrl !== '') {
            $stylesheetType = preg_match('/\.xsl(?:[?#]|$)/i', $stylesheetUrl) === 1
                ? 'text/xsl'
                : 'text/css';
            $stylesheet = $xml->createProcessingInstruction(
                'xml-stylesheet',
                'type="' . $stylesheetType . '" href="' . esc_url_raw($stylesheetUrl) . '"'
            );
            $xml->insertBefore($stylesheet, $xml->documentElement);
        }

        $xml->save($filePath . '/' . $filename . '.xml');
    }


    public static function generateArrayFromXml($xmlFile)
    {
        $fileContent = file_get_contents($xmlFile);
        return XML2Array::createArray($fileContent);
    }



    public function exportAllReportsAsXml()
    {
        return $this->exportReportsAsXml(null, 'crawler-reports');
    }

    public function exportSelectedReportsAsXml(array $postIds)
    {
        return $this->exportReportsAsXml($postIds, 'crawler-selection');
    }

    private function exportReportsAsXml(?array $postIds, string $filename)
    {

        $posts = apply_filters('rsosesu-get_pages_seo', null, $postIds);
        if (is_wp_error($posts)) {
            // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Used only as an exception message.
            throw new Exception($posts->get_error_message());
        }

        $data = array(
            'metadata' => $this->reportMetadata('crawler-report'),
            'report' => array(),
        );
        if ($posts && !empty($posts)) {

            foreach ($posts as $p_key => $p_value) {
                foreach ($p_value as $pv_key => $pv_value) {
                    $criteria = $this->criteriaForXml($pv_value);
                    $summary = is_array($pv_value['premium_criteria_summary'] ?? null) ? $pv_value['premium_criteria_summary'] : array();
                    $data['report'][] = array(
                        'post_id' => $pv_value['post_id'],
                        'post_title' => $pv_value['post_title']['value'],
                        'post_type' => $p_key,
                        'description'=>$pv_value['has_description']['value'],
                        'keyword'=>$pv_value['has_keywords']['value'],
                        'post_content_words_count' => $pv_value['content_words_count']['value'],
                        'post_content_length' => $pv_value['content_length'],
                        'image_count' => count($pv_value['images']['value']),
                        'post_content_h1_count' => $pv_value['h1']['value'] ? count($pv_value['h1']['value']):0,
                        'post_content_h2_count' => $pv_value['h2']['value'] ? count($pv_value['h2']['value']):0,
                        'post_content_h3_count' => $pv_value['h3']['value'] ? count($pv_value['h3']['value']):0,
                        'post_content_h4_count' => $pv_value['h4']['value'] ? count($pv_value['h4']['value']):0,
                        'post_content_h5_count' => $pv_value['h5']['value'] ? count($pv_value['h5']['value']):0,
                        'post_content_h6_count' => $pv_value['h6']['value'] ? count($pv_value['h6']['value']):0,
                        'premium_score' => isset($pv_value['premium_score']) ? (int)$pv_value['premium_score'] : 0,
                        'quality_status' => (string)($summary['health'] ?? 'info'),
                        'critical_count' => (int)($summary['critical'] ?? 0),
                        'warning_count' => (int)($summary['warning'] ?? 0),
                        'good_count' => (int)($summary['good'] ?? 0),
                        'criteria' => array('count' => count($criteria), 'item' => $criteria),
                    );
                }
            }
        }


        $data['report'] = array_reverse($data['report']);

        $this->generateXmlFromArray('reports', $data, $filename, ReportDownload::directory());

        return $this->generateXmlDownloadLink($filename);
    }

    public function exportPostReportsAsXml($id)
    {

        $post_details = null;
        $images = array();
        $anchors = array();
        $metas = array();
        $h1 = array();
        $h2 = array();
        $links = array();
        $videos = array();
        $h3 = array();
        $h4 = array();
        $h5 = array();
        $h6 = array();
        $scripts = array();
        $has_description = false;
        $content_length = 0;
        $content_words_count = 0;
        $CURLINFO_TOTAL_TIME = 0;
        $CURLINFO_STARTTRANSFER_TIME = 0;
        $CURLINFO_REDIRECT_COUNT = 0;
        $post_title = null;
        $post_permalink = null;
        $post_id = 0;
        $has_keywords = false;
        $keywords = null;
        $keywords_usage_in_content = null;
        $descriptions = null;
        $premium_score = 0;
        $criteria_summary = array();
        $criteria = array();




        $post = get_post($id);

        $xml_array = array();

        if ($post) {

            $post->permalink = get_permalink($post->ID);
            $post_data = Helper::extendWpPosts([$post], false);
            $post_details = apply_filters('rsosesu-get_page_seo', $post_data[0], $post->post_type);
            if (is_wp_error($post_details)) {
                // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Used only as an exception message.
                throw new Exception($post_details->get_error_message());
            }


            $images = $post_details['images']['value'];
            $anchors = $post_details['anchors']['value'];
            $metas = $post_details['metas']['value'];
            $h1 = $post_details['h1']['value'];
            $h2 = $post_details['h2']['value'];
            $h3 = $post_details['h3']['value'];
            $h4 = $post_details['h4']['value'];
            $h5 = $post_details['h5']['value'];
            $h6 = $post_details['h6']['value'];
            $links = $post_details['links']['value'];
            $videos = $post_details['videos']['value'];
            $scripts = $post_details['scripts']['value'];
            $has_description = $post_details['has_description']['value'] ? 'true' : 'false';
            $content_length = $post_details['content_length'];
            $content_words_count = $post_details['content_words_count']['value'];
            $CURLINFO_TOTAL_TIME = $post_details['CURLINFO_TOTAL_TIME'];
            $CURLINFO_STARTTRANSFER_TIME = $post_details['CURLINFO_STARTTRANSFER_TIME'];
            $CURLINFO_REDIRECT_COUNT = $post_details['CURLINFO_REDIRECT_COUNT'];
            $post_title = $post_details['post_title']['value'];
            $post_permalink = $post_details['post_permalink'];
            $post_id = $post_details['post_id'];
            $has_keywords = $post_details['has_keywords']['value'] ? 'true' : 'false';
            $keywords = $post_details['keywords'];

            $keywords_usage_in_content = $post_details['keywords_usage_in_content']['value'];
            $descriptions = $post_details['descriptions'];
            $premium_score = isset($post_details['premium_score']) ? (int)$post_details['premium_score'] : 0;
            $criteria_summary = is_array($post_details['premium_criteria_summary'] ?? null) ? $post_details['premium_criteria_summary'] : array();
            $criteria = $this->criteriaForXml($post_details);
        }


        $xml_array['metadata'] = $this->reportMetadata('post-details');
        $xml_array['post_id'] = $post_id;
        $xml_array['post_title'] = $post_title;
        $xml_array['post_permalink'] = $post_permalink;
        $xml_array['has_description'] = $has_description;
        $xml_array['has_keywords'] = $has_keywords;
        $xml_array['premium_score'] = $premium_score;
        $xml_array['quality_status'] = (string)($criteria_summary['health'] ?? 'info');
        $xml_array['criteria_summary'] = array(
            'critical' => (int)($criteria_summary['critical'] ?? 0),
            'warning' => (int)($criteria_summary['warning'] ?? 0),
            'good' => (int)($criteria_summary['good'] ?? 0),
            'info' => (int)($criteria_summary['info'] ?? 0),
            'total' => (int)($criteria_summary['total'] ?? count($criteria)),
        );
        $xml_array['criteria'] = array('count' => count($criteria), 'item' => $criteria);


        if ($keywords && is_array($keywords) && !empty($keywords)) {
            $xml_array['keyword']['count'] = count($keywords);

            foreach ($keywords as $keyword) {


                $xml_array['keyword']['item'][] = array(
                    'content' => $keyword['value']
                );
            }
        } else {

            $xml_array['keywords'] = $keywords;
        }


        if ($descriptions && is_array($descriptions) && !empty($descriptions)) {
            $xml_array['description']['count'] = count($descriptions);

            foreach ($descriptions as $description) {


                $xml_array['description']['item'][] = array(
                    'content' => $description['value']
                );
            }
        } else {

            $xml_array['descriptions'] = $descriptions;
        }


        $xml_array['keywords_usage_in_content'] = $keywords_usage_in_content;
        $xml_array['content_length'] = $content_length;
        $xml_array['content_words_count'] = $content_words_count;
        $xml_array['total_fetch_time'] = $CURLINFO_TOTAL_TIME;
        $xml_array['first_byte_time'] = $CURLINFO_STARTTRANSFER_TIME;
        $xml_array['redirect_count'] = $CURLINFO_REDIRECT_COUNT;



        $xml_array['image']['count'] = count($images);
        foreach ($images as $image) {
            $src = !is_array($image) ? $image : (isset($image['src']) ? $image['src'] : null);
            $title = isset($image['title']) ? $image['title'] : null;
            $image_size = isset($image['image_size']) ? $image['image_size'] : null;

            $image_item = array(
                'src' => $src,
                'title' => $title
            );

            if ($image_size) {
                $image_item['size'] = $image_size[3];
                $image_item['type'] = $image_size['mime'];
            }


            $xml_array['image']['item'][] = $image_item;
        }



        $xml_array['anchor']['count'] = count($anchors);
        foreach ($anchors as $anchor) {

            $href = $anchor['href'];
            $frequent = $anchor['frequent'] ?? 1;
            $curl_data = $anchor['curlData'] ?? array();
            $http_status = $curl_data['http_status'] ?? null;
            $http_error = $curl_data['curl_error'] ?? null;

            $xml_array['anchor']['item'][] = array(
                'href' => $href,
                'frequent' => $frequent,
                'http_status' => $http_status,
                'http_error' => $http_error
            );
        }


        $xml_array['meta']['count'] = count($metas);
        foreach ($metas as $meta) {

            $name = $meta['name'];
            $content = $meta['content'];
            $property = $meta['property'];

            $xml_array['meta']['item'][] = array(

                'name' => $name,
                'content' => $content,
                'property' => $property
            );
        }


        $xml_array['h1']['count'] = count($h1);
        foreach ($h1 as $h1_value) {


            $xml_array['h1']['item'][] = array(
                'content' => $h1_value
            );
        }


        $xml_array['h2']['count'] = count($h2);
        foreach ($h2 as $h2_value) {


            $xml_array['h2']['item'][] = array(
                'content' => $h2_value
            );
        }


        $xml_array['h3']['count'] = count($h3);
        foreach ($h3 as $h3_value) {


            $xml_array['h3']['item'][] = array(
                'content' => $h3_value
            );
        }



        $xml_array['h4']['count'] = count($h4);
        foreach ($h4 as $h4_value) {


            $xml_array['h4']['item'][] = array(
                'content' => $h4_value
            );
        }

        $xml_array['h5']['count'] = count($h5);
        foreach ($h5 as $h5_value) {


            $xml_array['h5']['item'][] = array(
                'content' => $h5_value
            );
        }

        $xml_array['h6']['count'] = count($h6);
        foreach ($h6 as $h6_value) {


            $xml_array['h6']['item'][] = array(
                'content' => $h6_value
            );
        }


        $xml_array['link']['count'] = count($links);
        foreach ($links as $link) {

            $href = $link['href'];
            $rel = $link['rel'];
            $hreflang = $link['hrefLang'] ?? ($link['hreflang'] ?? '');

            $xml_array['link']['item'][] = array(

                'href' => $href,
                'rel' => $rel,
                'hreflang' => $hreflang
            );
        }


        $xml_array['video']['count'] = count($videos);
        foreach ($videos as $video_key => $video) {


            $video_src = $video['videoSrc'];
            $poster = $video['poster'];
            $description = $video['description'];
            $title = $video['title'];



            $xml_array['video']['item'][$video_key] = array(
                'title' => $title,
                'poster' => $poster,
                'description' => $description

            );

            foreach ($video_src as $vsc_value) {
                $src = $vsc_value['src'];
                $type = $vsc_value['type'];

                $xml_array['video']['item'][$video_key]['src'][] = array(
                    'src' => $src,
                    'type' => $type
                );
            }
        }



        $xml_array['script']['count'] = count($scripts);
        foreach ($scripts as $script) {

            $async = $script['async'];
            $crossorigin = $script['crossorigin'];
            $defer = $script['defer'];
            $integrity = $script['integrity'];
            $nomodule = $script['nomodule'];
            $referrerpolicy = $script['referrerpolicy'];
            $src = $script['src'];
            $type = $script['type'];
            $content = htmlspecialchars_decode($script['content'], ENT_QUOTES);

        
            $xml_array['script']['item'][] = array(

                'async' => $async,
                'crossorigin' => $crossorigin,
                'defer' => $defer,
                'integrity' => $integrity,
                'nomodule' => $nomodule,
                'referrerpolicy' => $referrerpolicy,
                'src' => $src,
                'type' => $type,
                'content' => $content

            );
        }



        $this->generateXmlFromArray('details', $xml_array, 'post-details', ReportDownload::directory());

        return $this->generateXmlDownloadLink('post-details');
    }

    private function requestedPostIds($request): array
    {
        $postIds = $request->get_param('post_ids');
        $explicitSelection = is_array($postIds) && $postIds !== array();
        if (!is_array($postIds)) {
            $legacyId = absint($request->get_param('post_id'));
            $postIds = $legacyId ? array($legacyId) : array();
            $explicitSelection = $legacyId > 0;
        }

        $postIds = array_values(array_filter(array_unique(array_map('absint', $postIds)), static function (int $postId): bool {
            return $postId > 0 && current_user_can('edit_post', $postId) && get_post_status($postId) === 'publish';
        }));

        if ($explicitSelection && $postIds === array()) {
            throw new Exception('Keine gültigen veröffentlichten Seiten für den XML-Export ausgewählt.');
        }

        return $postIds;
    }

    private function criteriaForXml(array $postDetails): array
    {
        $criteria = is_array($postDetails['premium_criteria'] ?? null)
            ? $postDetails['premium_criteria']
            : (is_array($postDetails['criteria'] ?? null) ? $postDetails['criteria'] : array());

        return array_map(static function (array $criterion): array {
            return array(
                'code' => (string)($criterion['code'] ?? ''),
                'category' => (string)($criterion['category'] ?? 'analysis'),
                'title' => (string)($criterion['title'] ?? 'Criterion'),
                'status' => (string)($criterion['status'] ?? 'info'),
                'value' => (string)($criterion['value'] ?? ''),
                'recommendation' => (string)($criterion['recommendation'] ?? ''),
            );
        }, $criteria);
    }

    private function reportMetadata(string $reportType): array
    {
        return array(
            'publisher' => 'Raschgroup',
            'product' => 'PWRStack / RSO Website-Analyse',
            'report_type' => $reportType,
            'schema_version' => '11.0',
            'generated_at' => wp_date(DATE_ATOM),
            'site_name' => get_bloginfo('name'),
            'site_url' => home_url('/'),
            'language' => get_bloginfo('language') ?: 'de-DE',
            'notice' => 'Automatisierte technische Ersteinschaetzung auf Basis oeffentlich verfuegbarer und API-gestuetzter Daten.',
        );
    }

    private function generateXmlDownloadLink($xml_name)
    {

        $download_path = ReportDownload::url($xml_name, 'xml');

        return '<a class="btn btn-secondary bgnt" href="' . esc_url($download_path) . '">
Download ' . strtoupper($xml_name) . ' Sitemap
</a>';
    }
}
