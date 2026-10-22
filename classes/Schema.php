<?php


namespace Raschgroup\SeoSuite;

use Raschgroup\SeoSuite\Helper;
use DOMDocument;
use Exception;

class Schema
{

    public $str_output = '';
    public $post_id = null;
    public $schema_type = null;



    public function render_custom_structured_data($echo = true, $post_id = null, $schema_type = null)
    {

        $this->str_output = '';
        $post_id = $this->post_id = $post_id ?? get_the_ID();
        $meta_value = get_post_meta($post_id, '_rsosesu_meta', true);
        $custom_json = isset($meta_value['custom_structured_data']) ? $meta_value['custom_structured_data'] : null;
        $custom_data = is_string($custom_json) ? json_decode($custom_json, true) : null;

        if (is_array($custom_data)) {

            $this->str_output = wp_json_encode($custom_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
            if ($echo) {
                wp_print_inline_script_tag($this->str_output, array('type' => 'application/ld+json'));
            }
        }
    }



    public function render_plugin_structured_data($echo = true, $post_id = null, $schema_type = null)
    {
        //https://technicalseo.com/tools/schema-markup-generator/
        //https://developer.wordpress.org/reference/functions/get_the_author_meta/


        $post_id = $this->post_id = $post_id ?? get_the_ID();

        $meta_value = get_post_meta($post_id, '_rsosesu_meta', true);

        $schema_type = $this->schema_type = $schema_type ?? (isset($meta_value['schema_type']) && !is_null($meta_value['schema_type']) ?  $meta_value['schema_type'] : null);

        $structured_data = $schema_type && !empty(trim($schema_type)) ? $this->renderRegisteredStrData() : $this->renderStandardStrData();


        if (!empty($structured_data) && !is_null($structured_data)) {
            $structured_data_json = wp_json_encode($structured_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
            $this->str_output =  $structured_data_json;
            if ($echo) {
                wp_print_inline_script_tag($this->str_output, array('type' => 'application/ld+json'));
            }
        }
    }

    private function renderStandardStrData()
    {
        $schema_types = Constants::SCHEMA_TYPES;
        $structured_data = array();


        foreach ($schema_types as $key => $sts) {
            $function = 'get_' . $sts . '_schema';
            if (method_exists($this, $function)) {
                try {
                    $schema = $this->$function();
                } catch (\Throwable $error) {
                    continue;
                }

                if (!empty($schema) && !is_null($schema)) {

                    if (Helper::IsNumericarr($schema)) {
                        foreach ($schema as $value) {
                            $structured_data[] = $value;
                        }
                    } else {
                        $structured_data[] = $schema;
                    }
                }
            }
        }

        if (!$structured_data || empty($structured_data)) {

            $standard_schema = array(
                'WebSite',
                'BreadcrumbList',
                'Person'
            );

            foreach ($standard_schema as $scs) {
                $function = 'get_' . $scs . '_schema';
                if (method_exists($this, $function)) {
                    try {
                        $schema = $this->$function();
                    } catch (\Throwable $error) {
                        continue;
                    }

                    if (!empty($schema) && !is_null($schema)) {

                        if (Helper::IsNumericarr($schema)) {
                            foreach ($schema as $value) {
                                $structured_data[] = $value;
                            }
                        } else {
                            $structured_data[] = $schema;
                        }
                    }
                }
            }
        }



        return $structured_data;
    }

    private function renderRegisteredStrData()
    {

        $structured_data = array();
        $schema_type = $this->schema_type;

        $function = 'get_' . $schema_type . '_schema';
        if (method_exists($this, $function)) {
            $schema = $this->$function();

            if (!empty($schema) && !is_null($schema)) {

                if (Helper::IsNumericarr($schema)) {
                    foreach ($schema as $value) {
                        $structured_data[] = $value;
                    }
                } else {
                    $structured_data[] = $schema;
                }
            }
        }

        return $structured_data;
    }


    public function render_mixed_structured_data($echo = true, $post_id = null, $schema_type = null)
    {
        $post_id = $this->post_id = $post_id ?? get_the_ID();


        $this->render_custom_structured_data(false, $post_id, $schema_type);
        $custom_str = json_decode($this->str_output, true);
        $this->render_plugin_structured_data(false, $post_id, $schema_type);
        $plugin_str = json_decode($this->str_output, true);

        $str_data_raw = [];

        foreach (array($custom_str, $plugin_str) as $item) {
            if (!is_array($item)) {
                continue;
            }

            if (Helper::IsNumericarr($item)) {
                foreach ($item as $value) {
                    $str_data_raw[] = $value;
                }
            } else {
                $str_data_raw[] = $item;
            }
        }

        if (empty($str_data_raw)) {
            $this->str_output = '';
            return;
        }

        $this->str_output = wp_json_encode($str_data_raw, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        if ($echo) {
            wp_print_inline_script_tag($this->str_output, array('type' => 'application/ld+json'));
        }
    }


    private  function get_BreadcrumbList_schema()
    {

        $post_id = $this->post_id;
        $meta_value = get_post_meta($post_id, '_rsosesu_meta', true);
        $breadcrumb = isset($meta_value['breadcrumb']) ? $meta_value['breadcrumb'] : null;
        $schema_object = array();

        if ($breadcrumb && !empty($breadcrumb)) {
            $schema_object = array(
                '@context' => 'https://schema.org/',
                '@type' => 'BreadcrumbList',
                'itemListElement' => array()
            );

            $i = 1;
            foreach ($breadcrumb as $value) {
                $name = $value['page_name'] ?? '';
                $url = $value['page_url'] ?? '';

                $schema_object['itemListElement'][] = array(
                    '@type' => 'ListItem',
                    'position' => $i,
                    'name' => $name,
                    'item' => $url
                );

                $i++;
            }
        } else {

            $post_id = $this->post_id;
            $url = get_permalink($post_id);

            $post = get_post($post_id);

            $post_name = $post->post_name;

            $dom = Helper::loadHtmlDom($post->post_content);

            $anchors = Helper::getAnchorTags(false, $dom);



            $schema_object = array(
                '@context' => 'https://schema.org/',
                '@type' => 'BreadcrumbList',
                'itemListElement' => array(
                    array(
                        '@type' => 'ListItem',
                        'position' => 1,
                        'name' => $post_name,
                        'item' => $url
                    )
                )

            );



            $i = 2;

            if (!empty($anchors)) {
                foreach ($anchors as $anchor) {
                    $anchor_name = pathinfo($anchor['href'])['basename'];

                    $schema_object['itemListElement'][] = array(
                        '@type' => 'ListItem',
                        'position' => $i,
                        'name' => $anchor_name,
                        'item' => $anchor['href']

                    );

                    $i++;
                }
            }
        }



        return $schema_object;
    }

    private  function get_Person_schema()
    {

        $post_id = $this->post_id;
        $meta_value = get_post_meta($post_id, '_rsosesu_meta', true);
        $person = isset($meta_value['person']) ? $meta_value['person'] : null;
        $schema_object = array();

        if ($person && !empty($person)) {

            foreach ($person as $value) {
                $name = $value['name'];
                $url = $value['url'];
                $picture_url = $value['picture_url'];
                $job_title = $value['job_title'];
                $company = $value['company'];


                $schema_raw = array(
                    '@context' => 'https://schema.org/',
                    '@type' => 'Person',
                    'name' => $name,
                    'url' => $url,
                    'image' => $picture_url,

                );

                if (isset($value['social_media']) && !empty(isset($value['social_media']))) {
                    $social_media = $value['social_media'];

                    foreach ($social_media as $sm) {
                        if (!empty($sm)) {
                            $schema_raw['sameAs'][] = $sm;
                        }
                    }
                }
                $schema_raw['jobTitle'] = $job_title;

                $schema_raw['worksFor'] = array(
                    '@type' => 'Organization',
                    'name' => $company
                );

                $schema_object[] = $schema_raw;
            }
        } else {


            $post = get_post($post_id);
            $post_author = $post->post_author;
            $author = get_userdata((int)$post_author);

           
            $schema_object = array(
                '@context' => 'https://schema.org/',
                '@type' => 'Person',
                'name' => $author->display_name,
                'url' => $author->user_url,
                'image' =>get_avatar_url($post_author)
            );
        }




        return $schema_object;
    }

    private  function get_Article_schema()
    {

        $post_id = $this->post_id;
        $meta_value = get_post_meta($post_id, '_rsosesu_meta', true);
        $article = isset($meta_value['article']) ? $meta_value['article'] : null;
        $schema_object = array();

        if ($article && !empty($article)) {
            foreach ($article as $value) {
                $type = $value['type'];
                $url = $value['url'];
                $headline = $value['headline'];
                $description = $value['description'];
                $author_type = $value['author_type'];
                $author = $value['author'];
                $author_url = $value['author_url'];
                $publisher = $value['publisher'];
                $publisher_logo_url = $value['publisher_logo_url'];
                $published_date = $value['published_date'];
                $modified_date = $value['modified_date'];
                $image = isset($value['image']) ? $value['image'] : null;

                $schema_raw = array(
                    '@context' => 'https://schema.org/',
                    '@type' => $type,
                    'headline' => $headline,
                );

                if ($url) {
                    $schema_raw['mainEntityOfPage'] = array(
                        '@type' => 'WebPage',
                        '@id' => $url
                    );
                }

                if ($description) {
                    $schema_raw['description'] = $description;
                }

                $schema_raw['headline'] = $headline;

                if ($image && !empty($image)) {

                    foreach ($image as $img) {
                        $schema_raw['image'][] = $img;
                    }
                }


                $schema_raw['author'] = array(
                    '@type' => $author_type,
                    'name' => $author,
                    'url' => $author_url,
                );

                $schema_raw['publisher'] = array(
                    '@type' => 'Organization',
                    'name' => $publisher,
                    'logo' => array(
                        '@type' => 'ImageObject',
                        'url' => $publisher_logo_url
                    )

                );

                $schema_raw['datePublished'] = $published_date;

                $schema_raw['dateModified'] = $modified_date;

                $schema_object[] = $schema_raw;
            }
        }


        return $schema_object;
    }

    private function get_Event_schema()
    {

        $post_id = $this->post_id;
        $meta_value = get_post_meta($post_id, '_rsosesu_meta', true);
        $event = isset($meta_value['event']) ? $meta_value['event'] : null;
        $schema_object = array();

        if ($event && !empty($event)) {
            foreach ($event as $value) {
                $name = $value['name'];
                $description = $value['description'];
                $image_url = $value['image_url'];
                $start = $value['event_start'];
                $end = $value['event_end'];
                $status = isset($value['status']) ? $value['status'] : null;
                $attendance_mod = isset($value['attendance_mod']) ? $value['attendance_mod'] : null;
                $performer_type = isset($value['performer_type']) ? $value['performer_type'] : null;
                $performer_name = isset($value['performer_name']) ? $value['performer_name'] : null;

                $has_attendance_mod = $attendance_mod && !empty($attendance_mod);

                $attendance_details = $has_attendance_mod && isset($value['attendance_mode']) && is_array($value['attendance_mode']) ? $value['attendance_mode'] : array();
                $stream_url = $attendance_details['stream_url'] ?? null;
                $timezone = $attendance_details['timezone'] ?? null;

                $location = $attendance_details['location_name'] ?? null;
                $zip_code = $attendance_details['zip_code'] ?? null;
                $city = $attendance_details['city'] ?? null;
                $street = $attendance_details['street'] ?? null;
                $state = $attendance_details['state'] ?? null;
                $country = $attendance_details['country'] ?? null;
                $ticket = isset($value['event_ticket']) ? $value['event_ticket'] : null;


                $schema_raw = array(
                    "@context" => "https://schema.org",
                    "@type" => "Event",
                    "name" => $name,
                    "description" => $description,
                    "image" => $image_url,
                    "startDate" => $start . ($timezone ?: ''),
                    "endDate" => $end . ($timezone ?: '')
                );

                if ($status) {
                    $schema_raw['eventStatus'] = 'https://schema.org/' . $status;
                }

                if ($attendance_mod) {
                    $schema_raw['eventAttendanceMode'] = 'https://schema.org/' . $attendance_mod;
                    $mod = $location && !$stream_url ? 'offline' : (!$location && $stream_url ? 'online' : ($location && $stream_url ? 'mixed' : null));

                    switch ($mod) {
                        case 'online':
                            $schema_raw['location'] = array(
                                '@type' => 'VirtualLocation',
                                'url' => $stream_url
                            );
                            break;
                        case 'offline':
                            $schema_raw['location'] = array(
                                '@type' => 'Place',
                                "name" => $location,
                                "address" => array(
                                    "@type" => "PostalAddress",
                                    "streetAddress" => $street,
                                    "addressLocality" => $city,
                                    "addressRegion" => $state,
                                    "postalCode" => $zip_code,
                                    "addressCountry" => $country
                                )
                            );
                            break;

                        case 'mixed':
                            $schema_raw['location'] = array(array(
                                "@type" => "VirtualLocation",
                                "url" => $stream_url
                            ), array(
                                '@type' => 'Place',
                                "name" => $location,
                                "address" => array(
                                    "@type" => "PostalAddress",
                                    "streetAddress" => $street,
                                    "addressLocality" => $city,
                                    "addressRegion" => $state,
                                    "postalCode" => $zip_code,
                                    "addressCountry" => $country
                                )
                            ));
                            break;
                    }
                }


                if ($performer_type) {
                    $schema_raw["performer"] = array(
                        "@type" => $performer_type,
                        "name" => $performer_name
                    );
                }


                if ($ticket && !empty($ticket)) {

                    foreach ($ticket as $tk) {
                        $ticket_name = $tk['name'];
                        $ticket_price = $tk['price'];
                        $ticket_currency = $tk['currency'];
                        $ticket_url = $tk['url'];
                        $ticket_availability = $tk['availability'];
                        $ticket_available_date = $tk['available_date'];

                        $schema_raw['offers'][] = array(
                            "@type" => "Offer",
                            "name" => $ticket_name,
                            "price" => $ticket_price,
                            "priceCurrency" => $ticket_currency,
                            "validFrom" => $ticket_available_date,
                            "url" => $ticket_url,
                            "availability" => $ticket_availability ? 'https://schema.org/' . $ticket_availability : null
                        );
                    }
                }

                $schema_object[] = $schema_raw;
            }
        }
        return $schema_object;
    }
    private function get_FAQPage_schema()
    {
        $post_id = $this->post_id;
        $meta_value = get_post_meta($post_id, '_rsosesu_meta', true);
        $faq = isset($meta_value['faq_page']) ? $meta_value['faq_page'] : null;
        $schema_object = array();


        if ($faq && !empty($faq)) {

            $schema_object = array(
                "@context" => "https://schema.org",
                "@type" => "FAQPage",

            );

            foreach ($faq as $value) {

                $question = $value['question'];
                $answer = $value['answer'];

                $schema_object['mainEntity'][] = array(
                    "@type" => "Question",
                    "name" => $question,
                    "acceptedAnswer" => array(
                        "@type" => "Answer",
                        "text" => $answer
                    )
                );
            }
        }

        return $schema_object;
    }
    private function get_HowTo_schema()
    {

        $post_id = $this->post_id;
        $meta_value = get_post_meta($post_id, '_rsosesu_meta', true);
        $how_to = isset($meta_value['how_to']) ? $meta_value['how_to'] : null;
        $schema_object = array();

        if ($how_to && !empty($how_to)) {
            foreach ($how_to as $value) {
                $name = $value['name'];
                $description = $value['description'];
                $image_url = $value['image_url'];
                $total_time = $value['total_time'];
                $estimated_cost = $value['estimated_cost'];
                $currency = isset($value['currency']) ? $value['currency'] : null;
                $step = $value['step'];
                $supply = isset($value['supply']) ? $value['supply'] : null;
                $tool = isset($value['tool']) ? $value['tool'] : null;


                $schema_raw = array(

                    "@context" => "https://schema.org/",
                    "@type" => "HowTo",
                    "name" => $name,
                    "description" => $description,
                    "image" => $image_url,
                    "totalTime" => 'PT' . $total_time . 'M',
                    "estimatedCost" => array(
                        "@type" => "MonetaryAmount",
                        "currency" => $currency,
                        "value" => $estimated_cost
                    )
                );


                foreach ($step as $sp) {
                    $step_instructions = $sp['instructions'];
                    $step_name = $sp['name'];
                    $step_image_url = $sp['image_url'];
                    $step_url = $sp['url'];

                    $schema_raw['step'][] = array(
                        "@type" => "HowToStep",
                        "text" => $step_instructions,
                        "image" => $step_image_url,
                        "name" => $step_name,
                        "url" => $step_url

                    );
                }

                if ($supply && !empty($supply)) {
                    foreach ($supply as $spl) {
                        $supply_content = $spl['content'];

                        $schema_raw['supply'][] = array(
                            "@type" => "HowToSupply",
                            "name" => $supply_content
                        );
                    }
                }

                if ($tool && !empty($tool)) {
                    foreach ($tool as $tl) {
                        $tool_content = $tl['content'];
                        $schema_raw['tool'][] = array(
                            "@type" => "HowToTool",
                            "name" => $tool_content
                        );
                    }
                }

                $schema_object[] = $schema_raw;
            }
        }


        return $schema_object;
    }

    private function get_Product_schema()
    {
        $post_id = $this->post_id;
        $meta_value = get_post_meta($post_id, '_rsosesu_meta', true);
        $product = isset($meta_value['product']) ? $meta_value['product'] : null;
        $schema_object = array();


        if ($product && !empty($product)) {
            foreach ($product as $value) {

                $name = $value['name'];
                $brand = $value['brand'];
                $image_url = $value['image_url'];
                $description = $value['description'];
                $identification_properties = isset($value['identification_properties']) ? $value['identification_properties'] : null;
                $offer_type = isset($value['offer_type']) ? $value['offer_type'] : null;
                $has_offer_type = $offer_type && !empty($offer_type);
                $aggregate_rating_value = $value['aggregate_rating_value'];
                $number_rating = $value['number_rating'];
                $highest_value = $value['highest_value'];
                $lowest_value = $value['lowest_value'];

                $review = isset($value['review']) ? $value['review'] : null;

                $offer_url = $has_offer_type && isset($value['offer']['url']) ? $value['offer']['url'] : null;
                $offer_currency = $has_offer_type && isset($value['offer']['currency']) ? $value['offer']['currency'] : null;
                $offer_price = $has_offer_type && isset($value['offer']['price']) ? $value['offer']['price'] : null;
                $offer_validate_duration = $has_offer_type && isset($value['offer']['validate_duration']) ? $value['offer']['validate_duration'] : null;
                $offer_availability = $has_offer_type && isset($value['offer']['availability']) ? $value['offer']['availability'] : null;
                $offer_item_condition = $has_offer_type && isset($value['offer']['item_condition']) ? $value['offer']['item_condition'] : null;
                $offer_low_price = $has_offer_type ? ($value['offer']['low_price'] ?? ($value['offer']['lowe_price'] ?? null)) : null;
                $offer_high_price = $has_offer_type && isset($value['offer']['high_price']) ? $value['offer']['high_price'] : null;
                $offer_number_offer = $has_offer_type && isset($value['offer']['number_offer']) ? $value['offer']['number_offer'] : null;



                $offer_mod = $has_offer_type && ($offer_price && (!$offer_high_price && !$offer_low_price)) ? 'offer' : (!$offer_price && ($offer_high_price || $offer_low_price) ? 'aggregate' : null);
                $schema_raw = array(
                    "@context" => "https://schema.org/",
                    "@type" => "Product",
                    "name" => $name,
                    "image" => $image_url,
                    "description" => $description,
                    "brand" => array(
                        "@type" => "Brand",
                        "name" => $brand
                    )
                );


                if ($identification_properties && !empty($identification_properties)) {
                    foreach ($identification_properties as $idp_key => $idp_value) {

                        $schema_raw[$idp_key] = $idp_value;
                    }
                }

                if ($offer_mod) {
                    switch ($offer_mod) {
                        case 'offer':
                            $schema_raw["offers"] = array(
                                "@type" => "Offer",
                                "url" => $offer_url,
                                "priceCurrency" => $offer_currency,
                                "price" => $offer_price,
                                "priceValidUntil" => $offer_validate_duration,
                                "availability" => "https://schema.org/" . $offer_availability,
                                "itemCondition" => "https://schema.org/" . $offer_item_condition
                            );
                            break;

                        case 'aggregate':

                            $schema_raw['offers'] = array(
                                "@type" => "AggregateOffer",
                                "url" => $offer_url,
                                "priceCurrency" => $offer_currency,
                                "lowPrice" => $offer_low_price,
                                "highPrice" => $offer_high_price,
                                "offerCount" => $offer_number_offer
                            );

                            break;
                    }
                }


                $schema_raw['aggregateRating'] = array(
                    "@type" => "AggregateRating",
                    "ratingValue" => $aggregate_rating_value,
                    "bestRating" => $highest_value,
                    "worstRating" => $lowest_value,
                    "ratingCount" => $number_rating
                );


                if ($review && !empty($review)) {
                    foreach ($review as $rw) {
                        $review_name = $rw['name'];
                        $review_body = $rw['body'];
                        $review_rating = $rw['rating'];
                        $review_date = $rw['date'];
                        $review_author = $rw['author'];
                        $review_publisher = $rw['publisher'];

                        $schema_raw['review'][] = array(
                            "@type" => "Review",
                            "name" => $review_name,
                            "reviewBody" => $review_body,
                            "reviewRating" => array(
                                "@type" => "Rating",
                                "ratingValue" => $review_rating,
                                "bestRating" => "",
                                "worstRating" => ""
                            ),
                            "datePublished" => $review_date,
                            "author" => array("@type" => "Person", "name" => $review_author),
                            "publisher" => array("@type" => "Organization", "name" => $review_publisher)
                        );
                    }
                }

                $schema_object[] = $schema_raw;
            }
        }

        return $schema_object;
    }

    private function get_WebSite_schema()
    {
        $post_id = $this->post_id;
        $meta_value = get_post_meta($post_id, '_rsosesu_meta', true);
        $website = isset($meta_value['website']) ? $meta_value['website'] : null;
        $schema_object = array();

        if ($website && !empty($website)) {
            foreach ($website as $value) {
                $name = $value['name'];
                $url = $value['url'];
                $internal_search_url = $value['internal_search_url'];
                $search_query_parameter = $value['search_query_parameter'];
                $schema_raw = array(
                    '@context' => 'https://schema.org/',
                    '@type' => 'WebSite',
                    'name' => $name,
                    'url' => $url,
                    'potentialAction' => array(
                        '@type' => 'SearchAction',
                        'target' => $internal_search_url . '{search_term_string}' . $search_query_parameter,
                        'query-input' => 'required name=search_term_string'
                    )
                );

                $schema_object[] = $schema_raw;
            }
        } else {

            $schema_object = array(
                '@context' => 'https://schema.org/',
                '@type' => 'WebSite',
                'name' => get_bloginfo('name'),
                'url' => site_url(),
                'potentialAction' => array(
                    '@type' => 'SearchAction',
                    'target' => add_query_arg('s', '{search_term_string}', home_url('/')),
                    'query-input' => 'required name=search_term_string'
                )
            );
        }


        return $schema_object;
    }
}
