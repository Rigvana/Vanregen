<?php
/** Theme setup and frontend asset loading. */

function vanregen_theme_setup() {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('custom-logo', array(
        'height' => 512,
        'width' => 512,
        'flex-height' => true,
        'flex-width' => true,
    ));
    register_nav_menus(array('primary' => __('Primary Navigation', 'vanregen')));
    add_theme_support('html5', array('search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script'));
}
add_action('after_setup_theme', 'vanregen_theme_setup');
remove_action('wp_head', 'rel_canonical');

function vanregen_brand_logo() {
    $custom_logo_id = get_theme_mod('custom_logo');
    if ($custom_logo_id) {
        $custom_logo = wp_get_attachment_image_src($custom_logo_id, 'full');
        if ($custom_logo) {
            return array(
                'url' => $custom_logo[0],
                'width' => (int) $custom_logo[1],
                'height' => (int) $custom_logo[2],
            );
        }
    }

    return array(
        'url' => get_template_directory_uri() . '/assets/images/van-regen-logo.webp',
        'width' => 768,
        'height' => 768,
    );
}

function vanregen_guideline_page_urls() {
    return array(
        'home' => home_url('/'),
        'services' => home_url('/services/'),
        'itad-and-asset-buyback' => home_url('/services/itad-and-asset-buyback/'),
        'secure-data-destruction' => home_url('/services/secure-data-destruction/'),
        'e-waste-recycling' => home_url('/services/e-waste-recycling/'),
        'epr-documentation' => home_url('/services/epr-documentation/'),
        'rare-earth-minerals' => home_url('/services/rare-earth-minerals/'),
        'industries' => home_url('/industries/'),
        'it-ites' => home_url('/industries/it-ites/'),
        'banking-financial-services' => home_url('/industries/banking-financial-services/'),
        'manufacturing' => home_url('/industries/manufacturing/'),
        'telecom-data-centers' => home_url('/industries/telecom-data-centers/'),
        'healthcare-pharmaceuticals' => home_url('/industries/healthcare-pharmaceuticals/'),
        'education' => home_url('/industries/education-institutions/'),
        'about-us' => home_url('/about-us/'),
        'leadership' => home_url('/about-us/leadership/'),
        'our-story' => home_url('/about-us/our-story/'),
        'compliance-and-authorizations' => home_url('/about-us/compliance-and-authorizations/'),
        'our-process' => home_url('/about-us/our-process/'),
        'careers' => home_url('/about-us/careers/'),
        'sustainability' => home_url('/sustainability/'),
        'circular-economy' => home_url('/sustainability/circular-economy/'),
        'environmental-impact' => home_url('/sustainability/environmental-impact/'),
        'technology-inclusion' => home_url('/sustainability/technology-inclusion/'),
        'resources' => home_url('/resources/'),
        'blog' => home_url('/resources/blog/'),
        'guides' => home_url('/resources/guides/'),
        'faqs' => home_url('/resources/faqs/'),
        'contact' => home_url('/contact/'),
        'contact-quote' => home_url('/request-a-pickup/'),
        'privacy-policy' => home_url('/privacy-policy/'),
        'terms-of-use' => home_url('/terms-of-use/'),
        'disclaimer' => home_url('/disclaimer/'),
        'sitemap' => home_url('/sitemap/'),
    );
}

function vanregen_seo_current_post() {
    $post = get_queried_object();
    return $post instanceof WP_Post ? $post : null;
}

function vanregen_seo_alternate_brand_name($name) {
    return strcasecmp(trim(preg_replace('/\s+/', ' ', $name)), 'Van Regen') === 0 ? 'Vanregen' : '';
}

function vanregen_seo_page_title($post) {
    $settings = function_exists('vanregen_get_site_seo_settings') ? vanregen_get_site_seo_settings() : array();
    $site_name = trim((string) ($settings['site_name'] ?? get_bloginfo('name')));
    if (!$post) {
        if (is_404()) {
            return __('Page not found', 'vanregen') . ' | ' . $site_name;
        }
        if (is_search()) {
            return sprintf(__('Search results for %s', 'vanregen'), get_search_query()) . ' | ' . $site_name;
        }
        return wp_get_document_title();
    }

    $seo_title = trim((string) get_post_meta($post->ID, 'vanregen_seo_title', true));
    if ($seo_title !== '') {
        return $seo_title;
    }
    $service_titles = array(
        'e-waste-recycling' => 'E-Waste Recycling Company in India | Van Regen',
        'secure-data-destruction' => 'Secure Data Destruction | Van Regen',
        'it-asset-disposition' => 'IT Asset Disposition (ITAD) | Van Regen',
        'it-asset-buyback' => 'Corporate IT Asset Buyback | Van Regen',
        'industrial-scrap-recycling' => 'Industrial Waste & Scrap Recycling | Van Regen',
        'epr-compliance' => 'EPR Documentation & Compliance Support | Van Regen',
        'rare-earth-recovery' => 'Rare Earth Material Recovery | Van Regen',
    );
    if ($post->post_type === 'services' && isset($service_titles[$post->post_name])) {
        return $service_titles[$post->post_name];
    }
    $title = get_the_title($post);
    $suffix = trim((string) ($settings['title_suffix'] ?? $site_name));
    if ($suffix === '' || strcasecmp($title, $suffix) === 0 || preg_match('/(?:\||-|\s)' . preg_quote($suffix, '/') . '$/i', $title)) {
        return $title;
    }
    return $title . ' | ' . $suffix;
}

function vanregen_seo_description($post) {
    $settings = function_exists('vanregen_get_site_seo_settings') ? vanregen_get_site_seo_settings() : array();
    if (!$post) {
        $description = $settings['default_description'] ?? '';
    } else {
        $description = trim((string) get_post_meta($post->ID, 'vanregen_seo_description', true));
    }

    if ($post && $description === '') {
        $service_descriptions = array(
            'e-waste-recycling' => 'Responsible electronic waste recycling in India for corporate computers, laptops, servers and IT equipment through secure collection and material recovery.',
            'secure-data-destruction' => 'Secure data destruction and IT asset sanitisation for HDDs, SSDs, servers and storage media, with controlled handling and documentation.',
            'it-asset-disposition' => 'Secure IT asset disposition with assessment, collection, data sanitisation, responsible recycling and documented closure.',
            'it-asset-buyback' => 'Corporate IT asset valuation and buyback for eligible equipment, with secure handling, refurbishment and responsible downstream processing.',
            'industrial-scrap-recycling' => 'Project-led industrial waste and scrap recycling with assessment, segregation, recovery and authorised channelisation.',
            'epr-compliance' => 'EPR documentation services for e-waste compliance, registration, recycling certificates, reporting records and audit preparation in India.',
            'rare-earth-recovery' => 'Responsible identification and channelisation of rare-earth-bearing electronic components for specialist recovery and circular manufacturing.',
        );
        if ($post->post_type === 'services' && isset($service_descriptions[$post->post_name])) {
            $description = $service_descriptions[$post->post_name];
        }
    }

    if ($post && $description === '') {
        if ($post->post_type === 'services') {
            $description = $post->post_excerpt;
        } else {
            $description = get_post_meta($post->ID, 'vanregen_page_summary', true);
            if (!$description) {
                $description = $post->post_excerpt;
            }
        }
    }

    if ($post && !$description) {
        $description = $post->post_content;
    }
    if (!$description) {
        $description = $settings['default_description'] ?? '';
    }

    $description = trim(preg_replace('/\s+/', ' ', wp_strip_all_tags(strip_shortcodes($description))));
    if (function_exists('mb_strlen') && mb_strlen($description) > 160) {
        $description = rtrim(wp_html_excerpt($description, 157, ''), " \t\n\r\0\x0B.,;:-") . '...';
    } elseif (strlen($description) > 160) {
        $description = rtrim(wp_html_excerpt($description, 157, ''), " \t\n\r\0\x0B.,;:-") . '...';
    }

    return $description;
}

function vanregen_filter_document_title_parts($parts) {
    $post = vanregen_seo_current_post();
    if (!$post) {
        return $parts;
    }

    $parts['title'] = vanregen_seo_page_title($post);
    $parts['site'] = '';
    return $parts;
}
add_filter('document_title_parts', 'vanregen_filter_document_title_parts');
add_filter('document_title_separator', static function () {
    return '|';
});

function vanregen_exclude_user_sitemap($provider, $name) {
    return $name === 'users' ? false : $provider;
}
add_filter('wp_sitemaps_add_provider', 'vanregen_exclude_user_sitemap', 10, 2);

function vanregen_noindex_author_archives($robots) {
    if (is_author() || is_search() || is_404() || is_date() || (is_archive() && !is_post_type_archive())) {
        $robots['noindex'] = true;
        if (get_option('blog_public')) {
            $robots['follow'] = true;
        }
    }

    $post = vanregen_seo_current_post();
    $directive = $post ? get_post_meta($post->ID, 'vanregen_seo_robots', true) : '';
    if ($directive === '') {
        $settings = function_exists('vanregen_get_site_seo_settings') ? vanregen_get_site_seo_settings() : array();
        $directive = $settings['default_robots'] ?? 'index';
    }
    if (strpos($directive, 'noindex') !== false) {
        $robots['noindex'] = true;
    }
    if (strpos($directive, 'nofollow') !== false) {
        $robots['nofollow'] = true;
        unset($robots['follow']);
    }
    return $robots;
}
add_filter('wp_robots', 'vanregen_noindex_author_archives');

function vanregen_register_robots_rewrite() {
    add_rewrite_rule('^robots\.txt$', 'index.php?vanregen_robots=1', 'top');

    if (get_option('vanregen_robots_rewrite_version') !== '1') {
        flush_rewrite_rules(false);
        update_option('vanregen_robots_rewrite_version', '1', false);
    }
}
add_action('init', 'vanregen_register_robots_rewrite', 99);

function vanregen_add_robots_query_var($vars) {
    $vars[] = 'vanregen_robots';
    return $vars;
}
add_filter('query_vars', 'vanregen_add_robots_query_var');

function vanregen_render_robots_file() {
    if (!get_query_var('vanregen_robots')) {
        return;
    }

    status_header(200);
    header('Content-Type: text/plain; charset=utf-8');
    $admin_path = wp_parse_url(admin_url(), PHP_URL_PATH);
    $ajax_path = wp_parse_url(admin_url('admin-ajax.php'), PHP_URL_PATH);
    $admin_path = rtrim($admin_path ?: '/wp-admin/', '/') . '/';
    echo "User-agent: *\n";
    echo 'Disallow: ' . $admin_path . "\n";
    echo 'Allow: ' . ($ajax_path ?: $admin_path . 'admin-ajax.php') . "\n";
    if (get_option('blog_public')) {
        echo 'Sitemap: ' . esc_url(home_url('/wp-sitemap.xml')) . "\n";
    }
    exit;
}
add_action('template_redirect', 'vanregen_render_robots_file', 0);

function vanregen_service_detail_slugs() {
    // Keep in sync with servicePageSlugs in src/App.tsx.
    return array(
        'itad-and-asset-buyback',
        'secure-data-destruction',
        'e-waste-recycling',
        'epr-documentation',
        'rare-earth-minerals',
    );
}

function vanregen_blog_post_permalink($url, $post, $leavename = false) {
    if ($post->post_type !== 'post' || wp_force_plain_post_permalink($post)) {
        return $url;
    }
    return home_url('/resources/blog/' . ($leavename ? '%postname%' : $post->post_name) . '/');
}
add_filter('post_link', 'vanregen_blog_post_permalink', 10, 3);

function vanregen_register_blog_rewrites() {
    add_rewrite_rule('^resources/blog/([^/]+)/?$', 'index.php?name=$matches[1]', 'top');
    add_rewrite_rule('^blog/([^/]+)/?$', 'index.php?name=$matches[1]', 'top');
    add_rewrite_rule('^case-studies/([^/]+)/?$', 'index.php?post_type=projects&name=$matches[1]', 'top');
}
add_action('init', 'vanregen_register_blog_rewrites', 5);

function vanregen_seo_post_is_indexable($post) {
    $directive = (string) get_post_meta($post->ID, 'vanregen_seo_robots', true);
    if ($directive === '') {
        $settings = function_exists('vanregen_get_site_seo_settings') ? vanregen_get_site_seo_settings() : array();
        $directive = $settings['default_robots'] ?? 'index';
    }
    return strpos($directive, 'noindex') === false;
}

function vanregen_seo_service_for_page($post) {
    if ($post->post_type !== 'page' || (int) $post->ID === (int) get_option('page_on_front')
        || !in_array($post->post_name, vanregen_service_detail_slugs(), true)) {
        return null;
    }
    $service = get_page_by_path($post->post_name, OBJECT, 'services');
    return $service && $service->post_status === 'publish' && vanregen_seo_post_is_indexable($service) ? $service : null;
}

function vanregen_seo_canonical_url($post) {
    if ($post) {
        $override = trim((string) get_post_meta($post->ID, 'vanregen_seo_canonical_url', true));
        if ($override !== '') {
            return $override;
        }
        $service = vanregen_seo_service_for_page($post);
        return $service ? vanregen_seo_canonical_url($service) : get_permalink($post);
    }
    if (is_search()) {
        return get_search_link(get_search_query());
    }
    if (is_post_type_archive()) {
        $post_type = get_query_var('post_type');
        return get_post_type_archive_link(is_array($post_type) ? reset($post_type) : $post_type);
    }
    if (is_tax() || is_category() || is_tag() || is_author()) {
        $object = get_queried_object();
        return $object instanceof WP_Term ? get_term_link($object) : get_author_posts_url((int) get_queried_object_id());
    }
    return is_404() ? home_url(add_query_arg(array())) : home_url('/');
}

function vanregen_filter_sitemap_posts($args) {
    $settings = function_exists('vanregen_get_site_seo_settings') ? vanregen_get_site_seo_settings() : array();
    $conditions = array(
        'relation' => 'OR',
        array('key' => 'vanregen_seo_sitemap_exclude', 'value' => '1'),
        array('key' => 'vanregen_seo_robots', 'value' => 'noindex', 'compare' => 'LIKE'),
        array('key' => 'vanregen_seo_canonical_url', 'value' => '', 'compare' => '!='),
    );
    if (($settings['default_robots'] ?? 'index') === 'noindex') {
        $conditions[] = array('key' => 'vanregen_seo_robots', 'compare' => 'NOT EXISTS');
        $conditions[] = array('key' => 'vanregen_seo_robots', 'value' => '');
    }
    $candidates = get_posts(array(
        'post_type' => $args['post_type'],
        'post_status' => 'publish',
        'numberposts' => -1,
        'fields' => 'ids',
        'meta_query' => $conditions,
    ));
    if ($args['post_type'] === 'page') {
        $candidates = array_merge($candidates, get_posts(array(
            'post_type' => 'page',
            'post_status' => 'publish',
            'numberposts' => -1,
            'fields' => 'ids',
            'post_name__in' => vanregen_service_detail_slugs(),
        )));
    }
    $excluded = array();
    foreach (array_unique($candidates) as $post_id) {
        $post = get_post($post_id);
        if ($post && (get_post_meta($post_id, 'vanregen_seo_sitemap_exclude', true) === '1'
            || !vanregen_seo_post_is_indexable($post)
            || vanregen_seo_canonical_url($post) !== get_permalink($post))) {
            $excluded[] = $post_id;
        }
    }
    if ($excluded) {
        $args['post__not_in'] = array_values(array_unique(array_merge($args['post__not_in'] ?? array(), array_map('absint', $excluded))));
    }
    return $args;
}
add_filter('wp_sitemaps_posts_query_args', 'vanregen_filter_sitemap_posts');

function vanregen_render_seo_metadata() {
    if (is_admin() || is_feed() || is_robots()) {
        return;
    }

    $post = vanregen_seo_current_post();
    $settings = function_exists('vanregen_get_site_seo_settings') ? vanregen_get_site_seo_settings() : array();
    $title = vanregen_seo_page_title($post);
    $description = vanregen_seo_description($post);
    $url = vanregen_seo_canonical_url($post);
    $social_title = $post ? trim((string) get_post_meta($post->ID, 'vanregen_seo_social_title', true)) : '';
    $social_description = $post ? trim((string) get_post_meta($post->ID, 'vanregen_seo_social_description', true)) : '';
    $social_image = $post ? trim((string) get_post_meta($post->ID, 'vanregen_seo_social_image_url', true)) : '';
    $social_image_alt = $post ? trim((string) get_post_meta($post->ID, 'vanregen_seo_social_image_alt', true)) : '';
    if ($social_title === '') {
        $social_title = $title;
    }
    if ($social_description === '') {
        $social_description = $description;
    }
    if ($social_image === '' && $post && has_post_thumbnail($post->ID)) {
        $social_image = get_the_post_thumbnail_url($post, 'full');
        $social_image_alt = get_post_meta(get_post_thumbnail_id($post), '_wp_attachment_image_alt', true);
    }
    if ($social_image === '') {
        $social_image = trim((string) ($settings['default_social_image_url'] ?? ''));
    }
    if ($social_image === '') {
        $brand_logo = vanregen_brand_logo();
        $social_image = $brand_logo['url'];
    }
    if ($social_image_alt === '') {
        $social_image_alt = trim((string) ($settings['default_social_image_alt'] ?? ''));
    }

    if ($description !== '') {
        echo '<meta name="description" content="' . esc_attr($description) . '">' . "\n";
    }
    echo '<link rel="canonical" href="' . esc_url($url) . '">' . "\n";
    $og_type = $post && in_array($post->post_type, array('post', 'projects'), true) ? 'article' : 'website';
    echo '<meta property="og:type" content="' . esc_attr($og_type) . '">' . "\n";
    echo '<meta property="og:locale" content="' . esc_attr($settings['locale'] ?? get_locale()) . '">' . "\n";
    echo '<meta property="og:site_name" content="' . esc_attr($settings['site_name'] ?? get_bloginfo('name')) . '">' . "\n";
    echo '<meta property="og:title" content="' . esc_attr($social_title) . '">' . "\n";
    if ($social_description !== '') {
        echo '<meta property="og:description" content="' . esc_attr($social_description) . '">' . "\n";
    }
    echo '<meta property="og:url" content="' . esc_url($url) . '">' . "\n";
    if ($social_image !== '') {
        echo '<meta property="og:image" content="' . esc_url($social_image) . '">' . "\n";
        echo '<meta property="og:image:secure_url" content="' . esc_url($social_image) . '">' . "\n";
        $image_id = attachment_url_to_postid($social_image);
        if ($image_id) {
            $image_meta = wp_get_attachment_metadata($image_id);
            if (!empty($image_meta['width']) && !empty($image_meta['height'])) {
                echo '<meta property="og:image:width" content="' . absint($image_meta['width']) . '">' . "\n";
                echo '<meta property="og:image:height" content="' . absint($image_meta['height']) . '">' . "\n";
                echo '<meta property="og:image:type" content="' . esc_attr(get_post_mime_type($image_id)) . '">' . "\n";
            }
        }
        if ($social_image_alt !== '') {
            echo '<meta property="og:image:alt" content="' . esc_attr($social_image_alt) . '">' . "\n";
        }
    }
    if ($og_type === 'article') {
        echo '<meta property="article:published_time" content="' . esc_attr(get_post_time(DATE_ATOM, true, $post)) . '">' . "\n";
        echo '<meta property="article:modified_time" content="' . esc_attr(get_post_modified_time(DATE_ATOM, true, $post)) . '">' . "\n";
    }
    echo '<meta name="twitter:card" content="' . esc_attr($settings['twitter_card'] ?? 'summary_large_image') . '">' . "\n";
    if (!empty($settings['twitter_site'])) {
        echo '<meta name="twitter:site" content="' . esc_attr($settings['twitter_site']) . '">' . "\n";
    }
    echo '<meta name="twitter:title" content="' . esc_attr($social_title) . '">' . "\n";
    echo '<meta name="twitter:url" content="' . esc_url($url) . '">' . "\n";
    if ($social_description !== '') {
        echo '<meta name="twitter:description" content="' . esc_attr($social_description) . '">' . "\n";
    }
    if ($social_image !== '') {
        echo '<meta name="twitter:image" content="' . esc_url($social_image) . '">' . "\n";
        if ($social_image_alt !== '') {
            echo '<meta name="twitter:image:alt" content="' . esc_attr($social_image_alt) . '">' . "\n";
        }
    }

    $organization_name = trim((string) ($settings['organization_name'] ?? ''));
    $organization_legal_name = trim((string) ($settings['organization_legal_name'] ?? ''));
    $brand_logo = vanregen_brand_logo();
    $organization = array(
        '@type' => 'Organization',
        '@id' => home_url('/#organization'),
        'name' => $organization_name !== '' ? $organization_name : get_bloginfo('name'),
        'url' => home_url('/'),
        'logo' => array(
            '@type' => 'ImageObject',
            'url' => $brand_logo['url'],
            'width' => $brand_logo['width'],
            'height' => $brand_logo['height'],
        ),
    );
    $organization_alternate_name = vanregen_seo_alternate_brand_name($organization['name']);
    if ($organization_alternate_name !== '') {
        $organization['alternateName'] = $organization_alternate_name;
    }
    if ($organization_legal_name !== '') {
        $organization['legalName'] = $organization_legal_name;
    }
    foreach (array('email' => 'organization_email', 'telephone' => 'organization_phone') as $schema_key => $setting_key) {
        if (!empty($settings[$setting_key])) {
            $organization[$schema_key] = $settings[$setting_key];
        }
    }
    $address = array('@type' => 'PostalAddress');
    foreach (array(
        'streetAddress' => 'organization_address',
        'addressLocality' => 'organization_locality',
        'addressRegion' => 'organization_region',
        'postalCode' => 'organization_postal_code',
        'addressCountry' => 'organization_country',
    ) as $schema_key => $setting_key) {
        if (!empty($settings[$setting_key])) {
            $address[$schema_key] = $settings[$setting_key];
        }
    }
    if (count($address) > 1) {
        $organization['address'] = $address;
    }
    $social_profiles = preg_split('/\r\n|\r|\n/', (string) ($settings['social_profile_urls'] ?? ''));
    $social_profiles = array_values(array_filter(array_map('esc_url_raw', $social_profiles)));
    if ($social_profiles) {
        $organization['sameAs'] = $social_profiles;
    }
    $website = array(
        '@type' => 'WebSite',
        '@id' => home_url('/#website'),
        'url' => home_url('/'),
        'name' => $settings['site_name'] ?? get_bloginfo('name'),
        'publisher' => array('@id' => home_url('/#organization')),
        'inLanguage' => str_replace('_', '-', $settings['locale'] ?? get_locale()),
    );
    $site_alternate_name = vanregen_seo_alternate_brand_name($website['name']);
    if ($site_alternate_name !== '') {
        $website['alternateName'] = $site_alternate_name;
    }
    $graph = array($organization, $website);

    if ($post) {
        $webpage_type = is_singular(array('projects', 'post')) ? 'Article' : (is_page('contact-quote') || is_page('contact') ? 'ContactPage' : 'WebPage');
        $webpage = array(
            '@type' => $webpage_type,
            '@id' => $url . '#webpage',
            'url' => $url,
            'name' => $title,
            'description' => $description,
            'isPartOf' => array('@id' => home_url('/#website')),
            'about' => array('@id' => home_url('/#organization')),
            'inLanguage' => str_replace('_', '-', $settings['locale'] ?? get_locale()),
        );
        if ($webpage_type === 'Article') {
            $webpage['headline'] = get_the_title($post);
            $webpage['datePublished'] = get_post_time(DATE_ATOM, true, $post);
            $webpage['dateModified'] = get_post_modified_time(DATE_ATOM, true, $post);
            $webpage['author'] = array('@type' => 'Organization', '@id' => home_url('/#organization'));
            $webpage['publisher'] = array('@id' => home_url('/#organization'));
        }
        if ($post->post_type === 'projects' && $social_image !== '') {
            $webpage['image'] = $social_image;
        }
        $graph[] = $webpage;

        if ($post->post_type === 'services') {
            $area_served = array(
                array('@type' => 'Country', 'name' => 'India'),
            );
            if (!empty($settings['organization_region']) || !empty($settings['organization_locality'])) {
                $area_served[] = array(
                    '@type' => 'AdministrativeArea',
                    'name' => trim(
                        implode(', ', array_filter(array(
                            (string) ($settings['organization_locality'] ?? ''),
                            (string) ($settings['organization_region'] ?? ''),
                        )))
                    ),
                );
            }
            $graph[] = array(
                '@type' => 'Service',
                '@id' => $url . '#service',
                'name' => get_the_title($post),
                'description' => $description,
                'url' => $url,
                'serviceType' => get_the_title($post),
                'provider' => array('@id' => home_url('/#organization')),
                'areaServed' => $area_served,
            );
        }

        if (!is_front_page()) {
            $ancestors = $post->post_type === 'page' ? array_reverse(get_post_ancestors($post)) : array();
            $crumbs = array(array('@type' => 'ListItem', 'position' => 1, 'name' => __('Home', 'vanregen'), 'item' => home_url('/')));
            foreach ($ancestors as $ancestor_id) {
                $crumbs[] = array('@type' => 'ListItem', 'position' => count($crumbs) + 1, 'name' => get_the_title($ancestor_id), 'item' => get_permalink($ancestor_id));
            }
            $crumbs[] = array('@type' => 'ListItem', 'position' => count($crumbs) + 1, 'name' => get_the_title($post), 'item' => $url);
            $graph[] = array('@type' => 'BreadcrumbList', '@id' => $url . '#breadcrumb', 'itemListElement' => $crumbs);
        }
    }

    echo '<script type="application/ld+json">' . wp_json_encode(
        array('@context' => 'https://schema.org', '@graph' => $graph),
        JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    ) . '</script>' . "\n";
}
add_action('wp_head', 'vanregen_render_seo_metadata', 1);

function vanregen_page_url($path) {
    $core_pages = function_exists('vanregen_core_page_ids') ? vanregen_core_page_ids() : array();
    $page = !empty($core_pages[$path]) ? get_post($core_pages[$path]) : get_page_by_path($path, OBJECT, 'page');
    return $page ? get_permalink($page) : home_url('/' . trim($path, '/') . '/');
}

function vanregen_service_url($slug) {
    $service = get_page_by_path($slug, OBJECT, 'services');
    return $service ? get_permalink($service) : vanregen_page_url('services/' . $slug);
}

function vanregen_frontend_page_urls() {
    return vanregen_guideline_page_urls();
}

function vanregen_current_frontend_slug() {
    if (is_front_page()) {
        return 'home';
    }
    $post = get_post(get_queried_object_id());
    if ($post && $post->post_type === 'page' && function_exists('vanregen_page_key')) {
        return vanregen_page_key($post);
    }
    $slug = $post ? $post->post_name : 'home';
    return array(
        'contact-us' => 'contact',
        'request-a-quote' => 'contact-quote',
        'request-a-pickup' => 'contact-quote',
    )[$slug] ?? $slug;
}

function vanregen_guideline_redirects() {
    $request_path = trim(wp_parse_url(add_query_arg(array()), PHP_URL_PATH) ?: '/', '/');
    $home_path = trim(wp_parse_url(home_url('/'), PHP_URL_PATH) ?: '/', '/');
    $path = $home_path !== '' && ($request_path === $home_path || strpos($request_path, $home_path . '/') === 0)
        ? trim(substr($request_path, strlen($home_path)), '/')
        : $request_path;
    $redirects = array(
        'capabilities/e-waste-recycling' => '/services/e-waste-recycling/',
        'capabilities/data-destruction' => '/services/secure-data-destruction/',
        'capabilities/itad-asset-buyback' => '/services/itad-and-asset-buyback/',
        'capabilities/epr-documentation' => '/services/epr-documentation/',
        'capabilities/rare-earth-minerals' => '/services/rare-earth-minerals/',
        'services/data-destruction' => '/services/secure-data-destruction/',
        'services/itad-asset-buyback' => '/services/itad-and-asset-buyback/',
        'services/it-asset-disposition' => '/services/itad-and-asset-buyback/',
        'services/it-asset-buyback' => '/services/itad-and-asset-buyback/',
        'services/epr-compliance' => '/services/epr-documentation/',
        'services/rare-earth-recovery' => '/services/rare-earth-minerals/',
        'services/industrial-scrap-recycling' => '/services/',
        'contact-us' => '/contact/',
        'contact-quote' => '/request-a-pickup/',
        'request-a-quote' => '/request-a-pickup/',
        'projects' => '/resources/',
        'case-studies' => '/resources/',
        'blog' => '/resources/blog/',
        'faqs' => '/resources/faqs/',
        'industries/education' => '/industries/education-institutions/',
    );
    if (isset($redirects[$path])) {
        wp_safe_redirect(home_url($redirects[$path]), 301);
        exit;
    }
}
add_action('template_redirect', 'vanregen_guideline_redirects', 1);

function vanregen_guideline_service_permalink($url, $post) {
    if ($post->post_type === 'projects') {
        return home_url('/case-studies/' . $post->post_name . '/');
    }
    if ($post->post_type !== 'services') {
        return $url;
    }
    $paths = array(
        'itad-and-asset-buyback' => '/services/itad-and-asset-buyback/',
        'secure-data-destruction' => '/services/secure-data-destruction/',
        'e-waste-recycling' => '/services/e-waste-recycling/',
        'epr-documentation' => '/services/epr-documentation/',
        'itad-asset-buyback' => '/services/itad-and-asset-buyback/',
        'data-destruction' => '/services/secure-data-destruction/',
        'epr-compliance' => '/services/epr-documentation/',
        'rare-earth-minerals' => '/services/rare-earth-minerals/',
    );
    return isset($paths[$post->post_name]) ? home_url($paths[$post->post_name]) : $url;
}
add_filter('post_type_link', 'vanregen_guideline_service_permalink', 10, 2);

function vanregen_menu_tree($items, $parent = 0, $page_urls = array()) {
    $tree = array();
    foreach ($items as $item) {
        if ((int) $item->menu_item_parent !== $parent || !empty($item->_invalid)
            || ($item->type === 'post_type' && get_post_status($item->object_id) !== 'publish')) {
            continue;
        }
        $url = sanitize_title($item->title) === 'contact' && !empty($page_urls['contact'])
            ? $page_urls['contact']
            : $item->url;
        $tree[] = array(
            'id' => (int) $item->ID,
            'title' => $item->title,
            'url' => $url,
            'target' => $item->target,
            'children' => vanregen_menu_tree($items, (int) $item->ID, $page_urls),
        );
    }
    return $tree;
}

function vanregen_primary_navigation($page_urls) {
    $urls = vanregen_guideline_page_urls();
    $backend_dropdowns = array();
    $navigation_items = get_posts(array(
        'post_type' => 'vr_nav_item',
        'post_status' => 'publish',
        'numberposts' => -1,
        'orderby' => array('menu_order' => 'ASC', 'title' => 'ASC'),
    ));
    foreach ($navigation_items as $item) {
        $group = (string) get_post_meta($item->ID, 'vanregen_nav_group', true);
        $url = (string) get_post_meta($item->ID, 'vanregen_nav_url', true);
        if ($group === '' || $url === '') {
            continue;
        }
        $candidate = array(
            'id' => (int) $item->ID,
            'title' => get_the_title($item),
            'url' => esc_url_raw($url),
        );
        $normalized_url = strtolower(rtrim($candidate['url'], '/'));
        $normalized_title = strtolower(trim(wp_strip_all_tags($candidate['title'])));
        $already_added = !empty(array_filter(
            $backend_dropdowns[$group] ?? array(),
            function($existing) use ($normalized_url, $normalized_title) {
                return strtolower(rtrim($existing['url'], '/')) === $normalized_url
                    || strtolower(trim(wp_strip_all_tags($existing['title']))) === $normalized_title;
            }
        ));
        if (!$already_added) {
            $backend_dropdowns[$group][] = $candidate;
        }
    }
    $services = get_posts(array(
        'post_type' => 'services',
        'post_status' => 'publish',
        'numberposts' => -1,
        'orderby' => array('menu_order' => 'ASC', 'title' => 'ASC'),
    ));
    $service_dropdown = array();
    $service_urls = array();
    foreach ($services as $service) {
        $service_url = rtrim(get_permalink($service), '/');
        if (isset($service_urls[strtolower($service_url)])) {
            continue;
        }
        $service_urls[strtolower($service_url)] = true;
        $service_dropdown[] = array(
            'id' => (int) $service->ID,
            'title' => get_the_title($service),
            'url' => $service_url . '/',
        );
    }
    $dropdown_by_url_path = array(
        '/services/' => 'services',
        '/industries/' => 'industries',
        '/about-us/' => 'about-us',
        '/sustainability/' => 'sustainability',
        '/resources/' => 'resources',
    );
    $guideline_navigation = array();
    $site_path = rtrim((string) wp_parse_url(home_url('/'), PHP_URL_PATH), '/');
    foreach ($backend_dropdowns['primary'] ?? array() as $primary_item) {
        $path = wp_parse_url($primary_item['url'], PHP_URL_PATH);
        $path = (string) $path;
        if ($site_path !== '' && strpos($path, $site_path . '/') === 0) {
            $path = substr($path, strlen($site_path));
        }
        $path = rtrim($path, '/') . '/';
        $dropdown_key = $dropdown_by_url_path[$path] ?? '';
        $children = $dropdown_key === 'services'
            ? $service_dropdown
            : ($dropdown_key !== '' ? ($backend_dropdowns[$dropdown_key] ?? array()) : array());
        $guideline_navigation[] = $primary_item + array('children' => $children);
    }

    if (!$guideline_navigation) {
        $guideline_navigation = array(
            array('id' => 'home', 'title' => 'Home', 'url' => $urls['home'], 'children' => array()),
            array('id' => 'services', 'title' => 'Services', 'url' => $urls['services'], 'children' => $service_dropdown),
            array('id' => 'industries', 'title' => 'Industries', 'url' => $urls['industries'], 'children' => $backend_dropdowns['industries'] ?? array()),
            array('id' => 'about-us', 'title' => 'About Us', 'url' => $urls['about-us'], 'children' => $backend_dropdowns['about-us'] ?? array()),
            array('id' => 'sustainability', 'title' => 'Sustainability', 'url' => $urls['sustainability'], 'children' => $backend_dropdowns['sustainability'] ?? array()),
            array('id' => 'resources', 'title' => 'Resources', 'url' => $urls['resources'], 'children' => $backend_dropdowns['resources'] ?? array()),
        );
    }

    return $guideline_navigation;

    if (!has_nav_menu('primary')) {
        return $guideline_navigation;
    }

    if (has_nav_menu('primary')) {
        $locations = get_nav_menu_locations();
        $items = wp_get_nav_menu_items($locations['primary']);
        $tree = is_array($items) ? vanregen_menu_tree($items, 0, $page_urls) : array();

        $has_social_impact = false;
        foreach ($tree as $item) {
            if (sanitize_title($item['title']) === 'social-impact') {
                $has_social_impact = true;
                break;
            }
        }
        if (!$has_social_impact && !empty($page_urls['social-impact'])) {
            $social_page = get_page_by_path('social-impact', OBJECT, 'page');
            if ($social_page) {
                $tree[] = array(
                    'id' => (int) $social_page->ID,
                    'title' => get_the_title($social_page),
                    'url' => $page_urls['social-impact'],
                    'target' => '',
                    'children' => array(),
                );
            }
        }

        foreach ($tree as &$item) {
            if (sanitize_title($item['title']) !== 'services') {
                continue;
            }
            $has_rare_earth = false;
            foreach ($item['children'] as $child) {
                if (sanitize_title($child['title']) === 'rare-earth-minerals') {
                    $has_rare_earth = true;
                    break;
                }
            }
            if (!$has_rare_earth) {
                $rare_earth = get_page_by_path('rare-earth-minerals', OBJECT, 'services');
                if ($rare_earth) {
                    $item['children'][] = array(
                        'id' => (int) $rare_earth->ID,
                        'title' => get_the_title($rare_earth),
                        'url' => get_permalink($rare_earth),
                        'target' => '',
                        'children' => array(),
                    );
                }
            }
            break;
        }
        unset($item);
        return $tree ?: $guideline_navigation;
    }
    return $guideline_navigation;
}

function vanregen_filter_header_contact_navigation($items, $page_urls) {
    $home = home_url('/');
    $targets = array_filter(array(
        $page_urls['contact'] ?? '',
        $page_urls['contact-quote'] ?? '',
        home_url('/contact/'),
        home_url('/contact-us/'),
        home_url('/contact-quote/'),
        home_url('/request-a-quote/'),
        home_url('/request-a-pickup/'),
    ));
    $filtered = array();
    foreach ($items as $item) {
        $url = $item['url'];
        $host = wp_parse_url($url, PHP_URL_HOST);
        $path = (string) wp_parse_url($url, PHP_URL_PATH);
        if ($path === '' || $path[0] !== '/') {
            $path = rtrim((string) wp_parse_url($home, PHP_URL_PATH), '/') . '/' . $path;
        }
        $is_contact = false;
        foreach ($targets as $target) {
            if (($host === null || $host === wp_parse_url($target, PHP_URL_HOST))
                && rtrim($path, '/') === rtrim((string) wp_parse_url($target, PHP_URL_PATH), '/')
                && (wp_parse_url($target, PHP_URL_QUERY) === null || wp_parse_url($url, PHP_URL_QUERY) === wp_parse_url($target, PHP_URL_QUERY))) {
                $is_contact = true;
                break;
            }
        }
        if (!$is_contact) {
            if (!empty($item['children'])) {
                $item['children'] = vanregen_filter_header_contact_navigation($item['children'], $page_urls);
            }
            $filtered[] = $item;
        }
    }
    return $filtered;
}

function vanregen_header_navigation($items, $page_urls) {
    $items = vanregen_filter_header_contact_navigation($items, $page_urls);
    $items[] = array(
        'title' => __('Contact', 'vanregen'),
        'url' => $page_urls['contact'] ?? home_url('/contact/'),
    );
    return $items;
}

function vanregen_render_fallback_navigation($items) {
    if (!$items) {
        return;
    }
    echo '<ul>';
    foreach ($items as $item) {
        $url = esc_url($item['url']);
        if ($url === '') {
            continue;
        }
        echo '<li><a href="' . $url . '"';
        if (!empty($item['target'])) {
            echo ' target="' . esc_attr($item['target']) . '"';
            if ($item['target'] === '_blank') {
                echo ' rel="noopener noreferrer"';
            }
        }
        echo '>' . esc_html($item['title']) . '</a>';
        vanregen_render_fallback_navigation($item['children'] ?? array());
        echo '</li>';
    }
    echo '</ul>';
}

function vanregen_enqueue_assets() {
    $theme_dir = get_template_directory();
    $theme_uri = get_template_directory_uri();
    $manifest_path = $theme_dir . '/assets/dist/.vite/manifest.json';

    if (!file_exists($manifest_path)) {
        return;
    }

    $manifest = json_decode(file_get_contents($manifest_path), true);
    if (!is_array($manifest) || empty($manifest['index.html']['file'])) {
        return;
    }

    $entry = $manifest['index.html'];
    foreach (($entry['css'] ?? array()) as $index => $css_file) {
        $css_path = $theme_dir . '/assets/dist/' . $css_file;
        $css_version = file_exists($css_path) ? (string) filemtime($css_path) : null;
        wp_enqueue_style('vanregen-app-' . $index, $theme_uri . '/assets/dist/' . $css_file, array(), $css_version);
    }

    $script_path = $theme_dir . '/assets/dist/' . $entry['file'];
    $script_version = file_exists($script_path) ? (string) filemtime($script_path) : null;
    wp_enqueue_script('vanregen-app', $theme_uri . '/assets/dist/' . $entry['file'], array(), $script_version, true);
    wp_script_add_data('vanregen-app', 'type', 'module');

    $page_urls = vanregen_frontend_page_urls();
    $seo_settings = function_exists('vanregen_get_site_seo_settings') ? vanregen_get_site_seo_settings() : array();
    $social_urls = array_values(array_filter(array_map('esc_url_raw', array(
        $seo_settings['linkedin_url'] ?? '',
        $seo_settings['youtube_url'] ?? '',
        $seo_settings['instagram_url'] ?? '',
        $seo_settings['whatsapp_url'] ?? '',
    ))));

    $front_page_id = (int) get_option('page_on_front');
    $site_copy_keys = array(
        'companyName' => 'vanregen_global_company_name',
        'brandName' => 'vanregen_global_brand_name',
        'brandTagline' => 'vanregen_global_brand_tagline',
        'toplineDescriptor' => 'vanregen_global_topline_descriptor',
        'footerStatement' => 'vanregen_global_footer_statement',
        'footerCta' => 'vanregen_global_footer_cta',
        'footerCredit' => 'vanregen_global_footer_credit',
    );
    $site_copy = array();
    foreach ($site_copy_keys as $config_key => $meta_key) {
        $site_copy[$config_key] = $front_page_id ? (string) get_post_meta($front_page_id, $meta_key, true) : '';
    }
    if (function_exists('vanregen_get_frontend_copy')) {
        $site_copy = vanregen_get_frontend_copy();
    }

    $page_slug = vanregen_current_frontend_slug();
    $hero_post = is_singular() ? get_post(get_queried_object_id()) : null;
    if ($hero_post && in_array($page_slug, vanregen_service_detail_slugs(), true)) {
        $hero_post = get_page_by_path($page_slug, OBJECT, 'services');
    }
    $hero_media = array();
    if ($hero_post && in_array($hero_post->post_type, array('page', 'services', 'projects', 'post'), true)
        && $hero_post->post_status === 'publish' && $hero_post->post_name === $page_slug
        && $page_slug !== 'social-impact' && $page_slug !== 'projects') {
        foreach (array('vanregen_page_hero_image_url', 'vanregen_page_hero_video_url', 'vanregen_page_hero_video_credit') as $key) {
            $hero_media[$key] = (string) get_post_meta($hero_post->ID, $key, true);
        }
    }

    wp_localize_script('vanregen-app', 'vanRegenConfig', array(
        'restUrl' => esc_url_raw(rest_url()),
        'restNonce' => wp_create_nonce('wp_rest'),
        'pageSlug' => $page_slug,
        'isHome' => is_front_page(),
        'postId' => (int) get_queried_object_id(),
        'postType' => get_post_type(get_queried_object_id()) ?: '',
        'siteUrl' => esc_url_raw(home_url('/')),
        'logoUrl' => esc_url_raw(vanregen_brand_logo()['url']),
        'heroMedia' => $hero_media,
        'siteCopy' => $site_copy,
        'legalNavigation' => function_exists('vanregen_legal_navigation') ? vanregen_legal_navigation() : array(),
        'pageUrls' => $page_urls,
        'socialUrls' => $social_urls,
        'navigation' => vanregen_primary_navigation($page_urls),
    ));
}
add_action('wp_enqueue_scripts', 'vanregen_enqueue_assets');

function vanregen_module_script_tag($tag, $handle, $src) {
    if ($handle !== 'vanregen-app') {
        return $tag;
    }
    return '<script type="module" src="' . esc_url($src) . '" id="vanregen-app-js"></script>';
}
add_filter('script_loader_tag', 'vanregen_module_script_tag', 10, 3);
