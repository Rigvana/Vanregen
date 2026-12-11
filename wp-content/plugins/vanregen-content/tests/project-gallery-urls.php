<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

define('ABSPATH', dirname(__DIR__) . DIRECTORY_SEPARATOR);
function add_action(...$args) {}
function add_filter(...$args) {}
function register_activation_hook(...$args) {}
function wp_upload_dir() {
    return array('baseurl' => 'https://example.test/site/wp-content/uploads');
}
function wp_parse_url($url) {
    return parse_url($url);
}
class Test_Project_Response {
    private $data;
    public function __construct($data) { $this->data = $data; }
    public function get_data() { return $this->data; }
    public function set_data($data) { $this->data = $data; }
}
function expect_project_urls($condition, $message) {
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

require dirname(__DIR__) . '/vanregen-content.php';

$gallery = array(
    'http://localhost/wp-content/uploads/2026/11/photo.jpg',
    'http://localhost/old-site/wp-content/uploads/2026/11/other.jpg?size=large#photo',
    'https://cdn.example.test/photo.jpg',
    'http://localhost/other/photo.jpg',
);
$expected = array(
    'https://example.test/site/wp-content/uploads/2026/11/photo.jpg',
    'https://example.test/site/wp-content/uploads/2026/11/other.jpg?size=large#photo',
    $gallery[2],
    $gallery[3],
);
$response = new Test_Project_Response(array('meta' => array('vanregen_project_gallery' => $gallery)));
vanregen_rest_project_gallery_urls($response);
expect_project_urls($response->get_data()['meta']['vanregen_project_gallery'] === $expected, 'Project REST galleries must use the current uploads URL without changing other URLs.');
expect_project_urls(vanregen_project_gallery_urls(array()) === array(), 'Empty galleries must remain empty.');

echo "Project gallery URL tests passed.\n";
