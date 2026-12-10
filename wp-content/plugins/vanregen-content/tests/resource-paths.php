<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

define('ABSPATH', dirname(__DIR__) . DIRECTORY_SEPARATOR);
define('OBJECT', 'OBJECT');
function add_action(...$args) {}
function add_filter(...$args) {}
function register_activation_hook(...$args) {}
function wp_insert_post($data, $return_error = false) {
    if (empty($GLOBALS['allow_inserts'])) {
        return new WP_Error();
    }
    $GLOBALS['writes']++;
    $parent_path = '';
    foreach ($GLOBALS['pages'] as $path => $existing) {
        if ($existing->ID === ($data['post_parent'] ?? 0)) {
            $parent_path = $path . '/';
            break;
        }
    }
    $data['ID'] = ++$GLOBALS['next_id'];
    if ($data['post_type'] === 'vr_nav_item') {
        $GLOBALS['navigation'][$data['ID']] = (object) $data;
        return $data['ID'];
    }
    $data['post_parent'] = $data['post_parent'] ?? 0;
    $GLOBALS['pages'][$parent_path . $data['post_name']] = (object) $data;
    return $data['ID'];
}
function get_posts($args) {
    if (($args['post_type'] ?? '') === 'vr_nav_item') {
        return array_values(array_filter($GLOBALS['navigation'] ?? array(), function ($item) use ($args) {
            return in_array($item->post_status, (array) $args['post_status'], true)
                && (!isset($args['title']) || $item->post_title === $args['title']);
        }));
    }
    return array();
}
function wp_kses_post($value) {
    return $value;
}
function esc_html($value) {
    return $value;
}
function home_url($path) {
    return 'https://example.test' . $path;
}
function flush_rewrite_rules($hard = true) {}
function get_option($key) {
    return $GLOBALS['options'][$key] ?? false;
}
function update_option($key, $value, $autoload = null) {
    $GLOBALS['options'][$key] = $value;
}
function get_page_by_path($path, $output, $type) {
    return $GLOBALS['pages'][$path] ?? null;
}
function get_post_meta($id, $key, $single = false) {
    return $GLOBALS['meta'][$id][$key] ?? '';
}
function update_post_meta($id, $key, $value) {
    $GLOBALS['meta'][$id][$key] = $value;
    return true;
}
function metadata_exists($type, $id, $key) {
    return array_key_exists($key, $GLOBALS['meta'][$id] ?? array());
}
function add_post_meta($id, $key, $value, $unique = false) {
    if (($GLOBALS['fail_meta_id'] ?? null) === $id || ($unique && metadata_exists('post', $id, $key))) {
        return false;
    }
    $GLOBALS['meta'][$id][$key] = stripslashes($value);
    return true;
}
function wp_slash($value) {
    return is_array($value) ? array_map('wp_slash', $value) : addslashes($value);
}
class WP_Error {
    public function get_error_message() {
        return 'Simulated write failure.';
    }
}
function is_wp_error($value) {
    return $value instanceof WP_Error;
}
function wp_update_post($data, $return_error = false) {
    $GLOBALS['writes']++;
    if (($GLOBALS['fail_id'] ?? null) === $data['ID']) {
        return new WP_Error();
    }
    if (isset($GLOBALS['navigation'][$data['ID']])) {
        $GLOBALS['navigation'][$data['ID']]->post_status = $data['post_status'];
        return $data['ID'];
    }
    foreach ($GLOBALS['pages'] as $path => $page) {
        if ($page->ID === $data['ID']) {
            $page->post_parent = $data['post_parent'];
            $page->post_status = $data['post_status'];
            unset($GLOBALS['pages'][$path]);
            $GLOBALS['pages']['resources/' . $page->post_name] = $page;
            return $page->ID;
        }
    }
    return 0;
}
function expect($condition, $message) {
    if (!$condition) {
        fwrite(STDERR, "FAIL: $message\n");
        exit(1);
    }
}
function page($id, $slug, $status = 'draft', $content = 'Administrator content') {
    return (object) array(
        'ID' => $id,
        'post_name' => $slug,
        'post_parent' => 0,
        'post_status' => $status,
        'post_content' => $content,
    );
}

require dirname(__DIR__) . '/vanregen-content.php';

$GLOBALS['options'] = array();
$GLOBALS['pages'] = array();
$GLOBALS['writes'] = 0;
vanregen_repair_resource_page_paths();
expect(!get_option('vanregen_resource_paths_version'), 'repair waits until Resources exists');

$GLOBALS['pages'] = array(
    'resources' => page(1, 'resources', 'publish'),
    'blog' => page(2, 'blog'),
    'faqs' => page(3, 'faqs'),
);
$GLOBALS['fail_id'] = 3;
vanregen_repair_resource_page_paths();
expect(!get_option('vanregen_resource_paths_version'), 'failed writes do not mark the migration complete');
expect(isset($GLOBALS['pages']['faqs']), 'failed page remains available for retry');
expect($GLOBALS['pages']['resources/blog']->ID === 2, 'migration reuses the original page ID');
expect($GLOBALS['pages']['resources/blog']->post_content === 'Administrator content', 'migration preserves edited content');
expect($GLOBALS['pages']['resources/blog']->post_parent === 1 && $GLOBALS['pages']['resources/blog']->post_status === 'publish', 'resource page is published under Resources');

unset($GLOBALS['fail_id']);
vanregen_repair_resource_page_paths();
expect((bool) get_option('vanregen_resource_paths_version'), 'successful retry records completion');
expect(isset($GLOBALS['pages']['resources/faqs']) && !isset($GLOBALS['pages']['faqs']), 'retry moves the remaining page without duplicates');
$writes = $GLOBALS['writes'];
vanregen_repair_resource_page_paths();
expect($GLOBALS['writes'] === $writes, 'completed migration does not write again');

$GLOBALS['options'] = array();
$GLOBALS['pages']['blog'] = page(4, 'blog');
$GLOBALS['pages']['resources/blog']->post_status = 'draft';
vanregen_repair_resource_page_paths();
expect($GLOBALS['writes'] === $writes, 'existing canonical pages are not overwritten or republished');
expect($GLOBALS['pages']['resources/blog']->ID === 2, 'canonical page takes precedence over a legacy duplicate');

$GLOBALS['options'] = array();
$GLOBALS['pages'] = array();
$log = tempnam(sys_get_temp_dir(), 'vanregen-migration-');
expect($log !== false, 'migration test log can be created');
$original_log = ini_set('error_log', $log);
try {
    vanregen_apply_final_content_kit();
    expect(!get_option('vanregen_final_content_kit_version'), 'failed content writes must not mark the content kit complete');
    expect(strpos(file_get_contents($log), 'apply content kit service') !== false, 'migration write failures are logged');
} finally {
    ini_set('error_log', $original_log);
    unlink($log);
}

$GLOBALS['options'] = array();
$GLOBALS['pages'] = array();
$GLOBALS['allow_inserts'] = true;
$GLOBALS['next_id'] = 0;
vanregen_seed_pages();
expect(isset($GLOBALS['pages']['resources/faqs'], $GLOBALS['pages']['resources/blog']), 'fresh installs seed canonical resource pages');
expect(!isset($GLOBALS['pages']['faqs'], $GLOBALS['pages']['blog']), 'fresh installs do not create legacy resource duplicates');
unset($GLOBALS['pages']['contact']);
$writes = $GLOBALS['writes'];
vanregen_seed_pages();
expect(!isset($GLOBALS['pages']['contact']) && $GLOBALS['writes'] === $writes, 'completed page seeds respect administrator deletions');
vanregen_seed_services();
unset($GLOBALS['pages']['e-waste-recycling']);
$writes = $GLOBALS['writes'];
vanregen_seed_services();
expect(!isset($GLOBALS['pages']['e-waste-recycling']) && $GLOBALS['writes'] === $writes, 'completed service seeds respect administrator deletions');

$video_key = 'vanregen_page_hero_video_url';
$image_key = 'vanregen_page_hero_image_url';
$GLOBALS['options'] = array();
$GLOBALS['pages'] = array(
    'itad-asset-buyback' => page(43, 'itad-asset-buyback'),
    'itad-and-asset-buyback' => page(272, 'itad-and-asset-buyback', 'publish'),
    'data-destruction' => page(42, 'data-destruction'),
    'secure-data-destruction' => page(220, 'secure-data-destruction', 'publish'),
);
$GLOBALS['meta'] = array(
    43 => array($video_key => 'https://example.test/itad.mp4'),
    42 => array($video_key => 'https://example.test/data.mp4'),
);
$GLOBALS['fail_meta_id'] = 272;
$log = tempnam(sys_get_temp_dir(), 'vanregen-media-');
expect($log !== false, 'hero migration test log can be created');
$original_log = ini_set('error_log', $log);
try {
    vanregen_restore_canonical_service_videos();
    expect(!get_option('vanregen_canonical_service_videos_version'), 'failed video writes remain retryable');
    expect(strpos(file_get_contents($log), 'unable to restore') !== false, 'video migration failures are logged');
    unset($GLOBALS['fail_meta_id']);
    vanregen_restore_canonical_service_videos();
    expect(get_post_meta(272, $video_key, true) === get_post_meta(43, $video_key, true), 'ITAD retains its original configured video');
    expect(get_post_meta(220, $video_key, true) === get_post_meta(42, $video_key, true), 'data destruction retains its original configured video');
    expect($GLOBALS['pages']['itad-asset-buyback']->post_status === 'draft', 'restoring media does not republish duplicate services');
    unset($GLOBALS['meta'][272][$video_key]);
    vanregen_restore_canonical_service_videos();
    expect(!metadata_exists('post', 272, $video_key), 'a completed migration does not restore a later administrator deletion');
} finally {
    ini_set('error_log', $original_log);
    unlink($log);
}

$GLOBALS['options'] = array();
$GLOBALS['meta'][272][$video_key] = 'https://example.test/owner.mp4';
$GLOBALS['meta'][220] = array($image_key => 'https://example.test/owner.jpg');
vanregen_restore_canonical_service_videos();
expect(get_post_meta(272, $video_key, true) === 'https://example.test/owner.mp4', 'canonical video selections take precedence');
expect(!metadata_exists('post', 220, $video_key), 'a canonical image is not replaced by a legacy video');

$GLOBALS['options'] = array();
$GLOBALS['meta'][272][$video_key] = '';
$GLOBALS['meta'][220][$image_key] = '';
vanregen_restore_canonical_service_videos();
expect(get_post_meta(272, $video_key, true) === '', 'intentionally cleared canonical videos remain cleared');
expect(!metadata_exists('post', 220, $video_key), 'intentionally cleared hero images do not restore legacy videos');

$GLOBALS['options'] = array();
$GLOBALS['navigation'] = array();
$GLOBALS['meta'] = array();
vanregen_seed_navigation_items();
expect(!in_array(home_url('/contact/'), array_column($GLOBALS['meta'], 'vanregen_nav_url'), true), 'fresh navigation seeds do not recreate the header Contact link');
$GLOBALS['navigation'] = array(
    501 => (object) array('ID' => 501, 'post_status' => 'publish', 'post_title' => 'Contact'),
    502 => (object) array('ID' => 502, 'post_status' => 'publish', 'post_title' => 'Contact'),
    503 => (object) array('ID' => 503, 'post_status' => 'publish', 'post_title' => 'Services'),
);
$GLOBALS['meta'] = array(
    501 => array('vanregen_nav_group' => 'primary', 'vanregen_nav_url' => home_url('/contact/')),
    502 => array('vanregen_nav_group' => 'footer', 'vanregen_nav_url' => home_url('/contact/')),
    503 => array('vanregen_nav_group' => 'primary', 'vanregen_nav_url' => home_url('/services/')),
);
$GLOBALS['pages']['contact'] = page(504, 'contact', 'publish');
$GLOBALS['fail_id'] = 501;
$log = tempnam(sys_get_temp_dir(), 'vanregen-navigation-');
expect($log !== false, 'navigation migration test log can be created');
$original_log = ini_set('error_log', $log);
try {
    vanregen_retire_header_contact_navigation();
    expect(!get_option('vanregen_header_contact_navigation_version'), 'failed navigation writes remain retryable');
    expect(strpos(file_get_contents($log), 'retire header Contact navigation') !== false, 'failed navigation writes are logged');
    unset($GLOBALS['fail_id']);
    vanregen_retire_header_contact_navigation();
    expect($GLOBALS['navigation'][501]->post_status === 'draft', 'existing primary Contact navigation is retired');
    expect($GLOBALS['navigation'][502]->post_status === 'publish' && $GLOBALS['navigation'][503]->post_status === 'publish', 'footer and unrelated navigation remain published');
    expect($GLOBALS['pages']['contact']->post_status === 'publish', 'the Contact page remains published');
    $writes = $GLOBALS['writes'];
    vanregen_retire_header_contact_navigation();
    expect($GLOBALS['writes'] === $writes, 'the completed header migration does not write again');
} finally {
    ini_set('error_log', $original_log);
    unlink($log);
}

echo "Resource path, failed-migration, service video, header navigation and one-time seeding tests passed.\n";
