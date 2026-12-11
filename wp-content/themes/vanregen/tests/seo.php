<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

define('OBJECT', 'OBJECT');
class WP_Post {
    public $ID, $post_type, $post_name, $post_status, $post_title, $post_excerpt, $post_content;
}
function add_action(...$args) {}
function add_filter(...$args) {
    $GLOBALS['filters'][$args[0]][] = $args[1];
}
function add_rewrite_rule($pattern, $query, $position) {
    $GLOBALS['rewrites'][$pattern] = $query;
}
function remove_action(...$args) {}
function get_option($key) {
    return $GLOBALS['options'][$key] ?? false;
}
function vanregen_get_site_seo_settings() {
    return array_merge(array('default_robots' => $GLOBALS['default_robots']), $GLOBALS['seo_settings'] ?? array());
}
function get_post_meta($id, $key, $single) {
    return $GLOBALS['meta'][$id][$key] ?? '';
}
function get_post($id) {
    return $GLOBALS['posts'][$id] ?? null;
}
function get_page_by_path($slug, $output, $type) {
    foreach ($GLOBALS['posts'] as $post) {
        if ($post->post_type === $type && $post->post_name === $slug) {
            return $post;
        }
    }
    return null;
}
function get_permalink($post) {
    return 'https://example.test/' . $post->post_type . '/' . $post->post_name . '/';
}
function wp_force_plain_post_permalink($post) {
    return $post->post_status === 'draft';
}
function home_url($path) {
    return 'https://example.test' . $path;
}
function admin_url($path = '') {
    return 'https://example.test/wp-admin/' . $path;
}
function wp_parse_url($url, $component) {
    return parse_url($url, $component);
}
function get_query_var($key) {
    return $key === 'vanregen_robots' ? 1 : '';
}
function status_header($status) {}
function get_queried_object() {
    return $GLOBALS['queried'];
}
function get_the_title($post) {
    return $post->post_title;
}
function get_theme_mod($key) {
    return false;
}
function get_bloginfo($key) {
    return 'Van Regen';
}
function get_locale() {
    return 'en_IN';
}
function is_admin() {
    return false;
}
function is_feed() {
    return false;
}
function is_robots() {
    return false;
}
function is_singular($types = null) {
    return $types === null || in_array($GLOBALS['queried']->post_type, (array) $types, true);
}
function has_post_thumbnail($id) {
    return false;
}
function attachment_url_to_postid($url) {
    return 0;
}
function strip_shortcodes($value) {
    return $value;
}
function esc_url_raw($value) {
    return $value;
}
function wp_json_encode($value, $flags) {
    return json_encode($value, $flags);
}
function __($value, $domain) {
    return $value;
}
function get_template_directory_uri() {
    return 'https://example.test/theme';
}
function has_nav_menu($location) {
    return false;
}
function is_front_page() {
    return $GLOBALS['queried']->ID === $GLOBALS['options']['page_on_front'];
}
function is_page($slug) {
    return $GLOBALS['queried']->post_type === 'page' && $GLOBALS['queried']->post_name === $slug;
}
function is_404() {
    return false;
}
function is_author() {
    return false;
}
function is_search() {
    return $GLOBALS['search'] ?? false;
}
function is_date() {
    return false;
}
function is_archive() {
    return false;
}
function is_post_type_archive() {
    return false;
}
function language_attributes() {}
function body_class() {}
function wp_head() {}
function wp_body_open() {}
function bloginfo($key) {
    echo $key === 'charset' ? 'UTF-8' : 'Van Regen';
}
function esc_attr_e($value, $domain) {
    echo esc_attr($value);
}
function esc_html_e($value, $domain) {
    echo esc_html($value);
}
function esc_html__($value, $domain) {
    return esc_html($value);
}
function apply_filters($hook, $value) {
    return $value;
}
function wp_strip_all_tags($value) {
    return strip_tags($value);
}
function absint($value) {
    return abs((int) $value);
}
function get_posts($args) {
    $result = array();
    foreach ($GLOBALS['posts'] as $post) {
        if ($post->post_type !== $args['post_type'] || $post->post_status !== 'publish') {
            continue;
        }
        if (isset($args['post_name__in']) && !in_array($post->post_name, $args['post_name__in'], true)) {
            continue;
        }
        if (isset($args['meta_query'])) {
            $matches = false;
            foreach ($args['meta_query'] as $condition) {
                if (!is_array($condition)) {
                    continue;
                }
                $key = $condition['key'];
                $exists = array_key_exists($key, $GLOBALS['meta'][$post->ID] ?? array());
                $value = get_post_meta($post->ID, $key, true);
                $compare = $condition['compare'] ?? '=';
                if (($compare === 'NOT EXISTS' && !$exists)
                    || ($compare === 'LIKE' && $exists && strpos($value, $condition['value']) !== false)
                    || ($compare === '!=' && $exists && $value !== $condition['value'])
                    || ($compare === '=' && $exists && $value === $condition['value'])) {
                    $matches = true;
                }
            }
            if (!$matches) {
                continue;
            }
        }
        $result[] = ($args['fields'] ?? '') === 'ids' ? $post->ID : $post;
    }
    return $result;
}
function esc_url($value) {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
function esc_attr($value) {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
function esc_html($value) {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
function expect($condition, $message) {
    if (!$condition) {
        fwrite(STDERR, "FAIL: $message\n");
        exit(1);
    }
}
function post($id, $type, $slug, $status = 'publish') {
    $post = new WP_Post();
    $post->ID = $id;
    $post->post_type = $type;
    $post->post_name = $slug;
    $post->post_status = $status;
    $post->post_title = $slug;
    $post->post_excerpt = '';
    $post->post_content = '';
    return $post;
}

require dirname(__DIR__) . '/functions.php';

expect(in_array('vanregen_blog_post_permalink', $GLOBALS['filters']['post_link'] ?? array(), true), 'standard WordPress posts use the blog permalink filter');
$article = post(12, 'post', 'asset-retirement');
expect(vanregen_blog_post_permalink('https://example.test/old-path/', $article) === 'https://example.test/resources/blog/asset-retirement/', 'blog permalinks match the Resources route');
expect(vanregen_blog_post_permalink('https://example.test/old-path/', $article, true) === 'https://example.test/resources/blog/%postname%/', 'blog slug remains editable in sample permalinks');
expect(vanregen_blog_post_permalink('https://example.test/?p=12', post(12, 'post', '', 'draft')) === 'https://example.test/?p=12', 'unpublished blog preview links are preserved');
expect(vanregen_blog_post_permalink('https://example.test/contact/', post(13, 'page', 'contact')) === 'https://example.test/contact/', 'blog permalink filter leaves pages unchanged');
vanregen_register_blog_rewrites();
expect(($GLOBALS['rewrites']['^resources/blog/([^/]+)/?$'] ?? '') === 'index.php?name=$matches[1]', 'canonical blog detail route resolves WordPress posts');
expect(($GLOBALS['rewrites']['^blog/([^/]+)/?$'] ?? '') === 'index.php?name=$matches[1]', 'legacy blog detail URLs still resolve for canonical redirects');

$GLOBALS['options'] = array('page_on_front' => 1, 'blog_public' => 1);
if (($argv[1] ?? '') === 'robots-private') {
    $GLOBALS['options']['blog_public'] = 0;
    vanregen_render_robots_file();
}
if (($argv[1] ?? '') === 'robots-public') {
    vanregen_render_robots_file();
}
$GLOBALS['default_robots'] = 'index';
$GLOBALS['posts'] = array(
    1 => post(1, 'page', 'home'),
    2 => post(2, 'page', 'e-waste-recycling'),
    3 => post(3, 'services', 'e-waste-recycling'),
    4 => post(4, 'page', 'ordinary'),
    5 => post(5, 'page', 'excluded'),
    6 => post(6, 'page', 'custom-canonical'),
    7 => post(7, 'page', 'self-canonical'),
    8 => post(8, 'page', 'noindex'),
    9 => post(9, 'page', 'projects'),
    10 => post(10, 'projects', 'case-study'),
    11 => post(11, 'page', 'services'),
);
$GLOBALS['meta'] = array(
    5 => array('vanregen_seo_sitemap_exclude' => '1'),
    6 => array('vanregen_seo_canonical_url' => 'https://example.test/preferred/'),
    7 => array('vanregen_seo_canonical_url' => get_permalink($GLOBALS['posts'][7])),
    8 => array('vanregen_seo_robots' => 'noindex,follow'),
);

$alias = $GLOBALS['posts'][2];
$service = $GLOBALS['posts'][3];
expect(vanregen_seo_canonical_url($alias) === get_permalink($service), 'alias uses the published service canonical');
$result = vanregen_filter_sitemap_posts(array('post_type' => 'page', 'post__not_in' => array(99)));
$excluded = $result['post__not_in'];
foreach (array(2, 5, 6, 8, 99) as $id) {
    expect(in_array($id, $excluded, true), "sitemap excludes item $id");
}
foreach (array(1, 4, 7) as $id) {
    expect(!in_array($id, $excluded, true), "sitemap retains item $id");
}

$GLOBALS['meta'][2]['vanregen_seo_canonical_url'] = 'https://example.test/editor-choice/';
expect(vanregen_seo_canonical_url($alias) === 'https://example.test/editor-choice/', 'page canonical override takes precedence');
unset($GLOBALS['meta'][2]['vanregen_seo_canonical_url']);
$GLOBALS['meta'][3]['vanregen_seo_canonical_url'] = 'https://example.test/service-choice/';
expect(vanregen_seo_canonical_url($alias) === 'https://example.test/service-choice/', 'alias follows service canonical override');
unset($GLOBALS['meta'][3]['vanregen_seo_canonical_url']);
$GLOBALS['meta'][3]['vanregen_seo_robots'] = 'noindex,follow';
expect(vanregen_seo_canonical_url($alias) === get_permalink($alias), 'alias does not canonicalize to a noindexed service');
unset($GLOBALS['meta'][3]['vanregen_seo_robots']);
$service->post_status = 'draft';
expect(vanregen_seo_canonical_url($alias) === get_permalink($alias), 'alias does not canonicalize to a draft service');
$service->post_status = 'publish';

$GLOBALS['default_robots'] = 'noindex';
$GLOBALS['meta'][4]['vanregen_seo_robots'] = 'index,follow';
$result = vanregen_filter_sitemap_posts(array('post_type' => 'page'));
expect(in_array(1, $result['post__not_in'], true), 'site-wide noindex excludes inherited pages');
expect(!in_array(4, $result['post__not_in'], true), 'explicit index override remains in sitemap');

ob_start();
vanregen_render_fallback_navigation(array(array(
    'url' => 'https://example.test/services/',
    'title' => 'Services & recycling',
    'children' => array(array('url' => 'https://example.test/service/', 'title' => 'E-waste', 'target' => '_blank')),
)));
$navigation = ob_get_clean();
expect(strpos($navigation, 'Services &amp; recycling') !== false, 'navigation labels are escaped');
expect(strpos($navigation, '<ul><li><a href="https://example.test/service/" target="_blank" rel="noopener noreferrer">E-waste</a></li></ul>') !== false, 'nested service links are crawlable');

$header_items = array(
    array('url' => '/contact-us/', 'title' => 'Contact'),
    array('url' => '/request-a-pickup/', 'title' => 'Pickup'),
    array('url' => '/about-us/', 'title' => 'About', 'children' => array(
        array('url' => '/contact/', 'title' => 'Contact'),
        array('url' => 'https://other.test/contact/', 'title' => 'External'),
    )),
);
$filtered_header = vanregen_header_navigation($header_items, array('contact' => home_url('/contact/'), 'contact-quote' => home_url('/request-a-pickup/')));
expect(count($filtered_header) === 2 && count($filtered_header[0]['children']) === 1 && $filtered_header[0]['children'][0]['title'] === 'External', 'fallback header removes legacy contact and pickup routes without removing external links');
expect($filtered_header[1]['title'] === 'Contact' && $filtered_header[1]['url'] === home_url('/contact/'), 'fallback header adds one canonical Contact link');
expect(count(vanregen_header_navigation(array(), array('contact' => home_url('/contact/')))) === 1, 'fallback header adds Contact when managed navigation is empty');
expect(count($header_items) === 3 && count($header_items[2]['children']) === 2, 'filtering the header must not change the original navigation');

$GLOBALS['default_robots'] = 'index';
$GLOBALS['queried'] = $GLOBALS['posts'][1];
$GLOBALS['search'] = true;
$GLOBALS['meta'][1]['vanregen_seo_robots'] = 'noindex,nofollow';
$robots = vanregen_noindex_author_archives(array());
expect(!empty($robots['noindex']) && !empty($robots['nofollow']) && empty($robots['follow']), 'nofollow does not conflict with follow');
$GLOBALS['search'] = false;
$GLOBALS['meta'][1] = array(
    'vanregen_home_hero_heading' => 'A & B',
    'vanregen_home_hero_tagline' => 'A new beginning',
    'vanregen_home_hero_summary' => 'Responsible recycling.',
);
ob_start();
require dirname(__DIR__) . '/header.php';
$home = ob_get_clean();
expect(strpos($home, '<h1>A &amp; B A new beginning</h1>') !== false, 'homepage fallback uses the actual hero heading');
expect(strpos($home, '<p>Responsible recycling.</p>') !== false, 'homepage fallback includes the hero summary');
expect(strpos($home, 'https://example.test/services/e-waste-recycling/') !== false, 'homepage fallback links to published services');

$GLOBALS['seo_settings'] = array('site_name' => 'VAN REGEN', 'organization_name' => 'VAN REGEN');
$GLOBALS['meta'][1]['vanregen_seo_title'] = 'Van Regen | Resource Recovery';
$GLOBALS['meta'][1]['vanregen_seo_description'] = 'Responsible resource recovery.';
ob_start();
vanregen_render_seo_metadata();
$metadata = ob_get_clean();
expect((bool) preg_match('/<script type="application\/ld\+json">(.*?)<\/script>/s', $metadata, $matches), 'structured data is rendered');
$graph = json_decode($matches[1], true)['@graph'];
$websites = array_values(array_filter($graph, static function ($item) { return $item['@type'] === 'WebSite'; }));
$organizations = array_values(array_filter($graph, static function ($item) { return $item['@type'] === 'Organization'; }));
expect(count($websites) === 1 && $websites[0]['name'] === 'VAN REGEN' && $websites[0]['alternateName'] === 'Vanregen', 'website structured data includes the brand spelling');
expect(count($organizations) === 1 && $organizations[0]['alternateName'] === 'Vanregen', 'organization structured data includes the brand spelling');

$GLOBALS['seo_settings'] = array('site_name' => 'Different Brand', 'organization_name' => 'Different Organization');
ob_start();
vanregen_render_seo_metadata();
$metadata = ob_get_clean();
preg_match('/<script type="application\/ld\+json">(.*?)<\/script>/s', $metadata, $matches);
$graph = json_decode($matches[1], true)['@graph'];
expect(!isset($graph[0]['alternateName']) && !isset($graph[1]['alternateName']), 'custom names do not receive the Vanregen alternate');

$GLOBALS['queried'] = $GLOBALS['posts'][9];
ob_start();
require dirname(__DIR__) . '/header.php';
$projects = ob_get_clean();
expect(strpos($projects, 'https://example.test/projects/case-study/') !== false, 'projects fallback links to published projects');

echo "SEO tests passed.\n";
