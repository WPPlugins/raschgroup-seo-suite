<?php


namespace Raschgroup\SeoSuite\pdf;

use Exception;
use Raschgroup\SeoSuite\Helper;
use Raschgroup\SeoSuite\ReportDownload;
use Mustache_Engine;

class PdfGenerator
{

    private ?RsoPdf $rsosesu_pdf;
    private $pdf_margins = array(20, 10, 20, false);
    private $fontsize = 16;
    private $auto_page_break = true;
    private $margin_bottom = 10;


    public  function __construct()
    {
        add_filter('rsosesu-generate_pdf', function ($request) {
            try {
                $postIds = $this->requestedPostIds($request);

                $header = null;
                $body = null;

                $is_writable = wp_is_writable(ReportDownload::directory());

                if (!$is_writable) {

                    $header = 'Generate Pdf failed';
                    $body = '<p>The private report directory is not writable.</p>';
                } else {

                    if (count($postIds) === 1) {
                        $body = $this->exportPostReportsAsPdf($postIds[0]);
                        $header = 'PostDetailsPdf is generated';
                        $filename = 'post-details';
                    } elseif ($postIds !== array()) {
                        $body = $this->exportSelectedReportsAsPdf($postIds);
                        $header = 'SelectedCrawlerReportsPdf is generated';
                        $filename = 'crawler-selection';
                    } else {
                        $body = $this->exportAllReportsAsPdf();
                        $header = 'CrawlerReportsPdf is generated';
                        $filename = 'crawler-reports';
                    }
                }

                return array(
                    'body' => $body,
                    'header' => $header,
                    'download_url' => isset($filename) ? ReportDownload::url($filename, 'pdf') : null,
                    'filename' => isset($filename) ? $filename . '.pdf' : null,
                );
            } catch (\Throwable $e) {
                return new \WP_Error('pdf_generation_failed', $e->getMessage(), array('status' => 502));
            }
        });
    }
    public function generatePdf($pages, $document_name, $img_file = null, $orientation = 'L')
    {
        if (!class_exists("TCPDF")) {
            throw new Exception("TCPDF is not available");
        }
        $this->rsosesu_pdf = $rsosesu_pdf = new RsoPdf(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

        $rsosesu_pdf->SetCreator('Raschgroup RSO Website-Analyse');
        $rsosesu_pdf->SetAuthor('Raschgroup');
        $rsosesu_pdf->SetSubject('Technischer Website- und SEO-Analysebericht');
        $rsosesu_pdf->SetTitle('Raschgroup RSO – ' . ucwords(str_replace('-', ' ', $document_name)));
        $rsosesu_pdf->SetAutoPageBreak($this->auto_page_break, $this->margin_bottom);

        $rsosesu_pdf->setImageScale(PDF_IMAGE_SCALE_RATIO);

        $rsosesu_pdf->setFontSubsetting(true);

        $rsosesu_pdf->SetPrintHeader(false);
        $rsosesu_pdf->SetPrintFooter(false);
        $rsosesu_pdf->setFontSize($this->fontsize);
        $rsosesu_pdf->setMargins(...$this->pdf_margins);


        if (!empty($pages)) {
            foreach ($pages as $page) {
                $this->add_page($page, $img_file, $orientation);
            }
        }

        $rsosesu_pdf->Output(ReportDownload::path($document_name, 'pdf'), 'F');
    }


    private function add_page($page, $img_file, $orientation)
    {

        $rsosesu_pdf = $this->rsosesu_pdf;

        $rsosesu_pdf->AddPage($orientation);

        $bMargin = $rsosesu_pdf->getBreakMargin();

        $auto_page_break = $rsosesu_pdf->getAutoPageBreak();

        $rsosesu_pdf->SetAutoPageBreak(false, 0);


        if ($img_file) {
            $rsosesu_pdf->Image($img_file, 0, 0, 210, 297, '', '', '', false, 300, '', false, false, 0);
        }
        $rsosesu_pdf->SetAutoPageBreak($auto_page_break, $bMargin);

        $rsosesu_pdf->setPageMark();

        $rsosesu_pdf->setTextShadow();
        
        $rsosesu_pdf->writeHTMLCell(0, 0, '', '', $page, 0, 1, 0, true, '', true);
    }

    public function set_pdf_margins($left, $top, $right, $keepmargins = false)
    {
        $this->pdf_margins = array($left, $top, $right, $keepmargins);
        return $this;
    }

    public function set_fontsize($fontsize)
    {
        $this->fontsize = $fontsize;
        return $this;
    }


    public function set_margin_bottom($margin)
    {
        $this->margin_bottom = $margin;
        return $this;
    }

    public function set_page_auto_break($auto_break)
    {
        $this->auto_page_break = $auto_break;
        return $this;
    }


    public function exportAllReportsAsPdf()
    {
        return $this->exportReportsAsPdf(null, 'crawler-reports');
    }

    public function exportSelectedReportsAsPdf(array $postIds)
    {
        return $this->exportReportsAsPdf($postIds, 'crawler-selection');
    }

    private function exportReportsAsPdf(?array $postIds, string $filename)
    {

        $posts = apply_filters('rsosesu-get_pages_seo', null, $postIds);
        if (is_wp_error($posts)) {
            // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Used only as an exception message.
            throw new Exception($posts->get_error_message());
        }

        $data = array();
        if ($posts && !empty($posts)) {

            foreach ($posts as $p_key => $p_value) {
                foreach ($p_value as $pv_key => $pv_value) {
                    $criteria = $this->criteriaForExport($pv_value);
                    $summary = is_array($pv_value['premium_criteria_summary'] ?? null) ? $pv_value['premium_criteria_summary'] : array();
                    $data[] = array(
                        'post_id' => $pv_value['post_id'],
                        'post_title' => $pv_value['post_title']['value'],
                        'post_type' => $p_key,
                          'description'=>$pv_value['has_description']['value']?'True':'False',
                        'keyword'=>$pv_value['has_keywords']['value']?'True':'False',
                        'post_content_words_count' => $pv_value['content_words_count']['value'],
                        'post_content_length' => $pv_value['content_length'],
                        'image_count' => count($pv_value['images']['value']),
                        'post_content_h1_count' => $pv_value['h1']['value'] ? count($pv_value['h1']['value']) : 0,
                        'post_content_h2_count' => $pv_value['h2']['value'] ? count($pv_value['h2']['value']) : 0,
                        'post_content_h3_count' => $pv_value['h3']['value'] ? count($pv_value['h3']['value']) : 0,
                        'post_content_h4_count' => $pv_value['h4']['value'] ? count($pv_value['h4']['value']) : 0,
                        'post_content_h5_count' => $pv_value['h5']['value'] ? count($pv_value['h5']['value']) : 0,
                        'post_content_h6_count' => $pv_value['h6']['value'] ? count($pv_value['h6']['value']) : 0,
                        'premium_score' => isset($pv_value['premium_score']) ? (int)$pv_value['premium_score'] : 0,
                        'health' => strtoupper((string)($summary['health'] ?? 'info')),
                        'health_class' => $this->statusClass((string)($summary['health'] ?? 'info')),
                        'critical_count' => (int)($summary['critical'] ?? 0),
                        'warning_count' => (int)($summary['warning'] ?? 0),
                        'good_count' => (int)($summary['good'] ?? 0),
                        'criteria' => $criteria,
                    );
                }
            }
        }

        $data = array_reverse($data);

        $pages = array();
        $template = RSOSESU_PLUGIN_DIR . 'templates/parts/crawler/pdf/post-reports.mustache';

        $mustache = new Mustache_Engine(array('entity_flags' => ENT_QUOTES));

        $pdf_posts_pre_page = max(1, (int) Helper::getOption('pdf_posts_pre_page'));

        $data_chunk = array_chunk($data, $pdf_posts_pre_page);

        $pages_count = count($data_chunk);

        foreach ($data_chunk as $key => $page) {
            $pages[] = $mustache->render(
                file_get_contents($template),
                array(
                    'posts' => $page,
                    'page_number' => $key + 1,
                    'post_per_page' => $pdf_posts_pre_page,
                    'pages_count' => $pages_count,
                    'generated_at' => wp_date('d.m.Y, H:i'),
                    'site_url' => home_url('/'),
                )
            );
        }


        $this->set_fontsize(9)->set_pdf_margins(8, 10, 8)->set_margin_bottom(12)->generatePdf($pages, $filename);

        return $this->generatePdfDownloadLink($filename);
    }




    public function exportPostReportsAsPdf($id)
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
            $descriptions = $post_details['descriptions'];
            $premium_score = isset($post_details['premium_score']) ? (int)$post_details['premium_score'] : 0;
            $criteria_summary = is_array($post_details['premium_criteria_summary'] ?? null) ? $post_details['premium_criteria_summary'] : array();
            $criteria = $this->criteriaForExport($post_details);

            $is_descriptions_array = is_array($descriptions);


            $is_keywords_array = is_array($keywords);

            $keywords_usage_in_content = $post_details['keywords_usage_in_content']['value'];



            if ($images && !empty($images)) {
                $extended_images = array();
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


                    $extended_images[] = $image_item;
                }
                $images = $extended_images;
            }
        }

        $detailsPage = admin_url('admin.php?page=rsosesu_crawler&action=more_details&id=' . $post->ID . '');


        $scripts = array_map(function ($script)  {

            $short = mb_substr($script['content'], 0, 500, 'UTF-8');

            if (mb_strlen($script['content'], 'UTF-8') > 500) {

                $short .= '…';
            }
            $script['content'] = htmlspecialchars_decode($short, ENT_QUOTES);


            $short = mb_substr($script['src'], 0, 500, 'UTF-8');

            if (mb_strlen($script['src'], 'UTF-8') > 500) {
                $short .= '…';
            }
            $script['src'] = htmlspecialchars_decode($short, ENT_QUOTES);

            return $script;
        }, $scripts);



        $template = RSOSESU_PLUGIN_DIR . 'templates/parts/crawler/pdf/post-details.mustache';

        $mustache = new Mustache_Engine(array('entity_flags' => ENT_QUOTES));

        $pdf_data = array(
            'images' => $images,
            'anchors' => $anchors,
            'metas' => $metas,
            'h1' => $h1,
            'h2' => $h2,
            'h3' => $h3,
            'h4' => $h4,
            'h5' => $h5,
            'h6' => $h6,
            'links' => $links,
            'videos' => $videos,
            'scripts' => $scripts,
            'has_description' => $has_description,
            'content_length' => $content_length,
            'content_words_count' => $content_words_count,
            'CURLINFO_TOTAL_TIME' => $CURLINFO_TOTAL_TIME,
            'CURLINFO_STARTTRANSFER_TIME' => $CURLINFO_STARTTRANSFER_TIME,
            'CURLINFO_REDIRECT_COUNT' => $CURLINFO_REDIRECT_COUNT,
            'post_title' => $post_title,
            'post_permalink' => $post_permalink,
            'post_id' => $post_id,
            'has_keywords' => $has_keywords,
            'keywords' => $keywords,
            'keywords_usage_in_content' => $keywords_usage_in_content,
            'is_keywords_array' => $is_keywords_array,
            'descriptions' => $descriptions,
            'is_descriptions_array' => $is_descriptions_array,
            'details_page' => $detailsPage,
            'premium_score' => $premium_score,
            'health' => strtoupper((string)($criteria_summary['health'] ?? 'info')),
            'health_class' => $this->statusClass((string)($criteria_summary['health'] ?? 'info')),
            'critical_count' => (int)($criteria_summary['critical'] ?? 0),
            'warning_count' => (int)($criteria_summary['warning'] ?? 0),
            'good_count' => (int)($criteria_summary['good'] ?? 0),
            'criteria' => $criteria,
            'generated_at' => wp_date('d.m.Y, H:i'),
            'site_url' => home_url('/'),

        );



        $pages = array($mustache->render(file_get_contents($template), $pdf_data));

        $this->set_fontsize(9)->set_pdf_margins(12, 12, 12)->set_margin_bottom(14)->generatePdf($pages, 'post-details', null, 'P');

        return $this->generatePdfDownloadLink('post-details');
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
            throw new Exception('Keine gültigen veröffentlichten Seiten für den PDF-Export ausgewählt.');
        }

        return $postIds;
    }

    private function criteriaForExport(array $postDetails): array
    {
        $criteria = is_array($postDetails['premium_criteria'] ?? null)
            ? $postDetails['premium_criteria']
            : (is_array($postDetails['criteria'] ?? null) ? $postDetails['criteria'] : array());

        return array_map(function (array $criterion): array {
            $status = (string)($criterion['status'] ?? 'info');
            return array(
                'code' => (string)($criterion['code'] ?? ''),
                'category' => strtoupper((string)($criterion['category'] ?? 'analysis')),
                'title' => (string)($criterion['title'] ?? 'Criterion'),
                'status' => strtoupper($status),
                'status_class' => $this->statusClass($status),
                'value' => (string)($criterion['value'] ?? ''),
                'recommendation' => (string)($criterion['recommendation'] ?? ''),
            );
        }, $criteria);
    }

    private function statusClass(string $status): string
    {
        $status = strtolower(trim($status));
        return in_array($status, array('critical', 'warning', 'good'), true) ? $status : 'info';
    }

    private function generatePdfDownloadLink($pdf_name)
    {

        $download_path = ReportDownload::url($pdf_name, 'pdf');

        return '<a class="btn btn-secondary bgnt" href="' . esc_url($download_path) . '">
Download ' . strtoupper($pdf_name) . ' Sitemap
</a>';
    }
}
