<?php


namespace Raschgroup\SeoSuite;

use Raschgroup\SeoSuite\Sitemap;

class Redirects
{
    public const REWRITE_VERSION = '20260901';

    private static ?Redirects $instance = null;

    public static function get_instance(): Redirects
    {
        if (null == static::$instance) {
            static::$instance = new static();
        }
        return static::$instance;
    }


    public function __construct()
    {
        add_filter('query_vars', [$this, 'add_query_vars']);
        // Run before redirect_canonical so XML endpoints never receive a
        // trailing-slash redirect that turns them into a different URL.
        add_action('template_redirect', [$this, 'template_redirects'], 0);
        add_action('init', [self::class, 'registerRewriteRules'], 5);
        add_action('init', [$this, 'maybeFlushRewriteRules'], 99);

        add_filter('rewrite_rules_array', function($rewrite_rules){
          
            foreach ($rewrite_rules as $rwr_key => $rwr_value) {
                if (strpos($rwr_value, 'xml_sitemap')!==false) {
                    unset($rewrite_rules[$rwr_key]);
                }
            }
                       
            return $rewrite_rules;

        });
    }

    public static function registerRewriteRules(): void
    {
        $typePattern = '([a-z0-9_-]+)';

        add_rewrite_rule('^sitemap_index\.xml$', 'index.php?rash_sitemap=index', 'top');
        add_rewrite_rule('^sitemap\.xml$', 'index.php?rash_sitemap=index', 'top');
        add_rewrite_rule('^sitemap_' . $typePattern . '-([0-9]+)\.xml$', 'index.php?rash_sitemap=$matches[1]&rash_sitemap_page=$matches[2]', 'top');
        add_rewrite_rule('^sitemap-' . $typePattern . '-([0-9]+)\.xml$', 'index.php?rash_sitemap=$matches[1]&rash_sitemap_page=$matches[2]', 'top');
        add_rewrite_rule('^sitemap_' . $typePattern . '\.xml$', 'index.php?rash_sitemap=$matches[1]', 'top');
        add_rewrite_rule('^sitemap-' . $typePattern . '\.xml$', 'index.php?rash_sitemap=$matches[1]', 'top');
        add_rewrite_rule('^robots\.txt$', 'index.php?robots=1', 'top');
    }

    public function maybeFlushRewriteRules(): void
    {
        if (get_option('rsosesu_rewrite_version') === self::REWRITE_VERSION) {
            return;
        }

        flush_rewrite_rules(false);
        update_option('rsosesu_rewrite_version', self::REWRITE_VERSION, false);
    }



    public function add_query_vars($vars)
    {

        $vars[] = 'rash_sitemap';
        $vars[] = 'rash_sitemap_page';

        return $vars;

    }
    public function template_redirects()
    {
        global $wp_query;
        $sitemapType = get_query_var('rash_sitemap');
        $sitemapPage = get_query_var('rash_sitemap_page');

        // Fallback for deployments where the web server still uses stale
        // rewrite rules. Requests routed to WordPress must still render.
        if (empty($sitemapType) && $wp_query->is_404) {
            $requestedSitemap = self::sitemapFromRequestUri();
            if ($requestedSitemap !== null) {
                $sitemapType = $requestedSitemap['type'];
                $sitemapPage = $requestedSitemap['page'];
            }
        }

        if (!empty($sitemapType)) {
            $wp_query->is_404 = false;
            status_header(200);
            do_action(
                'rsosesu-render_sitemap_dynamically',
                sanitize_key((string)$sitemapType),
                !empty($sitemapPage) ? max(1, (int)$sitemapPage) : 1
            );

            exit;
        }
    }

    private static function sitemapFromRequestUri(): ?array
    {
        $requestPath = isset($_SERVER['REQUEST_URI'])
            ? (string)wp_parse_url(sanitize_text_field(wp_unslash($_SERVER['REQUEST_URI'])), PHP_URL_PATH)
            : '';
        $homePath = (string)wp_parse_url(home_url('/'), PHP_URL_PATH);
        if ($homePath !== '/' && str_starts_with($requestPath, rtrim($homePath, '/') . '/')) {
            $requestPath = substr($requestPath, strlen(rtrim($homePath, '/')));
        }
        $filename = trim($requestPath, '/');

        if (in_array($filename, array('sitemap.xml', 'sitemap_index.xml'), true)) {
            return array('type' => 'index', 'page' => 1);
        }
        if (preg_match('~^sitemap[-_]([a-z0-9_-]+?)(?:-([0-9]+))?\.xml$~i', $filename, $matches)) {
            return array(
                'type' => sanitize_key($matches[1]),
                'page' => isset($matches[2]) ? max(1, (int)$matches[2]) : 1,
            );
        }

        return null;
    }

}
