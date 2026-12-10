<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__, 4) . '/wp-load.php';

function expect_content($condition, $message) {
    if (!$condition) {
        throw new RuntimeException($message);
    }
}
function content_request($params = array()) {
    $request = new WP_REST_Request('GET', '/vanregen/v1/site-content');
    $request->set_query_params($params);
    return rest_do_request($request);
}

$original_user = get_current_user_id();
$admins = get_users(array('role' => 'administrator', 'number' => 1, 'fields' => 'ID'));
expect_content(!empty($admins), 'A local WordPress administrator is required for editor tests.');
wp_set_current_user($admins[0]);
$id = wp_insert_post(array(
    'post_type' => 'page',
    'post_status' => 'draft',
    'post_name' => 'request-a-pickup',
    'post_title' => 'Van Regen backend regression ' . wp_generate_uuid4(),
    'post_content' => '<p>Test content only.</p>',
), true);
expect_content(!is_wp_error($id) && $id, 'Could not create the temporary editor test page.');
$original_post = $_POST;
$seo_override = function () {
    return array('default_robots' => 'noindex');
};
$home_override = function () use ($id) {
    return $id;
};
try {
    update_post_meta($id, 'vanregen_global_brand_name', 'Parity test brand');
    update_post_meta($id, 'vanregen_global_topline_cta', 'Retired header link');
    update_post_meta($id, 'vanregen_global_footer_credit', '');
    update_post_meta($id, 'vanregen_home_cta_button', 'Owner pickup label');
    add_filter('pre_option_page_on_front', $home_override);
    $copy = vanregen_get_frontend_copy();
    expect_content($copy['brandName'] === 'Parity test brand' && $copy['footerCtaButton'] === 'Owner pickup label', 'Frontend configuration ignores owner-edited global fields.');
    expect_content(array_key_exists('footerCredit', $copy) && $copy['footerCredit'] === '', 'An intentionally empty field must not restore default copy.');
    expect_content(!array_key_exists('brandTagline', $copy), 'An unset field must remain distinguishable from an explicitly empty field.');
    expect_content(!array_key_exists('toplineCta', $copy) && !array_key_exists('vanregen_global_topline_cta', vanregen_page_copy_fields('home')), 'Saved copy for the removed header link must not remain in the frontend contract or editor.');
    $shared = content_request(array('per_page' => 1))->get_data();
    expect_content($shared['site']['copy'] === $copy, 'Public API and initial theme configuration must use the same copy helper.');
    foreach ($shared['site']['legal_navigation'] as $link) {
        expect_content(get_post_status($link['id']) === 'publish', 'Draft legal pages must not appear in public navigation.');
    }
    $contact = get_page_by_path('contact', OBJECT, 'page');
    foreach (array('emails' => 'vanregen_contact_emails', 'phones' => 'vanregen_contact_phones') as $key => $meta_key) {
        $entries = $contact ? preg_split('/\r\n|\r|\n/', trim((string) get_post_meta($contact->ID, $meta_key, true))) : array();
        foreach (array_filter(array_map('trim', $entries)) as $entry) {
            expect_content(in_array($entry, $shared['site']['contact'][$key], true), 'Shared contact data dropped an administrator-configured entry.');
        }
    }
    remove_filter('pre_option_page_on_front', $home_override);
    $fields = vanregen_page_copy_fields('request-a-pickup');
    expect_content(isset($fields['vanregen_contact_heading'], $fields['vanregen_contact_emails'], $fields['vanregen_contact_privacy_note']), 'Pickup editor is missing its form settings.');
    $_POST = array(
        'vanregen_page_copy_nonce' => wp_create_nonce('vanregen_save_page_copy'),
        'vanregen_page_copy' => array('vanregen_contact_heading' => 'Owner-edited pickup heading'),
    );
    expect_content(get_post_field('post_name', $id) === 'request-a-pickup', 'The temporary draft must use the pickup slug.');
    vanregen_save_page_copy_meta($id);
    expect_content(get_post_meta($id, 'vanregen_contact_heading', true) === 'Owner-edited pickup heading', 'Pickup form editor did not save its mapped fields.');

    $request = new WP_REST_Request('POST', '/wp/v2/pages/' . $id);
    $request->set_body_params(array('meta' => array('vanregen_seo_sitemap_exclude' => true)));
    $response = rest_do_request($request);
    expect_content($response->get_status() === 200 && $response->get_data()['meta']['vanregen_seo_sitemap_exclude'] === true, 'Sitemap checkbox must accept and return a REST boolean.');

    update_post_meta($id, 'vanregen_project_gallery', array('https://example.test/one.jpg', 'https://example.test/two.jpg'));
    update_post_meta($id, 'vanregen_projects_gallery', array('https://example.test/one.jpg'));
    update_post_meta($id, 'vanregen_hero_gallery', array(array('type' => 'video', 'url' => 'https://example.test/three.mp4', 'alt' => '')));
    add_filter('pre_option_vanregen_seo_settings', $seo_override);
    $serialized = vanregen_rest_serialize_post(get_post($id));
    expect_content($serialized['gallery'] === array('https://example.test/one.jpg', 'https://example.test/two.jpg', 'https://example.test/three.mp4'), 'API galleries must be a flat, ordered, deduplicated media list.');
    expect_content($serialized['seo']['robots_index'] === false, 'Content API must inherit site-wide noindex.');
    update_post_meta($id, 'vanregen_seo_robots', 'index,follow');
    expect_content(vanregen_rest_serialize_post(get_post($id))['seo']['robots_index'] === true, 'Explicit indexing must override the site default.');
    remove_filter('pre_option_vanregen_seo_settings', $seo_override);
    update_post_meta($id, 'vanregen_seo_title', 'Test SEO title');
    update_post_meta($id, 'vanregen_seo_description', 'Test SEO description.');
    $report = vanregen_rest_missing_content()->get_data();
    $draft = array_values(array_filter($report['items'], function ($item) use ($id) {
        return $item['id'] === $id;
    }));
    expect_content(count($draft) === 1 && in_array('draft', $draft[0]['issues'], true), 'Unpublished content must remain visible in the admin report even when its text and SEO are complete.');

    $first = content_request(array('per_page' => 2));
    expect_content($first->get_status() === 200, 'Content API request failed.');
    $data = $first->get_data();
    $total = $data['pagination']['total'];
    expect_content(count($data['pages']) === min(2, $total), 'API did not respect the requested page size.');
    expect_content((int) $first->get_headers()['X-WP-Total'] === $total, 'API total header is missing or incorrect.');
    $ids = array();
    for ($page = 1; $page <= $data['pagination']['total_pages']; $page++) {
        $response = content_request(array('per_page' => 2, 'page' => $page));
        expect_content($response->get_status() === 200, 'A declared content page could not be fetched.');
        foreach ($response->get_data()['pages'] as $item) {
            $ids[] = $item['id'];
        }
    }
    expect_content(count($ids) === $total && count(array_unique($ids)) === $total, 'Pagination dropped or duplicated content records.');
    expect_content(content_request(array('page' => 0))->get_status() === 400, 'Invalid page numbers must return an explicit error.');
    expect_content(content_request(array('per_page' => 201))->get_status() === 400, 'Oversized page requests must return an explicit error.');
    expect_content(content_request(array('per_page' => 2, 'page' => $data['pagination']['total_pages'] + 1))->get_status() === 400, 'Out-of-range pages must return an explicit error.');
    foreach ($data['navigation'] as $item) {
        expect_content(strpos($item['label'], '&#038;') === false, 'Navigation labels contain HTML-encoded ampersands.');
    }
} finally {
    $_POST = $original_post;
    remove_filter('pre_option_page_on_front', $home_override);
    remove_filter('pre_option_vanregen_seo_settings', $seo_override);
    if (!wp_delete_post($id, true)) {
        throw new RuntimeException('Could not clean up the temporary editor test page.');
    }
    wp_set_current_user($original_user);
}

echo "Content API pagination, media, SEO and pickup editor tests passed.\n";
