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
function get_option($key) { return $GLOBALS['options'][$key] ?? false; }
function update_option($key, $value, $autoload = null) { $GLOBALS['options'][$key] = $value; }
function get_page_by_path($path, $output, $type) { return $GLOBALS['pages'][$path] ?? null; }
function get_post_meta($id, $key, $single = false) { return $GLOBALS['meta'][$id][$key] ?? ''; }
function update_post_meta($id, $key, $value) { $GLOBALS['meta'][$id][$key] = stripslashes($value); }
function wp_slash($value) { return is_array($value) ? array_map('wp_slash', $value) : (is_string($value) ? addslashes($value) : $value); }
function is_wp_error($value) { return false; }
function wp_update_post($updates, $return_error = false) {
    if (!empty($GLOBALS['fail_write'])) return 0;
    foreach ($GLOBALS['pages'] as $page) {
        if ($page->ID === $updates['ID']) {
            foreach (array('post_content', 'post_excerpt') as $field) {
                if (isset($updates[$field])) $page->$field = stripslashes($updates[$field]);
            }
            $GLOBALS['writes']++;
            return $page->ID;
        }
    }
    return 0;
}
function expect_address($condition, $message) {
    if (!$condition) throw new RuntimeException($message);
}

require dirname(__DIR__) . '/vanregen-content.php';

$GLOBALS['options'] = array();
$GLOBALS['writes'] = 0;
$GLOBALS['pages'] = array(
    'contact' => (object) array('ID' => 1, 'post_content' => '<p>Plant Gat No. 182.</p><p>Owner\'s content.</p>', 'post_excerpt' => 'Visit Plant Gat.'),
    'request-a-pickup' => (object) array('ID' => 2, 'post_content' => '<p>Plant Gateway is unchanged.</p>', 'post_excerpt' => ''),
);
$GLOBALS['meta'] = array(1 => array('vanregen_page_summary' => 'Plant Gat No. 182', 'vanregen_contact_address' => 'Plant Gat No. 182'));
$GLOBALS['fail_write'] = true;
vanregen_correct_contact_page_address();
expect_address(!get_option('vanregen_contact_page_address_spelling_version'), 'A failed page update must remain retryable.');
unset($GLOBALS['fail_write']);
vanregen_correct_contact_page_address();
expect_address($GLOBALS['pages']['contact']->post_content === '<p>Plant Gate No. 182.</p><p>Owner\'s content.</p>', 'The existing page content must be corrected without losing other text.');
expect_address($GLOBALS['pages']['contact']->post_excerpt === 'Visit Plant Gate.', 'The page excerpt must be corrected.');
expect_address($GLOBALS['meta'][1]['vanregen_page_summary'] === 'Plant Gate No. 182', 'The page summary must be corrected.');
expect_address($GLOBALS['meta'][1]['vanregen_contact_address'] === 'Plant Gat No. 182', 'The saved footer address must remain unchanged.');
expect_address($GLOBALS['pages']['request-a-pickup']->post_content === '<p>Plant Gateway is unchanged.</p>', 'Other address text must remain unchanged.');
expect_address(get_option('vanregen_contact_page_address_spelling_version') === '1', 'A successful migration must be marked complete.');
$writes = $GLOBALS['writes'];
vanregen_correct_contact_page_address();
expect_address($GLOBALS['writes'] === $writes, 'The completed migration must not write again.');

echo "Contact address migration tests passed.\n";
