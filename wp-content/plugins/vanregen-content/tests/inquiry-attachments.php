<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__, 4) . '/wp-load.php';
require_once dirname(__DIR__) . '/vanregen-content.php';
$_SERVER['REMOTE_ADDR'] = 'vanregen-test-' . wp_generate_uuid4();

function assert_inquiry_error($result, $code) {
    if (!is_wp_error($result) || $result->get_error_code() !== $code) {
        throw new RuntimeException('Expected inquiry error: ' . $code);
    }
}

$quote = array(
    'name' => 'Test',
    'company' => 'Test company',
    'email' => 'test@example.test',
    'phone' => '1234567890',
    'message' => 'Test quote',
    'consent' => true,
    'request_type' => 'quote',
    'services' => array(array(
        'service' => 'Test service',
        'products' => array(array('product' => 'Test product', 'quantity' => 1)),
    )),
);

$request = new WP_REST_Request('POST', '/vanregen/v1/inquiries');
$request->set_body_params(array('payload' => '{'));
assert_inquiry_error(vanregen_create_inquiry($request), 'invalid_request');

$request->set_body_params(array('payload' => wp_json_encode($quote)));
$request->set_file_params(array('attachment' => array(
    'name' => 'quote.pdf',
    'tmp_name' => '',
    'error' => UPLOAD_ERR_INI_SIZE,
)));
assert_inquiry_error(vanregen_create_inquiry($request), 'attachment_upload_failed');

$request->set_file_params(array('attachment' => array(
    'name' => 'quote.pdf',
    'tmp_name' => __FILE__,
    'error' => UPLOAD_ERR_OK,
)));
assert_inquiry_error(vanregen_create_inquiry($request), 'invalid_attachment_size');

$contact = $quote;
$contact['request_type'] = 'contact';
$request->set_body_params(array('payload' => wp_json_encode($contact)));
assert_inquiry_error(vanregen_create_inquiry($request), 'invalid_attachment');

$settings_filter = function () {
    return array(
        'enabled' => true,
        'host' => 'smtp.test',
        'username' => 'test@example.test',
        'password' => 'test',
        'from_email' => 'test@example.test',
        'notification_email' => 'test@example.test',
    );
};
$sent_mail = null;
$mail_filter = function ($result, $mail) use (&$sent_mail) {
    $sent_mail = $mail;
    return true;
};
add_filter('pre_option_vanregen_smtp_settings', $settings_filter);
add_filter('pre_wp_mail', $mail_filter, 10, 2);
$path = tempnam(sys_get_temp_dir(), 'vanregen-test-');
if ($path === false) {
    throw new RuntimeException('Could not create a temporary attachment.');
}
try {
    if (file_put_contents($path, '%PDF-1.4 test') === false) {
        throw new RuntimeException('Could not write the temporary attachment.');
    }
    $result = vanregen_send_mail('info@vanregen.in', 'Test', 'Test message', 'test@example.test', array('quote.pdf' => $path));
    if (!$result['sent'] || $sent_mail['to'] !== 'info@vanregen.in'
        || ($sent_mail['attachments']['quote.pdf'] ?? '') !== $path
        || file_get_contents($sent_mail['attachments']['quote.pdf']) !== '%PDF-1.4 test') {
        throw new RuntimeException('Quote attachment was not passed to WordPress mail.');
    }
} finally {
    unlink($path);
    remove_filter('pre_wp_mail', $mail_filter, 10);
    remove_filter('pre_option_vanregen_smtp_settings', $settings_filter);
}

echo "Inquiry attachment validation passed.\n";
