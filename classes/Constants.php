<?php


namespace Raschgroup\SeoSuite;

class Constants
{


    public static function getConstant($constant)
    {

        $reflection = new \ReflectionClass(__CLASS__);
        return $reflection->getConstant($constant);
    }

    const CRONJOB_DEFAULT_RECURRENCE = 'daily';


    const CRONJOBS = array(
        'sitemap_caching',
        'crawling_caching',
        'seo_caching'

    );

    const CHANGE_FREQUENCIES = array(
        'always',
        'hourly',
        'daily',
        'weekly',
        'monthly',
        'yearly',
        'never'
    );

    const PRIORITIES = array(
        '0.0',
        '0.1',
        '0.2',
        '0.3',
        '0.4',
        '0.5',
        '0.6',
        '0.7',
        '0.8',
        '0.9',
        '1.0'
    );


    const PRIORITY_STANDARD_TYPES = array('post', 'page', 'category');

    const TO_CACHE = array(
        'sitemap',
        'crawling',
        'seo'

    );

    const CRONJOB_FREQUENCIES = array(
        'hourly' => 'Once Hourly',

        'twicedaily' => 'Twice Daily',

        'daily' => 'Once Daily',

        'weekly' => 'Once Weekly',
    );



    const SCHEMA_EVENT_STATUS = array(
        'Scheduled' => 'EventScheduled',

        'Postponed' => 'EventPostponed',

        'Cancelled' => 'EventCancelled',

        'Moved Online' => 'EventMovedOnline'

    );

    const SCHEMA_EVENT_ATTENDANCE_MODE = array(
        'Online' => 'OnlineEventAttendanceMode',
        'Offline' => 'OfflineEventAttendanceMode',
        'Mixed' => 'MixedEventAttendanceMode'

    );

    const SCHEMA_EVENT_PERFORMER_TYPE = array(
        'Person' => 'Person',
        'Performing Group' => 'PerformingGroup',
        'Music Group' => 'MusicGroup',
        'Dance Group' => 'DanceGroup',
        'Theater Group' => 'TheaterGroup'


    );

    const SCHEMA_EVENT_CURRENCY = array(
        'ALL' => 'Albania Lek',
        'AFN' => 'Afghanistan Afghani',
        'ARS' => 'Argentina Peso',
        'AWG' => 'Aruba Guilder',
        'AUD' => 'Australia Dollar',
        'AZN' => 'Azerbaijan New Manat',
        'BSD' => 'Bahamas Dollar',
        'BBD' => 'Barbados Dollar',
        'BDT' => 'Bangladeshi taka',
        'BYR' => 'Belarus Ruble',
        'BZD' => 'Belize Dollar',
        'BMD' => 'Bermuda Dollar',
        'BOB' => 'Bolivia Boliviano',
        'BAM' => 'Bosnia and Herzegovina Convertible Marka',
        'BWP' => 'Botswana Pula',
        'BGN' => 'Bulgaria Lev',
        'BRL' => 'Brazil Real',
        'BND' => 'Brunei Darussalam Dollar',
        'KHR' => 'Cambodia Riel',
        'CAD' => 'Canada Dollar',
        'KYD' => 'Cayman Islands Dollar',
        'CLP' => 'Chile Peso',
        'CNY' => 'China Yuan Renminbi',
        'COP' => 'Colombia Peso',
        'CRC' => 'Costa Rica Colon',
        'HRK' => 'Croatia Kuna',
        'CUP' => 'Cuba Peso',
        'CZK' => 'Czech Republic Koruna',
        'DKK' => 'Denmark Krone',
        'DOP' => 'Dominican Republic Peso',
        'XCD' => 'East Caribbean Dollar',
        'EGP' => 'Egypt Pound',
        'SVC' => 'El Salvador Colon',
        'EEK' => 'Estonia Kroon',
        'EUR' => 'Euro Member Countries',
        'FKP' => 'Falkland Islands (Malvinas) Pound',
        'FJD' => 'Fiji Dollar',
        'GHC' => 'Ghana Cedis',
        'GIP' => 'Gibraltar Pound',
        'GTQ' => 'Guatemala Quetzal',
        'GGP' => 'Guernsey Pound',
        'GYD' => 'Guyana Dollar',
        'HNL' => 'Honduras Lempira',
        'HKD' => 'Hong Kong Dollar',
        'HUF' => 'Hungary Forint',
        'ISK' => 'Iceland Krona',
        'INR' => 'India Rupee',
        'IDR' => 'Indonesia Rupiah',
        'IRR' => 'Iran Rial',
        'IMP' => 'Isle of Man Pound',
        'ILS' => 'Israel Shekel',
        'JMD' => 'Jamaica Dollar',
        'JPY' => 'Japan Yen',
        'JEP' => 'Jersey Pound',
        'KZT' => 'Kazakhstan Tenge',
        'KPW' => 'Korea (North) Won',
        'KRW' => 'Korea (South) Won',
        'KGS' => 'Kyrgyzstan Som',
        'LAK' => 'Laos Kip',
        'LVL' => 'Latvia Lat',
        'LBP' => 'Lebanon Pound',
        'LRD' => 'Liberia Dollar',
        'LTL' => 'Lithuania Litas',
        'MKD' => 'Macedonia Denar',
        'MYR' => 'Malaysia Ringgit',
        'MUR' => 'Mauritius Rupee',
        'MXN' => 'Mexico Peso',
        'MNT' => 'Mongolia Tughrik',
        'MZN' => 'Mozambique Metical',
        'NAD' => 'Namibia Dollar',
        'NPR' => 'Nepal Rupee',
        'ANG' => 'Netherlands Antilles Guilder',
        'NZD' => 'New Zealand Dollar',
        'NIO' => 'Nicaragua Cordoba',
        'NGN' => 'Nigeria Naira',
        'NOK' => 'Norway Krone',
        'OMR' => 'Oman Rial',
        'PKR' => 'Pakistan Rupee',
        'PAB' => 'Panama Balboa',
        'PYG' => 'Paraguay Guarani',
        'PEN' => 'Peru Nuevo Sol',
        'PHP' => 'Philippines Peso',
        'PLN' => 'Poland Zloty',
        'QAR' => 'Qatar Riyal',
        'RON' => 'Romania New Leu',
        'RUB' => 'Russia Ruble',
        'SHP' => 'Saint Helena Pound',
        'SAR' => 'Saudi Arabia Riyal',
        'RSD' => 'Serbia Dinar',
        'SCR' => 'Seychelles Rupee',
        'SGD' => 'Singapore Dollar',
        'SBD' => 'Solomon Islands Dollar',
        'SOS' => 'Somalia Shilling',
        'ZAR' => 'South Africa Rand',
        'LKR' => 'Sri Lanka Rupee',
        'SEK' => 'Sweden Krona',
        'CHF' => 'Switzerland Franc',
        'SRD' => 'Suriname Dollar',
        'SYP' => 'Syria Pound',
        'TWD' => 'Taiwan New Dollar',
        'THB' => 'Thailand Baht',
        'TTD' => 'Trinidad and Tobago Dollar',
        'TRY' => 'Turkey Lira',
        'TRL' => 'Turkey Lira',
        'TVD' => 'Tuvalu Dollar',
        'UAH' => 'Ukraine Hryvna',
        'GBP' => 'United Kingdom Pound',
        'USD' => 'United States Dollar',
        'UYU' => 'Uruguay Peso',
        'UZS' => 'Uzbekistan Som',
        'VEF' => 'Venezuela Bolivar',
        'VND' => 'Viet Nam Dong',
        'YER' => 'Yemen Rial',
        'ZWD' => 'Zimbabwe Dollar'
    );

    const SCHEMA_EVENT_TICKET_AVAILABILITY = array(
        'In stock' => 'InStock',
        'Sold out' => 'SoldOut',
        'Pre-order' => 'PreOrder'
    );

    const SCHEMA_ARTICLE_TYPES = array(
        'Article' => 'Article',
        'New article' => 'NewArticle',
        'Blog posting' => 'BlogPosting'

    );

    const SCHEMA_TYPES = array(
        'Website' => 'WebSite',
        'Article' => 'Article',
        'Breadcrumb' => 'BreadcrumbList',
        'Person' => 'Person',
        'Event' => 'Event',
        'FAQ page' => 'FAQPage',
        'How to' => 'HowTo',
        'Product' => 'Product',

    );

    const SCHEMA_AUTHOR_TYPES = array(
        'Person' => 'Person',
        'Organization' => 'Organization'

    );

    const COUNTRIES = array(
        'AF' => 'Afghanistan',
        'AX' => 'Åland Islands',
        'AL' => 'Albania',
        'DZ' => 'Algeria',
        'AS' => 'American Samoa',
        'AD' => 'Andorra',
        'AO' => 'Angola',
        'AI' => 'Anguilla',
        'AQ' => 'Antarctica',
        'AG' => 'Antigua & Barbuda',
        'AR' => 'Argentina',
        'AM' => 'Armenia',
        'AW' => 'Aruba',
        'AU' => 'Australia',
        'AT' => 'Austria',
        'AZ' => 'Azerbaijan',
        'BS' => 'Bahamas',
        'BH' => 'Bahrain',
        'BD' => 'Bangladesh',
        'BB' => 'Barbados',
        'BY' => 'Belarus',
        'BE' => 'Belgium',
        'BZ' => 'Belize',
        'BJ' => 'Benin',
        'BM' => 'Bermuda',
        'BT' => 'Bhutan',
        'BO' => 'Bolivia',
        'BA' => 'Bosnia & Herzegovina',
        'BW' => 'Botswana',
        'BV' => 'Bouvet Island',
        'BR' => 'Brazil',
        'IO' => 'British Indian Ocean Territory',
        'VG' => 'British Virgin Islands',
        'BN' => 'Brunei',
        'BG' => 'Bulgaria',
        'BF' => 'Burkina Faso',
        'BI' => 'Burundi',
        'KH' => 'Cambodia',
        'CM' => 'Cameroon',
        'CA' => 'Canada',
        'CV' => 'Cape Verde',
        'BQ' => 'Caribbean Netherlands',
        'KY' => 'Cayman Islands',
        'CF' => 'Central African Republic',
        'TD' => 'Chad',
        'CL' => 'Chile',
        'CN' => 'China',
        'CX' => 'Christmas Island',
        'CC' => 'Cocos (Keeling) Islands',
        'CO' => 'Colombia',
        'KM' => 'Comoros',
        'CG' => 'Congo - Brazzaville',
        'CD' => 'Congo - Kinshasa',
        'CK' => 'Cook Islands',
        'CR' => 'Costa Rica',
        'CI' => 'Côte d’Ivoire',
        'HR' => 'Croatia',
        'CU' => 'Cuba',
        'CW' => 'Curaçao',
        'CY' => 'Cyprus',
        'CZ' => 'Czechia',
        'DK' => 'Denmark',
        'DJ' => 'Djibouti',
        'DM' => 'Dominica',
        'DO' => 'Dominican Republic',
        'EC' => 'Ecuador',
        'EG' => 'Egypt',
        'SV' => 'El Salvador',
        'GQ' => 'Equatorial Guinea',
        'ER' => 'Eritrea',
        'EE' => 'Estonia',
        'SZ' => 'Eswatini',
        'ET' => 'Ethiopia',
        'FK' => 'Falkland Islands',
        'FO' => 'Faroe Islands',
        'FJ' => 'Fiji',
        'FI' => 'Finland',
        'FR' => 'France',
        'GF' => 'French Guiana',
        'PF' => 'French Polynesia',
        'TF' => 'French Southern Territories',
        'GA' => 'Gabon',
        'GM' => 'Gambia',
        'GE' => 'Georgia',
        'DE' => 'Germany',
        'GH' => 'Ghana',
        'GI' => 'Gibraltar',
        'GR' => 'Greece',
        'GL' => 'Greenland',
        'GD' => 'Grenada',
        'GP' => 'Guadeloupe',
        'GU' => 'Guam',
        'GT' => 'Guatemala',
        'GG' => 'Guernsey',
        'GN' => 'Guinea',
        'GW' => 'Guinea-Bissau',
        'GY' => 'Guyana',
        'HT' => 'Haiti',
        'HM' => 'Heard & McDonald Islands',
        'HN' => 'Honduras',
        'HK' => 'Hong Kong SAR China',
        'HU' => 'Hungary',
        'IS' => 'Iceland',
        'IN' => 'India',
        'ID' => 'Indonesia',
        'IR' => 'Iran',
        'IQ' => 'Iraq',
        'IE' => 'Ireland',
        'IM' => 'Isle of Man',
        'IL' => 'Israel',
        'IT' => 'Italy',
        'JM' => 'Jamaica',
        'JP' => 'Japan',
        'JE' => 'Jersey',
        'JO' => 'Jordan',
        'KZ' => 'Kazakhstan',
        'KE' => 'Kenya',
        'KI' => 'Kiribati',
        'KW' => 'Kuwait',
        'KG' => 'Kyrgyzstan',
        'LA' => 'Laos',
        'LV' => 'Latvia',
        'LB' => 'Lebanon',
        'LS' => 'Lesotho',
        'LR' => 'Liberia',
        'LY' => 'Libya',
        'LI' => 'Liechtenstein',
        'LT' => 'Lithuania',
        'LU' => 'Luxembourg',
        'MO' => 'Macao SAR China',
        'MG' => 'Madagascar',
        'MW' => 'Malawi',
        'MY' => 'Malaysia',
        'MV' => 'Maldives',
        'ML' => 'Mali',
        'MT' => 'Malta',
        'MH' => 'Marshall Islands',
        'MQ' => 'Martinique',
        'MR' => 'Mauritania',
        'MU' => 'Mauritius',
        'YT' => 'Mayotte',
        'MX' => 'Mexico',
        'FM' => 'Micronesia',
        'MD' => 'Moldova',
        'MC' => 'Monaco',
        'MN' => 'Mongolia',
        'ME' => 'Montenegro',
        'MS' => 'Montserrat',
        'MA' => 'Morocco',
        'MZ' => 'Mozambique',
        'MM' => 'Myanmar (Burma)',
        'NA' => 'Namibia',
        'NR' => 'Nauru',
        'NP' => 'Nepal',
        'NL' => 'Netherlands',
        'NC' => 'New Caledonia',
        'NZ' => 'New Zealand',
        'NI' => 'Nicaragua',
        'NE' => 'Niger',
        'NG' => 'Nigeria',
        'NU' => 'Niue',
        'NF' => 'Norfolk Island',
        'KP' => 'North Korea',
        'MK' => 'North Macedonia',
        'MP' => 'Northern Mariana Islands',
        'NO' => 'Norway',
        'OM' => 'Oman',
        'PK' => 'Pakistan',
        'PW' => 'Palau',
        'PS' => 'Palestinian Territories',
        'PA' => 'Panama',
        'PG' => 'Papua New Guinea',
        'PY' => 'Paraguay',
        'PE' => 'Peru',
        'PH' => 'Philippines',
        'PN' => 'Pitcairn Islands',
        'PL' => 'Poland',
        'PT' => 'Portugal',
        'PR' => 'Puerto Rico',
        'QA' => 'Qatar',
        'RE' => 'Réunion',
        'RO' => 'Romania',
        'RU' => 'Russia',
        'RW' => 'Rwanda',
        'WS' => 'Samoa',
        'SM' => 'San Marino',
        'ST' => 'São Tomé & Príncipe',
        'SA' => 'Saudi Arabia',
        'SN' => 'Senegal',
        'RS' => 'Serbia',
        'SC' => 'Seychelles',
        'SL' => 'Sierra Leone',
        'SG' => 'Singapore',
        'SX' => 'Sint Maarten',
        'SK' => 'Slovakia',
        'SI' => 'Slovenia',
        'SB' => 'Solomon Islands',
        'SO' => 'Somalia',
        'ZA' => 'South Africa',
        'GS' => 'South Georgia & South Sandwich Islands',
        'KR' => 'South Korea',
        'SS' => 'South Sudan',
        'ES' => 'Spain',
        'LK' => 'Sri Lanka',
        'BL' => 'St. Barthélemy',
        'SH' => 'St. Helena',
        'KN' => 'St. Kitts & Nevis',
        'LC' => 'St. Lucia',
        'MF' => 'St. Martin',
        'PM' => 'St. Pierre & Miquelon',
        'VC' => 'St. Vincent & Grenadines',
        'SD' => 'Sudan',
        'SR' => 'Suriname',
        'SJ' => 'Svalbard & Jan Mayen',
        'SE' => 'Sweden',
        'CH' => 'Switzerland',
        'SY' => 'Syria',
        'TW' => 'Taiwan',
        'TJ' => 'Tajikistan',
        'TZ' => 'Tanzania',
        'TH' => 'Thailand',
        'TL' => 'Timor-Leste',
        'TG' => 'Togo',
        'TK' => 'Tokelau',
        'TO' => 'Tonga',
        'TT' => 'Trinidad & Tobago',
        'TN' => 'Tunisia',
        'TR' => 'Turkey',
        'TM' => 'Turkmenistan',
        'TC' => 'Turks & Caicos Islands',
        'TV' => 'Tuvalu',
        'UM' => 'U.S. Outlying Islands',
        'VI' => 'U.S. Virgin Islands',
        'UG' => 'Uganda',
        'UA' => 'Ukraine',
        'AE' => 'United Arab Emirates',
        'GB' => 'United Kingdom',
        'US' => 'United States',
        'UY' => 'Uruguay',
        'UZ' => 'Uzbekistan',
        'VU' => 'Vanuatu',
        'VA' => 'Vatican City',
        'VE' => 'Venezuela',
        'VN' => 'Vietnam',
        'WF' => 'Wallis & Futuna',
        'EH' => 'Western Sahara',
        'YE' => 'Yemen',
        'ZM' => 'Zambia',
        'ZW' => 'Zimbabwe',
    );


    const PRODUCT_IDENTIFICATION_PROPERTIES = array(
        'sku',
        'gtin8',
        'gtin13',
        'gtin14',
        'mpn'
    );

    const PRODUCT_OFFER_TYPES = array(
        'Aggregate Offer' => 'AggregateOffer',
        'Offer' => 'Offer'
    );


    const PRODUCT_AVAILABILITY = array(
        'Out of stock' => 'OutOffStock',

        'In stock' => 'InStock',

        'Online only' => 'OnlineOnly',

        'In store only' => 'InStoreOnly',

        'Pre-order' => 'PreOrder',

        'Pre-sale' => 'PreSale',

        'Limited availability' => 'LimitedAvailability',

        'Sold out' => 'SoldOut',

        'Discontinued' => 'Discontinued'

    );


    const PRODUCT_CONDITION = array(
        'New' => 'NewCondition',
        'Used' => 'UsedCondition',
        'Refurbished' => 'RefurbishedCondition',
        'Damaged' => 'DamagedCondition'
    );

    const POST_META_BOX = array(
        'disable_sitemap',
        'disable_indexnow',
        'disable_google_indexing',
        'keywords',
        'title',
        'description',
        'schema_type',
        'structured_data_method',
        'article_type',
        'custom_structured_data',
        'publisher',
        'author_type',
        'person',
        'event',
        'how_to',
        'product',
        'article',
        'breadcrumb',
        'faq_page',
        'website'
    );

    const PMB_GENERAL_NOTICE = 'If no option is selected in 
    Schema@Type and the output of structured data is activated in 
    the header, a combination of all possible schema types will be
    generated and output in the header, but if no schema would be present,
    a standard will be entered person, website and breadcrumb consists';


    const INDEX_FAQS_LEGACY = array(
        array(
            'q' => 'How does the dynamic XML sitemap work?',
            'a' => 'RSO Plugin generates the sitemap dynamically when sitemap.xml or sitemap_index.xml is requested. It helps search engines discover eligible posts, pages, categories, and custom post types.',
            'link' => 'admin.php?page=rsosesu_settings',
            'type' => 'sitemap'
        ),
        array(
            'q' => 'What is a static sitemap?',
            'a' => 'A static sitemap is a downloadable XML file generated by the plugin. Use it when you need a fixed sitemap file for review, delivery, or external use.',
            'link' => 'admin.php?page=rsosesu_base',
            'type' => 'sitemap'
        ),
        array(
            'q' => 'Which content appears in the sitemap?',
            'a' => 'Choose the post types to include and exclude categories or individual post IDs in the Sitemap settings. Posts marked as excluded in the RSO meta box are not added to the sitemap.',
            'link' => 'admin.php?page=rsosesu_settings',
            'type' => 'sitemap'
        ),
        array(
            'q' => 'Are sitemap URLs clickable in the browser?',
            'a' => 'Yes. The XML sitemap uses a local browser stylesheet that makes sitemap, page, image and alternate-language URLs clickable. Search engines still receive standards-compliant XML.',
            'link' => 'admin.php?page=rsosesu_settings',
            'type' => 'sitemap'
        ),
        array(
            'q' => 'What do sitemap priority and change frequency mean?',
            'a' => 'These values provide optional guidance about the relative importance of a URL and how often it is expected to change. Configure them by content type in the Sitemap settings.',
            'link' => 'admin.php?page=rsosesu_settings',
            'type' => 'sitemap'
        ),
        array(
            'q' => 'What structured data can RSO Plugin generate?',
            'a' => 'RSO Plugin supports Schema.org structured data for websites, articles, breadcrumbs, people, events, FAQ pages, how-to guides, and products.',
            'link' => 'admin.php?page=rsosesu_settings',
            'type' => 'schema'
        ),
        array(
            'q' => 'How do I enable structured data?',
            'a' => 'Enable Structured Data in the Schema settings. You can then select and configure the appropriate schema type for individual posts, pages, and custom post types in the RSO meta box.',
            'link' => 'admin.php?page=rsosesu_settings',
            'type' => 'schema'
        ),
        array(
            'q' => 'Can I use custom schema markup?',
            'a' => 'Yes. The RSO meta box lets you define custom structured data for individual content items when the standard schema fields do not cover your requirements.',
            'link' => 'admin.php?page=rsosesu_settings',
            'type' => 'schema'
        ),
        array(
            'q' => 'How can I exclude an individual post from RSO features?',
            'a' => 'Use the RSO meta box on the edit screen to exclude a post from the sitemap, IndexNow, or Google Indexing. The same box also lets you configure SEO and schema data for that post.',
            'link' => 'admin.php?page=rsosesu_settings',
            'type' => 'settings'
        ),
        array(
            'q' => 'What does the crawler analyse?',
            'a' => 'The crawler collects technical and content-related SEO data, including titles, meta descriptions, headings, links, images, videos, scripts, content length, and word count.',
            'link' => 'admin.php?page=rsosesu_crawler',
            'type' => 'crawler'
        ),
        array(
            'q' => 'How do I keep crawler data up to date?',
            'a' => 'Use the Cache and Cronjob settings to refresh crawler, sitemap, and SEO data automatically. The refresh frequency can be configured in the plugin settings.',
            'link' => 'admin.php?page=rsosesu_settings',
            'type' => 'crawler'
        ),
        array(
            'q' => 'Can I export crawler reports?',
            'a' => 'Yes. The crawler view can generate PDF reports and provides detailed per-page information to help you review your website’s SEO data.',
            'link' => 'admin.php?page=rsosesu_crawler',
            'type' => 'crawler'
        ),
        array(
            'q' => 'Why should I reset the cache after changing settings?',
            'a' => 'RSO Plugin caches sitemap, crawler, and SEO data for performance. Reset the relevant cache after major configuration or content changes to make the updated data available immediately.',
            'link' => 'admin.php?page=rsosesu_settings',
            'type' => 'settings'
        ),
        array(
            'q' => 'How does the virtual robots.txt file work?',
            'a' => 'When enabled, RSO Plugin serves a virtual robots.txt file and can automatically include the URL of your sitemap. You can also add your own robots directives.',
            'link' => 'admin.php?page=rsosesu_settings',
            'type' => 'settings'
        ),
        array(
            'q' => 'What is IndexNow?',
            'a' => 'IndexNow notifies supported search engines, including Bing and Yandex, when eligible content is updated. It can be enabled globally and disabled for individual posts.',
            'link' => 'admin.php?page=rsosesu_settings',
            'type' => 'settings'
        ),
        array(
            'q' => 'How do I use Google Indexing?',
            'a' => 'Enable Google Indexing in the settings and add the service-account JSON credentials. You can then exclude individual posts from Google Indexing in the RSO meta box.',
            'link' => 'admin.php?page=rsosesu_settings',
            'type' => 'settings'
        ),
        array(
            'q' => 'Can I manage SEO settings while editing a post?',
            'a' => 'Yes. The RSO panel is available directly in the WordPress editor. Use it to manage the sitemap, indexing, SEO information, and structured data for the post you are working on.',
            'link' => 'admin.php?page=rsosesu_settings',
            'type' => 'settings'
        ),
        array(
            'q' => 'When are my post-level RSO changes saved?',
            'a' => 'Your RSO settings are saved together with the post when you save, update, or publish it in WordPress. This keeps the page content and its SEO settings in one workflow.',
            'link' => 'admin.php?page=rsosesu_settings',
            'type' => 'settings'
        ),
        array(
            'q' => 'Can I choose a different schema type for each post?',
            'a' => 'Yes. Choose the schema type that best matches the content of the post, such as an article, product, event, FAQ, person, or how-to guide, and complete only the relevant fields.',
            'link' => 'admin.php?page=rsosesu_settings',
            'type' => 'schema'
        ),
        array(
            'q' => 'How can I review and improve a page from the crawler?',
            'a' => 'Open the crawler report to see an overview of your pages. Select More Info for a detailed view or Edit to open the page directly in WordPress and make improvements.',
            'link' => 'admin.php?page=rsosesu_crawler',
            'type' => 'crawler'
        ),
    );

    /** Offline fallback. The licensed plugin refreshes this catalogue from the API. */
    const INDEX_FAQS = array(
        array('q' => 'How does the dynamic XML sitemap work?', 'a' => 'RSO generates the sitemap when sitemap.xml or sitemap_index.xml is requested. Both URLs lead to the current sitemap index and include eligible WordPress content without requiring a physical XML file.', 'link' => 'admin.php?page=rsosesu_settings', 'type' => 'sitemap'),
        array('q' => 'Why does the dynamic sitemap return 404 after an update?', 'a' => 'RSO registers and refreshes the required WordPress rewrite rules automatically. If another plugin or server cache still serves an old route, save Permalinks once and clear the WordPress and server caches.', 'link' => 'admin.php?page=rsosesu_settings', 'type' => 'sitemap'),
        array('q' => 'What is a static sitemap?', 'a' => 'A static sitemap is a generated XML file for review, delivery, or external use. The dynamic sitemap is usually preferable because it always reflects the current eligible content.', 'link' => 'admin.php?page=rsosesu_base', 'type' => 'sitemap'),
        array('q' => 'Which content appears in the sitemap?', 'a' => 'Select the post types to include and exclude categories or individual post IDs in the Sitemap settings. Content disabled through the RSO post meta panel is omitted as well.', 'link' => 'admin.php?page=rsosesu_settings', 'type' => 'sitemap'),
        array('q' => 'Why is the sitemap split into child files?', 'a' => 'Large result sets are divided into child sitemaps so crawlers receive manageable files. The sitemap index links to every generated child sitemap and its pages.', 'link' => 'admin.php?page=rsosesu_settings', 'type' => 'sitemap'),
        array('q' => 'Can I display the sitemap in a readable format?', 'a' => 'Yes. RSO attaches a local presentation stylesheet while keeping the response standards-compliant XML. Search engines receive only supported sitemap elements.', 'link' => 'admin.php?page=rsosesu_settings', 'type' => 'sitemap'),
        array('q' => 'What do sitemap priority and change frequency mean?', 'a' => 'They are optional hints about the relative importance of a URL and its expected update frequency. Configure them by content type; they do not guarantee crawl or ranking behaviour.', 'link' => 'admin.php?page=rsosesu_settings', 'type' => 'sitemap'),
        array('q' => 'How is the sitemap added to robots.txt?', 'a' => 'When the virtual robots.txt integration is enabled, RSO adds the dynamic sitemap URL automatically. Existing custom directives can be retained in the settings.', 'link' => 'admin.php?page=rsosesu_settings', 'type' => 'sitemap'),

        array('q' => 'What structured data can RSO generate?', 'a' => 'RSO supports Schema.org data for websites, articles, breadcrumbs, people, events, FAQ pages, how-to guides, and products.', 'link' => 'admin.php?page=rsosesu_settings', 'type' => 'schema'),
        array('q' => 'How do I enable structured data?', 'a' => 'Enable Structured Data globally, then select and configure the matching schema type for each post, page, or custom post type in the RSO post meta panel.', 'link' => 'admin.php?page=rsosesu_settings', 'type' => 'schema'),
        array('q' => 'Can I use custom schema markup?', 'a' => 'Yes. The post meta panel accepts custom structured data when the standard schema fields do not cover the content. Use valid JSON-LD and test the final page output.', 'link' => 'admin.php?page=rsosesu_settings', 'type' => 'schema'),
        array('q' => 'Can I choose a different schema type for each post?', 'a' => 'Yes. Choose the type that best represents the individual content, such as Article, Product, Event, FAQ, Person, or HowTo, and complete only its relevant fields.', 'link' => 'admin.php?page=rsosesu_settings', 'type' => 'schema'),
        array('q' => 'How do I avoid duplicate schema output?', 'a' => 'Check whether your theme or another SEO plugin already outputs the same schema type. Disable one source or use custom structured data so each entity has one clear authoritative definition.', 'link' => 'admin.php?page=rsosesu_settings', 'type' => 'schema'),

        array('q' => 'What does the crawler analyse?', 'a' => 'The crawler reviews titles, meta descriptions, headings, text length, words, images, videos, scripts, anchors, internal and external links, HTTP errors, performance signals, and additional technical SEO criteria.', 'link' => 'admin.php?page=rsosesu_crawler', 'type' => 'crawler'),
        array('q' => 'Where do the new premium-analysis criteria come from?', 'a' => 'The current premium criteria and scoring logic are maintained centrally in the licensed RSO API. The WordPress plugin sends the selected page for analysis and displays the structured result returned by the API.', 'link' => 'admin.php?page=rsosesu_crawler', 'type' => 'crawler'),
        array('q' => 'What is the difference between crawler data and premium analysis?', 'a' => 'The crawler stores the site overview and raw page details. Premium analysis evaluates the selected document with the extended API criteria and returns grouped findings, severity, evidence, and recommendations.', 'link' => 'admin.php?page=rsosesu_crawler', 'type' => 'crawler'),
        array('q' => 'Where can I see scripts, videos, anchors, and link errors?', 'a' => 'Open More Info for a crawler item. The detail view includes the available raw sections for scripts, media, anchors, links, headings, images, metadata, and detected response errors.', 'link' => 'admin.php?page=rsosesu_crawler', 'type' => 'crawler'),
        array('q' => 'What do crawler error links mean?', 'a' => 'Error links are URLs whose checks returned an unsuccessful HTTP status, a connection problem, or another crawl issue. Review redirects and temporary failures before removing or changing a link.', 'link' => 'admin.php?page=rsosesu_crawler', 'type' => 'crawler'),
        array('q' => 'Can I export crawler results as PDF or XML?', 'a' => 'Yes. Generate PDF or XML exports for one page, a selected group, or the complete crawler result. The exports include the expanded criteria and available detail data.', 'link' => 'admin.php?page=rsosesu_crawler', 'type' => 'crawler'),
        array('q' => 'How do I analyse several pages together?', 'a' => 'Select the desired crawler rows and start the batch premium analysis or a combined export. A premium analysis batch accepts up to 25 pages per request.', 'link' => 'admin.php?page=rsosesu_crawler', 'type' => 'crawler'),
        array('q' => 'How do I keep crawler data up to date?', 'a' => 'Configure crawler cache and cronjob intervals in Settings. After important content or configuration changes, reset the relevant cache to request fresh data immediately.', 'link' => 'admin.php?page=rsosesu_settings', 'type' => 'crawler'),
        array('q' => 'Why can an analysis value be empty?', 'a' => 'A value can be unavailable when the page could not be fetched, the element does not exist, access is blocked, or the server did not provide the metric. The detail view shows available fetch and error information.', 'link' => 'admin.php?page=rsosesu_crawler', 'type' => 'crawler'),
        array('q' => 'How can I improve a page from the crawler?', 'a' => 'Use More Info to inspect findings and evidence, then use Edit to open the WordPress content. Re-crawl or reset the crawler cache after publishing the improvements.', 'link' => 'admin.php?page=rsosesu_crawler', 'type' => 'crawler'),

        array('q' => 'Why does the analysis service require an account?', 'a' => 'The local plugin interface is freely available. An active service account is required when requesting crawling, analysis, metadata generation, or other processing performed by the external RSO API.', 'link' => 'admin.php?page=rsosesu_base', 'type' => 'settings'),
        array('q' => 'Which functions live in the plugin and which live in the API?', 'a' => 'WordPress integration, page collection, post meta, sitemap delivery, and local fallbacks remain in the plugin. Premium criteria, analysis logic, protected interface assets, and the canonical FAQ catalogue are maintained in the API.', 'link' => 'admin.php?page=rsosesu_base', 'type' => 'settings'),
        array('q' => 'Does updating the plugin remove the license activation?', 'a' => 'A normal update or deployment replaces plugin files but keeps the WordPress database and its activation state. Deleting database tables or explicitly deactivating the license can require a new activation.', 'link' => 'admin.php?page=rsosesu_base', 'type' => 'settings'),
        array('q' => 'Why should I reset the cache after changing settings?', 'a' => 'RSO caches sitemap, crawler, and SEO data for performance. Reset the relevant cache after major configuration or content changes when the new result must be visible immediately.', 'link' => 'admin.php?page=rsosesu_settings', 'type' => 'settings'),
        array('q' => 'How does the virtual robots.txt file work?', 'a' => 'When enabled, RSO serves or extends the virtual robots.txt response, can include the sitemap URL, and lets you add custom crawler directives.', 'link' => 'admin.php?page=rsosesu_settings', 'type' => 'settings'),
        array('q' => 'What is IndexNow?', 'a' => 'IndexNow notifies supported search engines when eligible content changes. It can be enabled globally and disabled for individual posts through the RSO post meta panel.', 'link' => 'admin.php?page=rsosesu_settings', 'type' => 'settings'),
        array('q' => 'How do I use Google Indexing?', 'a' => 'Enable Google Indexing and add valid service-account JSON credentials. Individual posts can be excluded through their RSO post meta settings.', 'link' => 'admin.php?page=rsosesu_settings', 'type' => 'settings'),
        array('q' => 'Can I manage RSO while editing a post?', 'a' => 'Yes. The responsive RSO post meta panel lets you manage sitemap exclusion, indexing, SEO fields, and structured data without leaving the WordPress editor.', 'link' => 'admin.php?page=rsosesu_settings', 'type' => 'settings'),
        array('q' => 'When are post-level RSO changes saved?', 'a' => 'They are saved with the post when you save, update, or publish it. This keeps the page content and its RSO configuration in the same workflow.', 'link' => 'admin.php?page=rsosesu_settings', 'type' => 'settings'),
        array('q' => 'What page data is sent to the API for premium analysis?', 'a' => 'For a requested premium analysis, the plugin sends the selected page URL, title, and page markup to the licensed RSO API. The capability stays server-side and is not exposed to the browser.', 'link' => 'admin.php?page=rsosesu_crawler', 'type' => 'settings'),
        array('q' => 'Does the RSO interface work on mobile screens?', 'a' => 'The start page, crawler table, detail view, premium analysis, settings, activation screen, and post meta interface adapt to narrow screens. Wide data tables can be scrolled horizontally where needed.', 'link' => 'admin.php?page=rsosesu_base', 'type' => 'settings'),
    );
}
