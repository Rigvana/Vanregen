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
$created_inquiries = array();
$rate_keys = array();
$capture_inquiry = function ($id, $post) use (&$created_inquiries) {
    if ($post->post_type === 'vanregen_inquiry') {
        $created_inquiries[] = $id;
    }
};
$mail_filter = function ($result, $mail) use (&$sent_mail) {
    $sent_mail = $mail;
    return true;
};
add_filter('pre_option_vanregen_smtp_settings', $settings_filter);
add_filter('pre_wp_mail', $mail_filter, 10, 2);
add_action('wp_insert_post', $capture_inquiry, 10, 2);
$path = tempnam(sys_get_temp_dir(), 'vanregen-test-');
if ($path === false) {
    throw new RuntimeException('Could not create a temporary attachment.');
}
try {
    $submit = function ($payload) use (&$rate_keys) {
        $_SERVER['REMOTE_ADDR'] = 'vanregen-test-' . wp_generate_uuid4();
        $rate_keys[] = 'vanregen_inquiry_' . hash_hmac('sha256', $_SERVER['REMOTE_ADDR'], wp_salt('auth'));
        $request = new WP_REST_Request('POST', '/vanregen/v1/inquiries');
        $request->set_header('Content-Type', 'application/json');
        $request->set_body(wp_json_encode($payload));
        return vanregen_create_inquiry($request);
    };
    $pickup = array_merge($quote, array(
        'city' => 'Pune',
        'pickupAddress' => 'Test building, C:\assets',
        'industry' => 'Other',
        'dataDestruction' => 'Not sure',
        'preferredPickupDate' => '2026-12-20',
    ));
    $incomplete = $pickup;
    $incomplete['city'] = '';
    assert_inquiry_error($submit($incomplete), 'invalid_pickup');
    $invalid_date = $pickup;
    $invalid_date['preferredPickupDate'] = '2026-02-31';
    assert_inquiry_error($submit($invalid_date), 'invalid_pickup_date');

    $result = $submit($pickup);
    $id = end($created_inquiries);
    if (is_wp_error($result) || $result->get_status() !== 201 || !$id
        || get_post_meta($id, 'vanregen_inquiry_pickup_address', true) !== $pickup['pickupAddress']
        || strpos(get_post($id)->post_content, $pickup['pickupAddress']) === false
        || strpos($sent_mail['message'], $pickup['pickupAddress']) === false
        || strpos($sent_mail['message'], 'Preferred pickup date: 2026-12-20') === false) {
        throw new RuntimeException('Pickup details were not preserved in storage and notification.');
    }
    $legacy = $quote;
    $legacy['message'] = 'Retire C:\assets\archive and the quoted "backup" device.';
    $result = $submit($legacy);
    $id = end($created_inquiries);
    if (is_wp_error($result) || $result->get_status() !== 201
        || strpos(get_post($id)->post_content, $legacy['message']) === false) {
        throw new RuntimeException('Legacy quotes must remain accepted without losing backslashes.');
    }
    $contact = $quote;
    $contact['request_type'] = 'contact';
    $result = $submit($contact);
    if (is_wp_error($result) || $result->get_status() !== 201 || $sent_mail['to'] !== 'test@example.test') {
        throw new RuntimeException('Contact inquiry routing changed unexpectedly.');
    }
    $fake_id = end($created_inquiries);
    $updated = wp_update_post(array('ID' => $fake_id, 'post_content' => "Name: Test\nCompany: \nEmail: test@example.test\n"), true);
    if (is_wp_error($updated)) {
        throw new RuntimeException('Could not prepare inquiry parsing test.');
    }
    delete_post_meta($fake_id, 'vanregen_inquiry_company');
    if (vanregen_inquiry_admin_field($fake_id, 'vanregen_inquiry_company', 'Company') !== ''
        || vanregen_inquiry_admin_field($fake_id, 'vanregen_inquiry_email', 'Email') !== 'test@example.test') {
        throw new RuntimeException('An empty inquiry field must not consume the next line.');
    }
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
    foreach (array_unique($created_inquiries) as $id) {
        if (!wp_delete_post($id, true)) {
            throw new RuntimeException('Could not clean up test inquiry ' . $id);
        }
    }
    foreach ($rate_keys as $key) {
        delete_transient($key);
    }
    remove_action('wp_insert_post', $capture_inquiry, 10);
    remove_filter('pre_wp_mail', $mail_filter, 10);
    remove_filter('pre_option_vanregen_smtp_settings', $settings_filter);
}

echo "Inquiry storage, pickup validation, notification routing and attachment tests passed (mail intercepted).\n";
