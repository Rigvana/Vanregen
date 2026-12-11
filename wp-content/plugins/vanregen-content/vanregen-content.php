<?php
/**
 * Plugin Name: Van Regen Content
 * Description: Content types and inquiry handling for the Van Regen website.
 * Version: 1.0.0
 * Requires PHP: 7.4
 * Text Domain: vanregen-content
 */

if (!defined('ABSPATH')) {
    exit;
}

function vanregen_content_logo_url() {
    $logo_id = get_theme_mod('custom_logo');
    if ($logo_id) {
        $logo_url = wp_get_attachment_image_url($logo_id, 'full');
        if ($logo_url) {
            return $logo_url;
        }
    }
    return get_site_icon_url(512);
}

function vanregen_content_login_branding() {
    $logo_url = vanregen_content_logo_url();
    if (!$logo_url) {
        return;
    }
    echo '<style id="vanregen-login-branding">body.login{background:#f5f1eb}body.login #login h1 a{width:128px;height:128px;background-image:url(' . esc_url($logo_url) . ');background-size:contain;background-position:center;background-repeat:no-repeat;filter:brightness(0) saturate(100%) invert(40%) sepia(24%) saturate(1600%) hue-rotate(337deg) brightness(91%) contrast(85%)}body.login #loginform{background:#f5f1eb;border-top:3px solid #b76547}body.login #loginform input[type=text],body.login #loginform input[type=password]{border-color:#b7a99d}body.login #loginform input[type=submit]{background:#b76547;border-color:#a6533b;color:#fff}body.login #nav a,body.login #backtoblog a{color:#8f4e38}</style>';
}
add_action('login_enqueue_scripts', 'vanregen_content_login_branding');

function vanregen_content_login_header_url() {
    return home_url('/');
}
add_filter('login_headerurl', 'vanregen_content_login_header_url');

function vanregen_content_login_header_text() {
    return get_bloginfo('name');
}
add_filter('login_headertext', 'vanregen_content_login_header_text');

function vanregen_content_admin_bar_branding() {
    if (!is_admin_bar_showing()) {
        return;
    }
    $logo_url = vanregen_content_logo_url();
    if (!$logo_url) {
        return;
    }
    echo '<style id="vanregen-admin-bar-branding">#wpadminbar #wp-admin-bar-wp-logo>.ab-item .ab-icon:before{content:"";display:block;width:20px;height:20px;background-image:url(' . esc_url($logo_url) . ');background-position:center;background-repeat:no-repeat;background-size:contain;filter:brightness(0) saturate(100%) invert(68%) sepia(18%) saturate(734%) hue-rotate(332deg) brightness(93%) contrast(87%)}</style>';
}
add_action('admin_head', 'vanregen_content_admin_bar_branding');
add_action('wp_head', 'vanregen_content_admin_bar_branding');

function vanregen_enqueue_admin_font() {
    wp_enqueue_style(
        'vanregen-admin-font',
        'https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap',
        array(),
        null
    );
    $style_path = plugin_dir_path(__FILE__) . 'assets/admin-font.css';
    wp_enqueue_style(
        'vanregen-admin-typography',
        plugins_url('assets/admin-font.css', __FILE__),
        array('vanregen-admin-font'),
        filemtime($style_path)
    );
}
add_action('admin_enqueue_scripts', 'vanregen_enqueue_admin_font');
add_action('login_enqueue_scripts', 'vanregen_enqueue_admin_font');

function vanregen_enqueue_admin_palette($hook_suffix) {
    $style_path = plugin_dir_path(__FILE__) . 'assets/admin.css';
    wp_enqueue_style(
        'vanregen-admin-palette',
        plugins_url('assets/admin.css', __FILE__),
        array(),
        filemtime($style_path)
    );
    if ($hook_suffix !== 'upload.php') {
        return;
    }

    $script_path = plugin_dir_path(__FILE__) . 'assets/admin-media-delete.js';
    wp_enqueue_script(
        'vanregen-admin-media-delete',
        plugins_url('assets/admin-media-delete.js', __FILE__),
        array(),
        filemtime($script_path),
        true
    );
    wp_localize_script('vanregen-admin-media-delete', 'vanRegenMediaDelete', array(
        'ajaxUrl' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('vanregen_delete_media'),
        'deleteLabel' => __('Delete', 'vanregen-content'),
        'mediaLabel' => __('media item', 'vanregen-content'),
        'confirm' => __('Permanently delete this media item? It will also be removed from posts and pages that use it.', 'vanregen-content'),
        'error' => __('The media item could not be deleted. Refresh the page and try again.', 'vanregen-content'),
    ));
}
add_action('admin_enqueue_scripts', 'vanregen_enqueue_admin_palette');

function vanregen_delete_media_ajax() {
    if (!check_ajax_referer('vanregen_delete_media', 'nonce', false)) {
        wp_send_json_error(array('message' => __('The security check failed. Refresh the page and try again.', 'vanregen-content')), 403);
    }

    $attachment_id = isset($_POST['attachment_id']) && is_scalar($_POST['attachment_id'])
        ? absint(wp_unslash($_POST['attachment_id']))
        : 0;
    if (!$attachment_id || get_post_type($attachment_id) !== 'attachment') {
        wp_send_json_error(array('message' => __('The media item could not be found.', 'vanregen-content')), 404);
    }
    if (!current_user_can('delete_post', $attachment_id)) {
        wp_send_json_error(array('message' => __('You do not have permission to delete this media item.', 'vanregen-content')), 403);
    }
    if (!wp_delete_attachment($attachment_id, true)) {
        wp_send_json_error(array('message' => __('WordPress could not delete this media item.', 'vanregen-content')), 500);
    }

    wp_send_json_success(array('attachmentId' => $attachment_id));
}
add_action('wp_ajax_vanregen_delete_media', 'vanregen_delete_media_ajax');

function vanregen_register_content_types() {
    register_post_type('services', array(
        'labels' => array(
            'name' => __('Services', 'vanregen-content'),
            'singular_name' => __('Service', 'vanregen-content'),
            'add_new_item' => __('Add Service', 'vanregen-content'),
            'edit_item' => __('Edit Service', 'vanregen-content'),
        ),
        'public' => true,
        'show_in_rest' => true,
        'has_archive' => false,
        'rewrite' => array('slug' => 'services'),
        'menu_icon' => 'dashicons-recycle',
        'supports' => array('title', 'editor', 'excerpt', 'thumbnail', 'custom-fields', 'revisions'),
    ));

    register_post_type('projects', array(
        'labels' => array(
            'name' => __('Projects', 'vanregen-content'),
            'singular_name' => __('Project', 'vanregen-content'),
            'add_new_item' => __('Add Project', 'vanregen-content'),
            'edit_item' => __('Edit Project', 'vanregen-content'),
        ),
        'public' => true,
        'show_in_rest' => true,
        'has_archive' => false,
        'rewrite' => array('slug' => 'case-studies'),
        'menu_icon' => 'dashicons-hammer',
        'supports' => array('title', 'editor', 'excerpt', 'thumbnail', 'custom-fields', 'revisions'),
    ));

    register_post_type('vr_network_logo', array(
        'labels' => array(
            'name' => __('Clients & Partners', 'vanregen-content'),
            'singular_name' => __('Client or Partner', 'vanregen-content'),
            'menu_name' => __('Clients & Partners', 'vanregen-content'),
            'add_new' => __('Add New', 'vanregen-content'),
            'add_new_item' => __('Add Client or Partner', 'vanregen-content'),
            'edit_item' => __('Edit Client or Partner', 'vanregen-content'),
            'all_items' => __('All Clients & Partners', 'vanregen-content'),
            'search_items' => __('Search Clients & Partners', 'vanregen-content'),
        ),
        'public' => false,
        'show_ui' => true,
        'show_in_menu' => true,
        'show_in_rest' => true,
        'rest_base' => 'clients-partners',
        'exclude_from_search' => true,
        'publicly_queryable' => false,
        'has_archive' => false,
        'rewrite' => false,
        'menu_icon' => 'dashicons-networking',
        'supports' => array('title', 'thumbnail', 'custom-fields', 'page-attributes'),
    ));

    register_post_type('vanregen_inquiry', array(
        'labels' => array(
            'name' => __('Website Inquiries', 'vanregen-content'),
            'singular_name' => __('Website Inquiry', 'vanregen-content'),
            'menu_name' => __('Website Inquiries', 'vanregen-content'),
            'all_items' => __('All Inquiries', 'vanregen-content'),
            'edit_item' => __('View Inquiry', 'vanregen-content'),
            'search_items' => __('Search Inquiries', 'vanregen-content'),
        ),
        'public' => false,
        'show_ui' => true,
        'show_in_menu' => true,
        'show_in_rest' => false,
        'exclude_from_search' => true,
        'rewrite' => false,
        'menu_icon' => 'dashicons-email-alt',
        'supports' => array('title', 'editor'),
        'capability_type' => 'post',
        'capabilities' => array('create_posts' => 'do_not_allow'),
        'map_meta_cap' => true,
    ));

    register_post_type('vr_nav_item', array(
        'labels' => array(
            'name' => __('Navigation Dropdown Items', 'vanregen-content'),
            'singular_name' => __('Navigation Dropdown Item', 'vanregen-content'),
            'menu_name' => __('Navigation Items', 'vanregen-content'),
            'add_new_item' => __('Add Navigation Item', 'vanregen-content'),
            'edit_item' => __('Edit Navigation Item', 'vanregen-content'),
        ),
        'public' => false,
        'show_ui' => true,
        'show_in_menu' => true,
        'show_in_rest' => true,
        'rest_base' => 'navigation-items',
        'exclude_from_search' => true,
        'publicly_queryable' => false,
        'has_archive' => false,
        'rewrite' => false,
        'menu_icon' => 'dashicons-menu',
        'supports' => array('title', 'page-attributes'),
    ));
}
add_action('init', 'vanregen_register_content_types');

function vanregen_navigation_groups() {
    return array(
        'primary' => __('Primary Navigation', 'vanregen-content'),
        'industries' => __('Industries', 'vanregen-content'),
        'about-us' => __('About Us', 'vanregen-content'),
        'sustainability' => __('Sustainability', 'vanregen-content'),
        'resources' => __('Resources', 'vanregen-content'),
    );
}

function vanregen_navigation_item_meta_box($post) {
    wp_nonce_field('vanregen_save_navigation_item', 'vanregen_navigation_item_nonce');
    $group = (string) get_post_meta($post->ID, 'vanregen_nav_group', true);
    $url = (string) get_post_meta($post->ID, 'vanregen_nav_url', true);
    echo '<p><label for="vanregen_nav_group"><strong>' . esc_html__('Dropdown', 'vanregen-content') . '</strong></label>';
    echo '<select class="widefat" id="vanregen_nav_group" name="vanregen_nav_group">';
    echo '<option value="">' . esc_html__('Select a dropdown', 'vanregen-content') . '</option>';
    foreach (vanregen_navigation_groups() as $key => $label) {
        echo '<option value="' . esc_attr($key) . '"' . selected($group, $key, false) . '>' . esc_html($label) . '</option>';
    }
    echo '</select></p>';
    echo '<p><label for="vanregen_nav_url"><strong>' . esc_html__('Destination URL', 'vanregen-content') . '</strong></label>';
    echo '<input class="widefat" type="url" id="vanregen_nav_url" name="vanregen_nav_url" value="' . esc_attr($url) . '" placeholder="' . esc_attr(home_url('/path/')) . '" required></p>';
    echo '<p class="description">' . esc_html__('Use Order under Page Attributes to control this item’s position in the dropdown.', 'vanregen-content') . '</p>';
}

function vanregen_add_navigation_item_meta_box() {
    add_meta_box('vanregen-navigation-item-details', __('Dropdown Settings', 'vanregen-content'), 'vanregen_navigation_item_meta_box', 'vr_nav_item', 'normal', 'high');
}
add_action('add_meta_boxes_vr_nav_item', 'vanregen_add_navigation_item_meta_box');

function vanregen_save_navigation_item($post_id) {
    if (!isset($_POST['vanregen_navigation_item_nonce'])
        || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['vanregen_navigation_item_nonce'])), 'vanregen_save_navigation_item')
        || (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE)
        || wp_is_post_revision($post_id)
        || !current_user_can('edit_post', $post_id)) {
        return;
    }
    $group = isset($_POST['vanregen_nav_group']) ? sanitize_key(wp_unslash($_POST['vanregen_nav_group'])) : '';
    $url = isset($_POST['vanregen_nav_url']) ? esc_url_raw(wp_unslash($_POST['vanregen_nav_url'])) : '';
    if (!array_key_exists($group, vanregen_navigation_groups())) {
        $group = '';
    }
    update_post_meta($post_id, 'vanregen_nav_group', $group);
    update_post_meta($post_id, 'vanregen_nav_url', $url);
}
add_action('save_post_vr_nav_item', 'vanregen_save_navigation_item');

function vanregen_refresh_service_rewrites() {
    if (get_option('vanregen_guideline_rewrite_version') === 'section-01-2026-12-v4') {
        return;
    }
    flush_rewrite_rules(false);
    update_option('vanregen_guideline_rewrite_version', 'section-01-2026-12-v4', false);
}
add_action('init', 'vanregen_refresh_service_rewrites', 30);

function vanregen_sanitize_network_type($value) {
    $value = sanitize_key($value);
    return in_array($value, array('client', 'partner', 'both'), true) ? $value : 'client';
}

function vanregen_sanitize_visibility($value) {
    return rest_sanitize_boolean($value) ? '1' : '0';
}

function vanregen_sanitize_network_service_ids($value) {
    if (!is_array($value)) {
        return array();
    }

    return array_values(array_unique(array_filter(array_map('absint', $value))));
}

function vanregen_network_logo_metabox($post) {
    wp_nonce_field('vanregen_save_network_logo', 'vanregen_network_logo_nonce');

    $type = vanregen_sanitize_network_type(get_post_meta($post->ID, 'vanregen_network_type', true));
    $url = esc_url(get_post_meta($post->ID, 'vanregen_network_url', true));
    $selected_services = vanregen_sanitize_network_service_ids(get_post_meta($post->ID, 'vanregen_network_service_ids', true));
    $services = get_posts(array(
        'post_type' => 'services',
        'post_status' => array('publish', 'draft', 'private'),
        'posts_per_page' => -1,
        'orderby' => 'menu_order title',
        'order' => 'ASC',
    ));

    echo '<p><strong>' . esc_html__('Type', 'vanregen-content') . '</strong></p>';
    echo '<p><label><select class="widefat" name="vanregen_network_type">';
    foreach (array(
        'client' => __('Client', 'vanregen-content'),
        'partner' => __('Partner', 'vanregen-content'),
        'both' => __('Client and partner', 'vanregen-content'),
    ) as $value => $label) {
        echo '<option value="' . esc_attr($value) . '"' . selected($type, $value, false) . '>' . esc_html($label) . '</option>';
    }
    echo '</select></label></p>';
    echo '<p><label for="vanregen_network_url"><strong>' . esc_html__('Website URL', 'vanregen-content') . '</strong></label>';
    echo '<input class="widefat" type="url" id="vanregen_network_url" name="vanregen_network_url" value="' . esc_attr($url) . '" placeholder="https://example.com"></p>';
    echo '<p><strong>' . esc_html__('Show on service pages', 'vanregen-content') . '</strong><br>';
    echo '<span class="description">' . esc_html__('Choose the service pages where this client logo should appear. Partners also appear automatically on Social Impact.', 'vanregen-content') . '</span></p>';

    if ($services) {
        echo '<fieldset>';
        foreach ($services as $service) {
            echo '<p><label><input type="checkbox" name="vanregen_network_service_ids[]" value="' . esc_attr($service->ID) . '"' . checked(in_array((int) $service->ID, $selected_services, true), true, false) . '> ' . esc_html($service->post_title) . '</label></p>';
        }
        echo '</fieldset>';
    } else {
        echo '<p>' . esc_html__('No services are available yet.', 'vanregen-content') . '</p>';
    }
    echo '<p class="description">' . esc_html__('Set the Featured Image to upload or choose the logo. A transparent PNG or SVG is recommended.', 'vanregen-content') . '</p>';
}

function vanregen_add_network_logo_metabox() {
    add_meta_box(
        'vanregen-network-logo-details',
        __('Logo Details & Display Locations', 'vanregen-content'),
        'vanregen_network_logo_metabox',
        'vr_network_logo',
        'normal',
        'high'
    );
}
add_action('add_meta_boxes_vr_network_logo', 'vanregen_add_network_logo_metabox');

function vanregen_save_network_logo($post_id) {
    if (!isset($_POST['vanregen_network_logo_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['vanregen_network_logo_nonce'])), 'vanregen_save_network_logo')) {
        return;
    }
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    if (wp_is_post_revision($post_id) || !current_user_can('edit_post', $post_id)) {
        return;
    }

    $type = isset($_POST['vanregen_network_type']) ? vanregen_sanitize_network_type(wp_unslash($_POST['vanregen_network_type'])) : 'client';
    $url = isset($_POST['vanregen_network_url']) ? esc_url_raw(wp_unslash($_POST['vanregen_network_url'])) : '';
    $service_ids = isset($_POST['vanregen_network_service_ids']) && is_array($_POST['vanregen_network_service_ids'])
        ? vanregen_sanitize_network_service_ids(wp_unslash($_POST['vanregen_network_service_ids']))
        : array();

    update_post_meta($post_id, 'vanregen_network_type', $type);
    update_post_meta($post_id, 'vanregen_network_url', $url);
    update_post_meta($post_id, 'vanregen_network_service_ids', $service_ids);
}
add_action('save_post_vr_network_logo', 'vanregen_save_network_logo');

function vanregen_network_logo_admin_columns($columns) {
    $columns = array(
        'cb' => $columns['cb'] ?? '',
        'thumbnail' => __('Logo', 'vanregen-content'),
        'title' => $columns['title'] ?? __('Name', 'vanregen-content'),
        'network_type' => __('Type', 'vanregen-content'),
        'network_services' => __('Service pages', 'vanregen-content'),
        'network_url' => __('Website', 'vanregen-content'),
        'date' => $columns['date'] ?? __('Date', 'vanregen-content'),
    );
    return $columns;
}
add_filter('manage_vr_network_logo_posts_columns', 'vanregen_network_logo_admin_columns');

function vanregen_network_logo_admin_column($column, $post_id) {
    if ($column === 'thumbnail') {
        if (has_post_thumbnail($post_id)) {
            echo get_the_post_thumbnail($post_id, array(72, 44), array('style' => 'width:72px;height:44px;object-fit:contain;'));
        } else {
            echo '&mdash;';
        }
        return;
    }

    if ($column === 'network_type') {
        $labels = array('client' => __('Client', 'vanregen-content'), 'partner' => __('Partner', 'vanregen-content'), 'both' => __('Client + Partner', 'vanregen-content'));
        $type = vanregen_sanitize_network_type(get_post_meta($post_id, 'vanregen_network_type', true));
        echo esc_html($labels[$type]);
        return;
    }

    if ($column === 'network_services') {
        $ids = vanregen_sanitize_network_service_ids(get_post_meta($post_id, 'vanregen_network_service_ids', true));
        if (!$ids) {
            echo '&mdash;';
            return;
        }
        $services = array_filter(array_map('get_the_title', $ids));
        echo esc_html(implode(', ', $services));
        return;
    }

    if ($column === 'network_url') {
        $url = esc_url(get_post_meta($post_id, 'vanregen_network_url', true));
        echo $url ? '<a href="' . $url . '" target="_blank" rel="noopener">' . esc_html(wp_parse_url($url, PHP_URL_HOST)) . '</a>' : '&mdash;';
    }
}
add_action('manage_vr_network_logo_posts_custom_column', 'vanregen_network_logo_admin_column', 10, 2);

function vanregen_inquiry_admin_columns($columns) {
    $date_column = $columns['date'] ?? __('Date', 'vanregen-content');
    unset($columns['date']);
    $columns['inquiry_type'] = __('Type', 'vanregen-content');
    $columns['inquiry_contact'] = __('Contact', 'vanregen-content');
    $columns['inquiry_company'] = __('Company', 'vanregen-content');
    $columns['inquiry_request'] = __('Request', 'vanregen-content');
    $columns['inquiry_email_delivery'] = __('Email', 'vanregen-content');
    $columns['date'] = $date_column;
    return $columns;
}
add_filter('manage_vanregen_inquiry_posts_columns', 'vanregen_inquiry_admin_columns');

function vanregen_inquiry_admin_field($post_id, $meta_key, $content_label) {
    $value = get_post_meta($post_id, $meta_key, true);
    if ($value !== '') {
        return is_scalar($value) ? (string) $value : '';
    }

    $content = (string) get_post_field('post_content', $post_id);
    $pattern = '/^' . preg_quote($content_label, '/') . ':[^\S\r\n]*([^\r\n]*)/mi';
    return preg_match($pattern, $content, $matches) ? trim($matches[1]) : '';
}

function vanregen_inquiry_admin_column($column, $post_id) {
    if ($column === 'inquiry_type') {
        $type = vanregen_inquiry_admin_field($post_id, 'vanregen_inquiry_type', 'Inquiry type');
        echo esc_html($type !== '' ? ucfirst($type) : '—');
        return;
    }

    if ($column === 'inquiry_contact') {
        $name = vanregen_inquiry_admin_field($post_id, 'vanregen_inquiry_name', 'Name');
        $email = vanregen_inquiry_admin_field($post_id, 'vanregen_inquiry_email', 'Email');
        $phone = vanregen_inquiry_admin_field($post_id, 'vanregen_inquiry_phone', 'Phone');
        echo esc_html($name !== '' ? $name : '—');
        if ($email !== '') {
            echo '<br><a href="mailto:' . esc_attr($email) . '">' . esc_html($email) . '</a>';
        }
        if ($phone !== '') {
            echo '<br>' . esc_html($phone);
        }
        return;
    }

    if ($column === 'inquiry_company') {
        $company = vanregen_inquiry_admin_field($post_id, 'vanregen_inquiry_company', 'Company');
        echo esc_html($company !== '' ? $company : '—');
        return;
    }

    if ($column === 'inquiry_request') {
        $summary = get_post_meta($post_id, 'vanregen_inquiry_request_summary', true);
        if ($summary === '') {
            $content = (string) get_post_field('post_content', $post_id);
            if (preg_match_all('/^Service:\s*(.+)$/mi', $content, $matches) && !empty($matches[1])) {
                $summary = implode(', ', array_unique(array_map('trim', $matches[1])));
            } else {
                $summary = vanregen_inquiry_admin_field($post_id, 'vanregen_inquiry_context_service', 'Related service');
            }
        }
        echo esc_html($summary !== '' ? $summary : 'General inquiry');
        return;
    }

    if ($column === 'inquiry_email_delivery') {
        $status = get_post_meta($post_id, 'vanregen_inquiry_email_status', true);
        $labels = array(
            'sent' => __('Sent', 'vanregen-content'),
            'failed' => __('Failed', 'vanregen-content'),
            'not_configured' => __('Not configured', 'vanregen-content'),
        );
        echo esc_html($labels[$status] ?? __('Unknown', 'vanregen-content'));
    }
}
add_action('manage_vanregen_inquiry_posts_custom_column', 'vanregen_inquiry_admin_column', 10, 2);

function vanregen_add_inquiry_details_meta_box($post) {
    if ($post->post_type !== 'vanregen_inquiry') {
        return;
    }
    add_meta_box(
        'vanregen-inquiry-details',
        __('Inquiry Contact & Delivery', 'vanregen-content'),
        'vanregen_render_inquiry_details_meta_box',
        'vanregen_inquiry',
        'side',
        'high'
    );
    add_meta_box(
        'vanregen-inquiry-reply',
        __('Reply to Inquiry', 'vanregen-content'),
        'vanregen_render_inquiry_reply_meta_box',
        'vanregen_inquiry',
        'normal',
        'high'
    );
}
add_action('add_meta_boxes_vanregen_inquiry', 'vanregen_add_inquiry_details_meta_box');

function vanregen_render_inquiry_details_meta_box($post) {
    $name = vanregen_inquiry_admin_field($post->ID, 'vanregen_inquiry_name', 'Name');
    $email = vanregen_inquiry_admin_field($post->ID, 'vanregen_inquiry_email', 'Email');
    $phone = vanregen_inquiry_admin_field($post->ID, 'vanregen_inquiry_phone', 'Phone');
    $status = get_post_meta($post->ID, 'vanregen_inquiry_email_status', true);
    $error = get_post_meta($post->ID, 'vanregen_inquiry_email_error', true);
    $status_labels = array(
        'sent' => __('Sent', 'vanregen-content'),
        'failed' => __('Failed', 'vanregen-content'),
        'not_configured' => __('Not configured', 'vanregen-content'),
    );

    if ($name !== '') {
        echo '<p><strong>' . esc_html($name) . '</strong></p>';
    }
    if (is_email($email)) {
        $subject = sprintf(__('Re: Website inquiry - %s', 'vanregen-content'), $name);
        $body = sprintf(__('Hello %s,', 'vanregen-content'), $name) . "\n\n";
        $gmail_url = add_query_arg(array(
            'view' => 'cm',
            'fs' => '1',
            'to' => $email,
            'su' => $subject,
            'body' => $body,
        ), 'https://mail.google.com/mail/');
        $mailto_url = 'mailto:' . rawurlencode($email) . '?subject=' . rawurlencode($subject) . '&body=' . rawurlencode($body);
        echo '<p><a class="button button-primary" href="' . esc_url($gmail_url) . '" target="_blank" rel="noopener noreferrer">' . esc_html__('Reply to submitter in Gmail', 'vanregen-content') . '</a></p>';
        echo '<p><a class="button" href="' . esc_url($mailto_url) . '">' . esc_html__('Open in email app', 'vanregen-content') . '</a><br>' . esc_html($email) . '</p>';
    }
    if ($phone !== '') {
        echo '<p><a href="tel:' . esc_attr(preg_replace('/[^\d+]/', '', $phone)) . '">' . esc_html($phone) . '</a></p>';
    }
    $attachment = get_post_meta($post->ID, 'vanregen_inquiry_attachment', true);
    if (is_array($attachment) && !empty($attachment['name'])) {
        $download_url = wp_nonce_url(
            add_query_arg(array('action' => 'vanregen_download_inquiry_attachment', 'inquiry_id' => $post->ID), admin_url('admin-post.php')),
            'vanregen_download_inquiry_attachment_' . $post->ID
        );
        echo '<p><strong>' . esc_html__('Attachment:', 'vanregen-content') . '</strong> <a href="' . esc_url($download_url) . '">' . esc_html($attachment['name']) . '</a></p>';
    }
    echo '<hr><p><strong>' . esc_html__('Email delivery:', 'vanregen-content') . '</strong> ' . esc_html($status_labels[$status] ?? __('Unknown for older inquiry', 'vanregen-content')) . '</p>';
    if ($error !== '') {
        echo '<p class="description">' . esc_html($error) . '</p>';
    }
}

function vanregen_download_inquiry_attachment() {
    $post_id = isset($_GET['inquiry_id']) ? absint($_GET['inquiry_id']) : 0;
    $post = get_post($post_id);
    if (!$post || $post->post_type !== 'vanregen_inquiry' || !current_user_can('edit_post', $post_id)) {
        wp_die(esc_html__('You do not have permission to access this attachment.', 'vanregen-content'), '', array('response' => 403));
    }
    check_admin_referer('vanregen_download_inquiry_attachment_' . $post_id);
    $attachment = get_post_meta($post_id, 'vanregen_inquiry_attachment', true);
    $chunks = get_post_meta($post_id, 'vanregen_inquiry_attachment_data', false);
    if (!is_array($attachment) || empty($attachment['name']) || !is_string($attachment['name'])
        || empty($attachment['hash']) || !is_string($attachment['hash'])
        || empty($attachment['size']) || empty($attachment['chunks'])
        || count($chunks) !== (int) $attachment['chunks']
        || count(array_filter($chunks, 'is_string')) !== count($chunks)) {
        wp_die(esc_html__('The attachment could not be found or is damaged.', 'vanregen-content'), '', array('response' => 404));
    }
    $contents = base64_decode(implode('', $chunks), true);
    if ($contents === false || strlen($contents) !== (int) $attachment['size'] || !hash_equals($attachment['hash'], hash('sha256', $contents))) {
        wp_die(esc_html__('The attachment could not be found or is damaged.', 'vanregen-content'), '', array('response' => 404));
    }
    $name = sanitize_file_name($attachment['name']);
    if ($name === '') {
        wp_die(esc_html__('The attachment filename is invalid.', 'vanregen-content'), '', array('response' => 404));
    }
    nocache_headers();
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . $name . '"');
    header('Content-Length: ' . strlen($contents));
    header('X-Content-Type-Options: nosniff');
    echo $contents;
    exit;
}
add_action('admin_post_vanregen_download_inquiry_attachment', 'vanregen_download_inquiry_attachment');

function vanregen_inquiry_reply_transient_key($post_id) {
    return 'vanregen_reply_' . get_current_user_id() . '_' . (int) $post_id;
}

function vanregen_render_inquiry_reply_meta_box($post) {
    $email = vanregen_inquiry_admin_field($post->ID, 'vanregen_inquiry_email', 'Email');
    $name = vanregen_inquiry_admin_field($post->ID, 'vanregen_inquiry_name', 'Name');
    $draft = get_transient(vanregen_inquiry_reply_transient_key($post->ID));
    $draft = is_array($draft) ? $draft : array();
    $subject = $draft['subject'] ?? sprintf(__('Re: Website inquiry - %s', 'vanregen-content'), $name);
    $message = $draft['message'] ?? (sprintf(__('Hello %s,', 'vanregen-content'), $name) . "\n\n");

    if (!is_email($email)) {
        echo '<p>' . esc_html__('This inquiry does not have a valid email address. A reply cannot be sent.', 'vanregen-content') . '</p>';
    } elseif ($post->post_status === 'trash') {
        echo '<p>' . esc_html__('Restore this inquiry before sending a reply.', 'vanregen-content') . '</p>';
    } else {
        echo '<p><strong>' . esc_html__('To:', 'vanregen-content') . '</strong> ' . esc_html($email) . '</p>';
        echo '<p><label for="vanregen-reply-subject">' . esc_html__('Subject', 'vanregen-content') . '</label><br>';
        echo '<input class="widefat" id="vanregen-reply-subject" name="vanregen_reply_subject" form="vanregen-inquiry-reply-form" value="' . esc_attr($subject) . '" maxlength="200" required></p>';
        echo '<p><label for="vanregen-reply-message">' . esc_html__('Message', 'vanregen-content') . '</label><br>';
        echo '<textarea class="widefat" id="vanregen-reply-message" name="vanregen_reply_message" form="vanregen-inquiry-reply-form" rows="8" maxlength="10000" required>' . esc_textarea($message) . '</textarea></p>';
        echo '<p><button class="button button-primary" type="submit" form="vanregen-inquiry-reply-form">' . esc_html__('Send reply', 'vanregen-content') . '</button></p>';
    }

    $replies = get_post_meta($post->ID, 'vanregen_inquiry_reply');
    echo '<hr><h3>' . esc_html__('Sent replies', 'vanregen-content') . '</h3>';
    if (!$replies) {
        echo '<p>' . esc_html__('No replies have been sent from WordPress.', 'vanregen-content') . '</p>';
    }
    foreach (array_reverse($replies) as $reply) {
        if (!is_array($reply)) {
            continue;
        }
        $author = get_userdata((int) ($reply['user_id'] ?? 0));
        echo '<div style="border-top:1px solid #dcdcde;padding:12px 0">';
        echo '<strong>' . esc_html($reply['subject'] ?? '') . '</strong><br>';
        echo esc_html(sprintf(
            __('To: %1$s | Sent: %2$s | By: %3$s', 'vanregen-content'),
            $reply['recipient'] ?? '',
            $reply['sent_at'] ?? '',
            $author ? $author->display_name : __('Unknown user', 'vanregen-content')
        ));
        echo '<p>' . nl2br(esc_html($reply['message'] ?? '')) . '</p></div>';
    }
}

function vanregen_inquiry_reply_form() {
    $screen = get_current_screen();
    $post = get_post();
    if (!$screen || $screen->id !== 'vanregen_inquiry' || !$post || !current_user_can('edit_post', $post->ID)) {
        return;
    }
    echo '<form id="vanregen-inquiry-reply-form" method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
    echo '<input type="hidden" name="action" value="vanregen_send_inquiry_reply">';
    echo '<input type="hidden" name="inquiry_id" value="' . esc_attr($post->ID) . '">';
    wp_nonce_field('vanregen_send_inquiry_reply_' . $post->ID, 'vanregen_reply_nonce');
    echo '</form>';
}
add_action('admin_footer', 'vanregen_inquiry_reply_form');

function vanregen_send_inquiry_reply() {
    $post_id = isset($_POST['inquiry_id']) ? absint($_POST['inquiry_id']) : 0;
    $post = get_post($post_id);
    if (!$post || $post->post_type !== 'vanregen_inquiry' || !current_user_can('edit_post', $post_id)) {
        wp_die(esc_html__('You do not have permission to reply to this inquiry.', 'vanregen-content'), '', array('response' => 403));
    }
    check_admin_referer('vanregen_send_inquiry_reply_' . $post_id, 'vanregen_reply_nonce');

    $subject = isset($_POST['vanregen_reply_subject']) && is_string($_POST['vanregen_reply_subject'])
        ? sanitize_text_field(wp_unslash($_POST['vanregen_reply_subject'])) : '';
    $message = isset($_POST['vanregen_reply_message']) && is_string($_POST['vanregen_reply_message'])
        ? sanitize_textarea_field(wp_unslash($_POST['vanregen_reply_message'])) : '';
    $email = vanregen_inquiry_admin_field($post_id, 'vanregen_inquiry_email', 'Email');
    $draft = array('subject' => $subject, 'message' => $message);

    if ($post->post_status === 'trash' || !is_email($email)) {
        $draft['notice'] = __('The inquiry must be restored and have a valid submitter email before sending.', 'vanregen-content');
    } elseif ($subject === '' || $message === '' || mb_strlen($subject, 'UTF-8') > 200 || mb_strlen($message, 'UTF-8') > 10000) {
        $draft['notice'] = __('Enter a subject and message within the allowed length.', 'vanregen-content');
    } else {
        $result = vanregen_send_mail($email, $subject, $message);
        if (!$result['sent']) {
            $draft['notice'] = sprintf(__('The reply was not sent: %s', 'vanregen-content'), $result['error']);
        } else {
            $reply = array(
                'recipient' => $email,
                'subject' => $subject,
                'message' => $message,
                'sent_at' => current_time('mysql'),
                'user_id' => get_current_user_id(),
            );
            $saved = add_post_meta($post_id, 'vanregen_inquiry_reply', wp_slash($reply));
            $draft = array(
                'success' => (bool) $saved,
                'notice' => $saved
                    ? __('The reply was sent and saved to this inquiry.', 'vanregen-content')
                    : __('The reply was sent, but its history could not be saved. Do not send it again.', 'vanregen-content'),
            );
            if (!$saved) {
                error_log('Van Regen: sent reply history could not be saved for inquiry ' . $post_id);
            }
        }
    }
    if (!set_transient(vanregen_inquiry_reply_transient_key($post_id), $draft, HOUR_IN_SECONDS)) {
        wp_die(esc_html__('The reply result could not be saved. Check email delivery before attempting to send again.', 'vanregen-content'));
    }
    wp_safe_redirect(get_edit_post_link($post_id, 'url'));
    exit;
}
add_action('admin_post_vanregen_send_inquiry_reply', 'vanregen_send_inquiry_reply');

function vanregen_inquiry_reply_notice() {
    $screen = get_current_screen();
    $post = get_post();
    if (!$screen || $screen->id !== 'vanregen_inquiry' || !$post || !current_user_can('edit_post', $post->ID)) {
        return;
    }
    $key = vanregen_inquiry_reply_transient_key($post->ID);
    $result = get_transient($key);
    if (!is_array($result) || empty($result['notice'])) {
        return;
    }
    echo '<div class="notice ' . (!empty($result['success']) ? 'notice-success' : 'notice-error') . '"><p>' . esc_html($result['notice']) . '</p></div>';
    if (!empty($result['success']) || !isset($result['message'])) {
        delete_transient($key);
    }
}
add_action('admin_notices', 'vanregen_inquiry_reply_notice');

function vanregen_inquiry_admin_filter($post_type) {
    if ($post_type !== 'vanregen_inquiry') {
        return;
    }
    $selected = isset($_GET['inquiry_type']) && is_string($_GET['inquiry_type'])
        ? sanitize_key($_GET['inquiry_type'])
        : '';
    echo '<select name="inquiry_type">';
    echo '<option value="">' . esc_html__('All inquiry types', 'vanregen-content') . '</option>';
    foreach (array('contact' => __('Contact', 'vanregen-content'), 'quote' => __('Quote', 'vanregen-content')) as $value => $label) {
        echo '<option value="' . esc_attr($value) . '"' . selected($selected, $value, false) . '>' . esc_html($label) . '</option>';
    }
    echo '</select>';
}
add_action('restrict_manage_posts', 'vanregen_inquiry_admin_filter');

function vanregen_filter_inquiry_admin_query($query) {
    if (!is_admin() || !$query->is_main_query() || $query->get('post_type') !== 'vanregen_inquiry') {
        return;
    }
    $type = isset($_GET['inquiry_type']) && is_string($_GET['inquiry_type'])
        ? sanitize_key($_GET['inquiry_type'])
        : '';
    if (!in_array($type, array('contact', 'quote'), true)) {
        return;
    }
    $meta_query = (array) $query->get('meta_query');
    $meta_query[] = array(
        'key' => 'vanregen_inquiry_type',
        'value' => $type,
    );
    $query->set('meta_query', $meta_query);
}
add_action('pre_get_posts', 'vanregen_filter_inquiry_admin_query');

function vanregen_migrate_inquiry_admin_metadata() {
    $version = '2026-11-22-inquiry-admin-1';
    if (get_option('vanregen_inquiry_admin_metadata_version') === $version) {
        return;
    }

    $inquiry_ids = get_posts(array(
        'post_type' => 'vanregen_inquiry',
        'post_status' => array('private'),
        'posts_per_page' => -1,
        'fields' => 'ids',
        'no_found_rows' => true,
    ));
    foreach ($inquiry_ids as $post_id) {
        $content = (string) get_post_field('post_content', $post_id);
        $type = strtolower(vanregen_inquiry_admin_field($post_id, 'vanregen_inquiry_type', 'Inquiry type'));
        if (in_array($type, array('contact', 'quote'), true)) {
            update_post_meta($post_id, 'vanregen_inquiry_type', $type);
        }

        foreach (array(
            'vanregen_inquiry_name' => 'Name',
            'vanregen_inquiry_company' => 'Company',
            'vanregen_inquiry_email' => 'Email',
            'vanregen_inquiry_phone' => 'Phone',
            'vanregen_inquiry_context_service' => 'Related service',
        ) as $meta_key => $content_label) {
            if (get_post_meta($post_id, $meta_key, true) === '') {
                $value = vanregen_inquiry_admin_field($post_id, $meta_key, $content_label);
                if ($value !== '') {
                    update_post_meta($post_id, $meta_key, $value);
                }
            }
        }

        if (get_post_meta($post_id, 'vanregen_inquiry_request_summary', true) === '') {
            if (preg_match_all('/^Service:\s*(.+)$/mi', $content, $matches) && !empty($matches[1])) {
                update_post_meta($post_id, 'vanregen_inquiry_request_summary', implode(', ', array_unique(array_map('trim', $matches[1]))));
            } else {
                $related_service = vanregen_inquiry_admin_field($post_id, 'vanregen_inquiry_context_service', 'Related service');
                if ($related_service !== '') {
                    update_post_meta($post_id, 'vanregen_inquiry_request_summary', $related_service);
                }
            }
        }
    }

    update_option('vanregen_inquiry_admin_metadata_version', $version, false);
}
add_action('admin_init', 'vanregen_migrate_inquiry_admin_metadata');

function vanregen_page_copy_defaults() {
    return array(
        'vanregen_page_summary' => '',
        'vanregen_global_company_name' => 'VAN REGEN PRIVATE LIMITED',
        'vanregen_global_brand_name' => 'VAN REGEN',
        'vanregen_global_brand_tagline' => 'RESPONSIBLE RESOURCE RECOVERY',
        'vanregen_global_topline_descriptor' => 'RESOURCE RECOVERY / INDUSTRIAL SERVICES',
        'vanregen_global_footer_statement' => "Responsible resource recovery.\nEnterprise confidence.",
        'vanregen_global_footer_cta' => 'Start a conversation',
        'vanregen_global_footer_note' => '',
        'vanregen_global_footer_credit' => '',
        'vanregen_home_hero_eyebrow' => 'CORPORATE PROFILE / 2026',
        'vanregen_home_hero_heading' => 'Responsible recycling.',
        'vanregen_home_hero_tagline' => 'Enterprise confidence.',
        'vanregen_home_hero_summary' => 'Secure IT asset disposition, compliant e-waste processing and traceable circular outcomes.',
        'vanregen_home_hero_trust' => 'Responsible Recycling | Secure Data Destruction | Circular Economy',
        'vanregen_home_intro_eyebrow' => 'WHAT WE DO',
        'vanregen_home_intro_heading' => "Making the next use\npart of the plan.",
        'vanregen_home_intro_body' => 'We help businesses think differently about end-of-life assets and industrial materials. From careful collection to considered dismantling, every project starts with understanding what needs to move forward.',
        'vanregen_home_intro_link' => 'Get to know us',
        'vanregen_home_intro_stamp' => "BUILT FOR\nWHAT COMES NEXT",
        'vanregen_home_primary_link' => 'Explore Our Services',
        'vanregen_home_secondary_link' => 'Schedule a Pickup',
        'vanregen_home_services_eyebrow' => 'OUR CAPABILITIES',
        'vanregen_home_services_heading' => "Different materials.\nOne considered approach.",
        'vanregen_home_services_link' => 'All services',
        'vanregen_home_impact_eyebrow' => 'MATERIALS, MEASURED',
        'vanregen_home_impact_heading' => "See your material\nin a new light.",
        'vanregen_home_impact_body' => 'Explore an illustrative view of material volume and potential tree-planting equivalents. Actual environmental outcomes depend on verified project data.',
        'vanregen_home_impact_link' => 'Our approach to impact',
        'vanregen_home_calculator_label' => 'Estimated material volume',
        'vanregen_home_calculator_badge' => 'ILLUSTRATIVE ONLY',
        'vanregen_home_calculator_volume_label' => 'Estimated material volume',
        'vanregen_home_calculator_tree_label' => 'illustrative tree equivalents*',
        'vanregen_home_calculator_notice' => '*Based on a hypothetical ratio of one tree per 1,000 kg. No planting or carbon credit is guaranteed by this estimate.',
        'vanregen_home_project_eyebrow' => 'SELECTED WORK',
        'vanregen_home_project_heading' => "On the ground,\nwith purpose.",
        'vanregen_home_project_link' => 'All projects',
        'vanregen_home_cta_eyebrow' => 'BEGIN WITH A CONVERSATION',
        'vanregen_home_cta_heading' => "Every project starts\nwith a better question.",
        'vanregen_home_cta_button' => 'Talk to our team',
        'vanregen_services_heading' => 'Explore our capabilities',
        'vanregen_social_impact_eyebrow' => 'SOCIAL IMPACT INITIATIVE',
        'vanregen_social_impact_hero_heading' => 'Empowering Children Through Technology.',
        'vanregen_social_impact_hero_summary' => 'Giving underprivileged children access to digital education, technology and opportunities for a brighter tomorrow.',
        'vanregen_social_impact_heading' => 'Every Contribution Creates Possibilities.',
        'vanregen_social_impact_explore_label' => 'Explore Our Initiatives',
        'vanregen_social_impact_partner_label' => 'Become a Partner',
        'vanregen_sustainability_heading' => 'Model an illustrative equivalent',
        'vanregen_sustainability_description' => 'Model illustrative material recovery and emissions equivalents from collected electronic waste. Results are not measured environmental outcomes.',
        'vanregen_sustainability_processed_kg' => '',
        'vanregen_sustainability_metal_recovery_percent' => '10',
        'vanregen_sustainability_co2e_avoided_per_kg' => '0.5',
        'vanregen_sustainability_it_metal_recovery_percent' => '12',
        'vanregen_sustainability_it_co2e_avoided_per_kg' => '0.6',
        'vanregen_sustainability_mobile_metal_recovery_percent' => '20',
        'vanregen_sustainability_mobile_co2e_avoided_per_kg' => '0.8',
        'vanregen_sustainability_energy_recovered_kwh_per_kg' => '0.25',
        'vanregen_sustainability_landfill_diverted_percent' => '85',
        'vanregen_sustainability_water_saved_l_per_kg' => '0.1',
        'vanregen_sustainability_scenario_conservative_multiplier' => '0.75',
        'vanregen_sustainability_scenario_base_multiplier' => '1',
        'vanregen_sustainability_scenario_optimistic_multiplier' => '1.25',
        'vanregen_sustainability_factor_note' => 'Illustrative starter assumptions only. These factors are not measured outcomes; replace them with owner-approved, verified project data before making environmental claims.',
        'vanregen_projects_empty_heading' => 'Project stories are being prepared.',
        'vanregen_projects_empty_description' => 'Verified project details will appear here once they are added in WordPress.',
        'vanregen_projects_section_heading' => 'Projects & Case Studies',
        'vanregen_projects_section_description' => 'Explore project work and case studies published by Van Regen.',
        'vanregen_projects_gallery_heading' => 'Project gallery',
        'vanregen_projects_gallery_description' => 'Photos from project work and material recovery.',
        'vanregen_projects_gallery_empty' => 'Gallery photos will appear here once they are added in WordPress.',
        'vanregen_contact_heading' => 'Tell us what you are working through.',
        'vanregen_contact_description' => 'Share a few details and the team can follow up about your request.',
        'vanregen_contact_address' => 'Plant Gate No. 182, Baramati Road, Near Palkhi Mahamarg, Patas, Tal. Daund, Dist. Pune, Maharashtra - 412219',
        'vanregen_contact_emails' => "pooja.t@vanregen.in\nshiv.m@vanregen.in",
        'vanregen_contact_phones' => "+91 72763 99109\n+91 99755 39109",
        'vanregen_contact_privacy_note' => 'Your information is used to respond to this inquiry. Please do not include sensitive personal information.',
    );
}

function vanregen_page_copy_fields($slug) {
    $slug = array('request-a-pickup' => 'contact-quote', 'case-studies' => 'projects')[$slug] ?? $slug;
    $fields = array(
        'vanregen_page_summary' => $slug === 'contact-quote'
            ? __('Quote page hero summary', 'vanregen-content')
            : __('Page introduction', 'vanregen-content'),
    );

    if ($slug === 'home') {
        return array_merge($fields, array(
            'vanregen_global_company_name' => __('Company name', 'vanregen-content'),
            'vanregen_global_brand_name' => __('Brand wordmark', 'vanregen-content'),
            'vanregen_global_brand_tagline' => __('Brand tagline', 'vanregen-content'),
            'vanregen_global_topline_descriptor' => __('Top bar descriptor', 'vanregen-content'),
            'vanregen_global_footer_statement' => __('Footer statement', 'vanregen-content'),
            'vanregen_global_footer_cta' => __('Footer link label', 'vanregen-content'),
            'vanregen_global_footer_credit' => __('Website credit', 'vanregen-content'),
            'vanregen_home_hero_eyebrow' => __('Hero eyebrow', 'vanregen-content'),
            'vanregen_home_hero_heading' => __('Hero heading', 'vanregen-content'),
            'vanregen_home_hero_tagline' => __('Hero tagline', 'vanregen-content'),
            'vanregen_home_hero_summary' => __('Hero summary', 'vanregen-content'),
            'vanregen_home_hero_trust' => __('Hero trust indicator', 'vanregen-content'),
            'vanregen_home_intro_eyebrow' => __('Introduction eyebrow', 'vanregen-content'),
            'vanregen_home_intro_heading' => __('Introduction heading', 'vanregen-content'),
            'vanregen_home_intro_body' => __('Introduction text', 'vanregen-content'),
            'vanregen_home_intro_link' => __('Introduction link label', 'vanregen-content'),
            'vanregen_home_intro_stamp' => __('Introduction stamp', 'vanregen-content'),
            'vanregen_home_primary_link' => __('Primary hero link', 'vanregen-content'),
            'vanregen_home_secondary_link' => __('Secondary hero link', 'vanregen-content'),
            'vanregen_home_services_eyebrow' => __('Services eyebrow', 'vanregen-content'),
            'vanregen_home_services_heading' => __('Services heading', 'vanregen-content'),
            'vanregen_home_services_link' => __('Services link label', 'vanregen-content'),
            'vanregen_home_impact_eyebrow' => __('Impact eyebrow', 'vanregen-content'),
            'vanregen_home_impact_heading' => __('Impact heading', 'vanregen-content'),
            'vanregen_home_impact_body' => __('Impact text', 'vanregen-content'),
            'vanregen_home_impact_link' => __('Impact link label', 'vanregen-content'),
            'vanregen_home_calculator_label' => __('Calculator label', 'vanregen-content'),
            'vanregen_home_calculator_badge' => __('Calculator badge', 'vanregen-content'),
            'vanregen_home_calculator_volume_label' => __('Calculator volume label', 'vanregen-content'),
            'vanregen_home_calculator_tree_label' => __('Calculator result label', 'vanregen-content'),
            'vanregen_home_calculator_notice' => __('Calculator disclaimer', 'vanregen-content'),
            'vanregen_home_project_eyebrow' => __('Projects eyebrow', 'vanregen-content'),
            'vanregen_home_project_heading' => __('Projects heading', 'vanregen-content'),
            'vanregen_home_project_link' => __('Projects link label', 'vanregen-content'),
            'vanregen_home_cta_eyebrow' => __('Closing call-to-action eyebrow', 'vanregen-content'),
            'vanregen_home_cta_heading' => __('Closing call-to-action heading', 'vanregen-content'),
            'vanregen_home_cta_button' => __('Closing call-to-action button', 'vanregen-content'),
        ));
    }

    $page_fields = array(
        'services' => array(
            'vanregen_services_heading' => __('Service directory heading', 'vanregen-content'),
        ),
        'sustainability' => array(
            'vanregen_sustainability_heading' => __('Calculator heading', 'vanregen-content'),
            'vanregen_sustainability_description' => __('Calculator explanation', 'vanregen-content'),
            'vanregen_sustainability_processed_kg' => __('Verified e-waste collected and processed total (kg)', 'vanregen-content'),
            'vanregen_sustainability_metal_recovery_percent' => __('Illustrative recovered-metal rate (%)', 'vanregen-content'),
            'vanregen_sustainability_co2e_avoided_per_kg' => __('Illustrative CO2e avoided per kg collected (kg/kg)', 'vanregen-content'),
            'vanregen_sustainability_it_metal_recovery_percent' => __('IT equipment recovered-metal rate (%)', 'vanregen-content'),
            'vanregen_sustainability_it_co2e_avoided_per_kg' => __('IT equipment CO2e avoided per kg (kg/kg)', 'vanregen-content'),
            'vanregen_sustainability_mobile_metal_recovery_percent' => __('Mobile-device recovered-metal rate (%)', 'vanregen-content'),
            'vanregen_sustainability_mobile_co2e_avoided_per_kg' => __('Mobile-device CO2e avoided per kg (kg/kg)', 'vanregen-content'),
            'vanregen_sustainability_energy_recovered_kwh_per_kg' => __('Energy recovered per kg (kWh/kg)', 'vanregen-content'),
            'vanregen_sustainability_landfill_diverted_percent' => __('Landfill diversion rate (%)', 'vanregen-content'),
            'vanregen_sustainability_water_saved_l_per_kg' => __('Water saved per kg (L/kg)', 'vanregen-content'),
            'vanregen_sustainability_scenario_conservative_multiplier' => __('Conservative scenario multiplier', 'vanregen-content'),
            'vanregen_sustainability_scenario_base_multiplier' => __('Illustrative scenario multiplier', 'vanregen-content'),
            'vanregen_sustainability_scenario_optimistic_multiplier' => __('Optimistic scenario multiplier', 'vanregen-content'),
            'vanregen_sustainability_factor_note' => __('Calculation assumptions and disclaimer', 'vanregen-content'),
        ),
        'social-impact' => array(
            'vanregen_social_impact_eyebrow' => __('Hero eyebrow', 'vanregen-content'),
            'vanregen_social_impact_hero_heading' => __('Hero heading', 'vanregen-content'),
            'vanregen_social_impact_hero_summary' => __('Hero summary', 'vanregen-content'),
            'vanregen_social_impact_heading' => __('Impact section heading', 'vanregen-content'),
            'vanregen_social_impact_explore_label' => __('Explore initiatives button label', 'vanregen-content'),
            'vanregen_social_impact_partner_label' => __('Become a partner button label', 'vanregen-content'),
        ),
        'projects' => array(
            'vanregen_projects_empty_heading' => __('Projects heading', 'vanregen-content'),
            'vanregen_projects_empty_description' => __('Projects description', 'vanregen-content'),
            'vanregen_projects_section_heading' => __('Projects section heading', 'vanregen-content'),
            'vanregen_projects_section_description' => __('Projects section description', 'vanregen-content'),
            'vanregen_projects_gallery_heading' => __('Gallery section heading', 'vanregen-content'),
            'vanregen_projects_gallery_description' => __('Gallery section description', 'vanregen-content'),
            'vanregen_projects_gallery_empty' => __('Gallery empty-state message', 'vanregen-content'),
        ),
        'contact' => array(
            'vanregen_contact_heading' => __('Contact heading', 'vanregen-content'),
            'vanregen_contact_description' => __('Contact description', 'vanregen-content'),
            'vanregen_contact_address' => __('Office address', 'vanregen-content'),
            'vanregen_contact_emails' => __('Contact email addresses (one per line)', 'vanregen-content'),
            'vanregen_contact_phones' => __('Contact phone numbers (one per line)', 'vanregen-content'),
            'vanregen_contact_privacy_note' => __('Privacy note', 'vanregen-content'),
        ),
        'contact-quote' => array(
            'vanregen_contact_heading' => __('Quote form heading', 'vanregen-content'),
            'vanregen_contact_description' => __('Quote form description', 'vanregen-content'),
            'vanregen_contact_address' => __('Office address', 'vanregen-content'),
            'vanregen_contact_emails' => __('Contact email addresses (one per line)', 'vanregen-content'),
            'vanregen_contact_phones' => __('Contact phone numbers (one per line)', 'vanregen-content'),
            'vanregen_contact_privacy_note' => __('Privacy note', 'vanregen-content'),
        ),
    );

    return array_merge($fields, $page_fields[$slug] ?? array());
}

function vanregen_can_edit_page_copy_meta($allowed, $meta_key, $post_id) {
    return current_user_can('edit_post', $post_id);
}

function vanregen_sanitize_service_products($value) {
    if (is_string($value)) {
        $value = preg_split('/\r\n|\r|\n/', $value);
    }
    if (!is_array($value)) {
        return array();
    }

    $products = array();
    foreach ($value as $product) {
        if (!is_string($product)) {
            continue;
        }
        $product = sanitize_text_field($product);
        if ($product !== '') {
            $products[$product] = $product;
        }
    }

    return array_values($products);
}

function vanregen_sanitize_seo_title($value) {
    $value = sanitize_text_field($value);
    return function_exists('mb_substr') ? mb_substr($value, 0, 70) : substr($value, 0, 70);
}

function vanregen_sanitize_seo_description($value) {
    $value = sanitize_text_field($value);
    return function_exists('mb_substr') ? mb_substr($value, 0, 160) : substr($value, 0, 160);
}

function vanregen_sanitize_seo_robots($value) {
    $allowed = array('', 'index,follow', 'noindex,follow', 'noindex,nofollow');
    $value = sanitize_text_field($value);
    return in_array($value, $allowed, true) ? $value : '';
}

function vanregen_sanitize_metal_recovery_percent($value) {
    if (!is_numeric($value)) {
        return '';
    }
    return number_format(min(100, max(0, (float) $value)), 2, '.', '');
}

function vanregen_sanitize_co2e_factor($value) {
    if (!is_numeric($value)) {
        return '';
    }
    return number_format(min(1000, max(0, (float) $value)), 3, '.', '');
}

function vanregen_sanitize_scenario_multiplier($value) {
    if (!is_numeric($value)) {
        return '';
    }
    return number_format(min(5, max(0, (float) $value)), 2, '.', '');
}

function vanregen_sanitize_processed_kg($value) {
    if ($value === '' || !is_numeric($value)) {
        return '';
    }
    return number_format(min(1000000000, max(0, (float) $value)), 3, '.', '');
}
function vanregen_sanitize_project_gallery($value) {
    if (is_string($value)) {
        $value = json_decode($value, true);
    }
    if (!is_array($value)) {
        return array();
    }

    $urls = array();
    foreach ($value as $url) {
        if (!is_string($url)) {
            continue;
        }
        $url = esc_url_raw($url);
        if ($url !== '') {
            $urls[] = $url;
        }
    }
    return array_values(array_unique($urls));
}

function vanregen_project_gallery_urls($urls) {
    $uploads = wp_upload_dir();
    $base_url = rtrim($uploads['baseurl'], '/');
    return array_map(function ($url) use ($base_url) {
        if (!is_string($url)) {
            return $url;
        }
        $parts = wp_parse_url($url);
        if (!is_array($parts) || !isset($parts['host'], $parts['path'])
            || strtolower($parts['host']) !== 'localhost'
            || !preg_match('~(?:^|/)wp-content/uploads/(.+)$~', $parts['path'], $match)) {
            return $url;
        }
        return $base_url . '/' . $match[1]
            . (isset($parts['query']) ? '?' . $parts['query'] : '')
            . (isset($parts['fragment']) ? '#' . $parts['fragment'] : '');
    }, $urls);
}

function vanregen_rest_project_gallery_urls($response) {
    $data = $response->get_data();
    if (isset($data['meta']['vanregen_project_gallery']) && is_array($data['meta']['vanregen_project_gallery'])) {
        $data['meta']['vanregen_project_gallery'] = vanregen_project_gallery_urls($data['meta']['vanregen_project_gallery']);
        $response->set_data($data);
    }
    return $response;
}
add_filter('rest_prepare_projects', 'vanregen_rest_project_gallery_urls');

function vanregen_sanitize_hero_gallery($value) {
    if (is_string($value)) {
        $value = json_decode($value, true);
    }
    if (!is_array($value)) {
        return array();
    }

    $items = array();
    foreach ($value as $item) {
        if (!is_array($item)) {
            continue;
        }
        $type = isset($item['type']) && in_array($item['type'], array('photo', 'video'), true) ? $item['type'] : null;
        $url = isset($item['url']) ? esc_url_raw($item['url']) : '';
        $alt = isset($item['alt']) ? sanitize_text_field($item['alt']) : '';

        if ($type && $url !== '') {
            $items[] = array(
                'type' => $type,
                'url' => $url,
                'alt' => $alt,
            );
        }
    }
    return array_values($items);
}

function vanregen_site_seo_defaults() {
    $home_id = (int) get_option('page_on_front');
    $contact = get_page_by_path('contact', OBJECT, 'page') ?: get_page_by_path('contact-quote', OBJECT, 'page');
    $home = $home_id ? get_post($home_id) : null;
    $site_name = $home ? trim((string) get_post_meta($home->ID, 'vanregen_global_brand_name', true)) : '';
    if ($site_name === '') {
        $site_name = get_bloginfo('name');
    }
    $emails = $contact ? preg_split('/\r\n|\r|\n/', (string) get_post_meta($contact->ID, 'vanregen_contact_emails', true)) : array();
    $phones = $contact ? preg_split('/\r\n|\r|\n/', (string) get_post_meta($contact->ID, 'vanregen_contact_phones', true)) : array();
    $description = $home ? get_post_meta($home->ID, 'vanregen_seo_description', true) : '';
    if (!$description && $home) {
        $description = get_post_meta($home->ID, 'vanregen_page_summary', true);
    }

    return array(
        'title_suffix' => $site_name,
        'site_name' => $site_name,
        'default_description' => $description,
        'default_social_image_url' => '',
        'default_social_image_alt' => '',
        'twitter_card' => 'summary_large_image',
        'twitter_site' => '',
        'social_profile_urls' => '',
        'linkedin_url' => '',
        'youtube_url' => '',
        'instagram_url' => '',
        'whatsapp_url' => 'https://wa.me/919975539109',
        'locale' => str_replace('-', '_', get_locale()),
        'default_robots' => 'index',
        'organization_name' => $site_name,
        'organization_legal_name' => $home ? get_post_meta($home->ID, 'vanregen_global_company_name', true) : get_bloginfo('name'),
        'organization_email' => trim((string) ($emails[0] ?? '')),
        'organization_phone' => trim((string) ($phones[0] ?? '')),
        'organization_address' => $contact ? get_post_meta($contact->ID, 'vanregen_contact_address', true) : '',
        'organization_locality' => 'Daund',
        'organization_region' => 'Maharashtra',
        'organization_postal_code' => '412219',
        'organization_country' => 'IN',
    );
}

function vanregen_get_site_seo_settings() {
    $settings = get_option('vanregen_seo_settings', array());
    return array_merge(vanregen_site_seo_defaults(), is_array($settings) ? $settings : array());
}

function vanregen_sanitize_site_seo_settings($input) {
    $input = is_array($input) ? $input : array();
    $defaults = vanregen_site_seo_defaults();
    $settings = array();
    foreach ($defaults as $key => $default) {
        $value = isset($input[$key]) && is_scalar($input[$key]) ? wp_unslash($input[$key]) : $default;
        if (in_array($key, array('default_social_image_url', 'linkedin_url', 'youtube_url', 'instagram_url', 'whatsapp_url'), true)) {
            $settings[$key] = esc_url_raw($value);
        } elseif ($key === 'default_description' || $key === 'organization_address' || $key === 'social_profile_urls') {
            $settings[$key] = sanitize_textarea_field($value);
        } else {
            $settings[$key] = sanitize_text_field($value);
        }
    }
    $settings['default_robots'] = in_array($settings['default_robots'], array('index', 'noindex'), true) ? $settings['default_robots'] : 'index';
    $settings['twitter_card'] = in_array($settings['twitter_card'], array('summary', 'summary_large_image'), true) ? $settings['twitter_card'] : 'summary_large_image';
    return $settings;
}

function vanregen_site_seo_fields() {
    return array(
        'title_suffix' => array('label' => __('Title suffix', 'vanregen-content'), 'type' => 'text', 'description' => __('Appended to generated page titles when no SEO title is set.', 'vanregen-content')),
        'site_name' => array('label' => __('Site name', 'vanregen-content'), 'type' => 'text'),
        'default_description' => array('label' => __('Default meta description', 'vanregen-content'), 'type' => 'textarea'),
        'default_social_image_url' => array('label' => __('Default social image', 'vanregen-content'), 'type' => 'image'),
        'default_social_image_alt' => array('label' => __('Default social image alt text', 'vanregen-content'), 'type' => 'text'),
        'twitter_card' => array('label' => __('Twitter card type', 'vanregen-content'), 'type' => 'select', 'options' => array('summary_large_image' => __('Large image', 'vanregen-content'), 'summary' => __('Summary', 'vanregen-content'))),
        'twitter_site' => array('label' => __('X / Twitter account', 'vanregen-content'), 'type' => 'text', 'description' => __('Use the account handle including @.', 'vanregen-content')),
        'social_profile_urls' => array('label' => __('Social profile URLs', 'vanregen-content'), 'type' => 'textarea', 'description' => __('One public profile URL per line for organization structured data.', 'vanregen-content')),
        'linkedin_url' => array('label' => __('LinkedIn URL', 'vanregen-content'), 'type' => 'url', 'description' => __('Displayed as a footer social icon.', 'vanregen-content')),
        'youtube_url' => array('label' => __('YouTube URL', 'vanregen-content'), 'type' => 'url', 'description' => __('Displayed as a footer social icon.', 'vanregen-content')),
        'instagram_url' => array('label' => __('Instagram URL', 'vanregen-content'), 'type' => 'url', 'description' => __('Displayed as a footer social icon.', 'vanregen-content')),
        'whatsapp_url' => array('label' => __('WhatsApp URL', 'vanregen-content'), 'type' => 'url', 'description' => __('Use a full wa.me link, including country code.', 'vanregen-content')),
        'locale' => array('label' => __('Content locale', 'vanregen-content'), 'type' => 'text', 'description' => __('Use a locale such as en_IN.', 'vanregen-content')),
        'default_robots' => array('label' => __('Default indexing', 'vanregen-content'), 'type' => 'select', 'options' => array('index' => __('Index pages', 'vanregen-content'), 'noindex' => __('Do not index pages', 'vanregen-content'))),
        'organization_name' => array('label' => __('Organization name', 'vanregen-content'), 'type' => 'text'),
        'organization_legal_name' => array('label' => __('Legal name', 'vanregen-content'), 'type' => 'text'),
        'organization_email' => array('label' => __('Organization email', 'vanregen-content'), 'type' => 'email'),
        'organization_phone' => array('label' => __('Organization phone', 'vanregen-content'), 'type' => 'text'),
        'organization_address' => array('label' => __('Street address', 'vanregen-content'), 'type' => 'textarea'),
        'organization_locality' => array('label' => __('City / locality', 'vanregen-content'), 'type' => 'text'),
        'organization_region' => array('label' => __('State / region', 'vanregen-content'), 'type' => 'text'),
        'organization_postal_code' => array('label' => __('Postal code', 'vanregen-content'), 'type' => 'text'),
        'organization_country' => array('label' => __('Country code', 'vanregen-content'), 'type' => 'text'),
    );
}

function vanregen_render_site_seo_field($args) {
    $settings = vanregen_get_site_seo_settings();
    $key = $args['key'];
    $type = $args['type'];
    $id = 'vanregen_seo_' . $key;
    $name = 'vanregen_seo_settings[' . $key . ']';
    $value = $settings[$key] ?? '';
    if ($type === 'textarea') {
        echo '<textarea class="large-text" rows="3" id="' . esc_attr($id) . '" name="' . esc_attr($name) . '">' . esc_textarea($value) . '</textarea>';
    } elseif ($type === 'select') {
        echo '<select id="' . esc_attr($id) . '" name="' . esc_attr($name) . '">';
        foreach ($args['options'] as $option => $label) {
            echo '<option value="' . esc_attr($option) . '" ' . selected($value, $option, false) . '>' . esc_html($label) . '</option>';
        }
        echo '</select>';
    } else {
        echo '<input class="regular-text" type="' . esc_attr($type === 'image' ? 'url' : $type) . '" id="' . esc_attr($id) . '" name="' . esc_attr($name) . '" value="' . esc_attr($value) . '">';
        if ($type === 'image') {
            echo ' <button type="button" class="button vanregen-select-media" data-target="' . esc_attr($id) . '" data-type="image" data-title="' . esc_attr__('Choose default social image', 'vanregen-content') . '" data-button="' . esc_attr__('Use this image', 'vanregen-content') . '">' . esc_html__('Choose image', 'vanregen-content') . '</button> <button type="button" class="button vanregen-clear-media" data-target="' . esc_attr($id) . '">' . esc_html__('Clear', 'vanregen-content') . '</button>';
        }
    }
    if (!empty($args['description'])) {
        echo '<p class="description">' . esc_html($args['description']) . '</p>';
    }
}

function vanregen_register_site_seo_settings() {
    register_setting('vanregen_seo_settings_group', 'vanregen_seo_settings', array('sanitize_callback' => 'vanregen_sanitize_site_seo_settings'));
    add_settings_section('vanregen_seo_sitewide', __('Site-wide SEO defaults', 'vanregen-content'), '__return_false', 'vanregen-seo');
    foreach (vanregen_site_seo_fields() as $key => $field) {
        add_settings_field($key, $field['label'], 'vanregen_render_site_seo_field', 'vanregen-seo', 'vanregen_seo_sitewide', array_merge($field, array('key' => $key)));
    }
}
add_action('admin_init', 'vanregen_register_site_seo_settings');

function vanregen_add_site_seo_settings_page() {
    add_options_page(__('Van Regen SEO', 'vanregen-content'), __('Van Regen SEO', 'vanregen-content'), 'manage_options', 'vanregen-seo', 'vanregen_render_site_seo_settings_page');
}
add_action('admin_menu', 'vanregen_add_site_seo_settings_page');

function vanregen_render_site_seo_settings_page() {
    if (!current_user_can('manage_options')) {
        return;
    }
    echo '<div class="wrap"><h1>' . esc_html__('Van Regen SEO', 'vanregen-content') . '</h1><p>' . esc_html__('Manage site-wide SEO defaults and Organization structured data. Item-specific fields are available in each content editor.', 'vanregen-content') . '</p><form method="post" action="options.php">';
    settings_fields('vanregen_seo_settings_group');
    do_settings_sections('vanregen-seo');
    submit_button();
    echo '</form></div>';
}

function vanregen_get_smtp_settings() {
    $defaults = array(
        'enabled' => false,
        'host' => 'smtp.gmail.com',
        'port' => 587,
        'encryption' => 'tls',
        'username' => 'info@vanregen.in',
        'password' => '',
        'from_email' => 'info@vanregen.in',
        'from_name' => 'Van Regen Private Limited',
        'notification_email' => 'info@vanregen.in',
    );
    $settings = get_option('vanregen_smtp_settings', array());
    $settings = wp_parse_args(is_array($settings) ? $settings : array(), $defaults);
    $settings['enabled'] = !empty($settings['enabled']);
    $settings['port'] = absint($settings['port']) ?: 587;
    if (!is_email($settings['notification_email'])) {
        $settings['notification_email'] = $defaults['notification_email'];
    }
    return $settings;
}

function vanregen_sanitize_smtp_settings($input) {
    $input = is_array($input) ? $input : array();
    $existing = vanregen_get_smtp_settings();
    $password = isset($input['password']) ? sanitize_text_field(wp_unslash($input['password'])) : '';
    $password = preg_replace('/\s+/', '', $password);
    $encryption = sanitize_key($input['encryption'] ?? 'tls');

    return array(
        'enabled' => !empty($input['enabled']),
        'host' => sanitize_text_field(wp_unslash($input['host'] ?? 'smtp.gmail.com')),
        'port' => absint($input['port'] ?? 587),
        'encryption' => in_array($encryption, array('tls', 'ssl', ''), true) ? $encryption : 'tls',
        'username' => sanitize_text_field(wp_unslash($input['username'] ?? '')),
        'password' => $password !== '' ? $password : $existing['password'],
        'from_email' => sanitize_email(wp_unslash($input['from_email'] ?? '')),
        'from_name' => sanitize_text_field(wp_unslash($input['from_name'] ?? 'Van Regen Private Limited')),
        'notification_email' => sanitize_email(wp_unslash($input['notification_email'] ?? 'info@vanregen.in')),
    );
}

function vanregen_smtp_configuration_error($settings = null) {
    $settings = is_array($settings) ? $settings : vanregen_get_smtp_settings();
    if (!$settings['enabled']) {
        return __('SMTP is disabled.', 'vanregen-content');
    }
    if ($settings['host'] === '' || !is_email($settings['username']) || !is_email($settings['from_email']) || !is_email($settings['notification_email'])) {
        return __('Complete the SMTP host, username, sender, and notification recipient.', 'vanregen-content');
    }
    if ($settings['password'] === '') {
        return __('Enter the SMTP account app password.', 'vanregen-content');
    }
    $normalized_password = preg_replace('/\s+/', '', (string) $settings['password']);
    if (stripos($settings['host'], 'smtp.gmail.com') !== false && !preg_match('/^[a-zA-Z]{16}$/', $normalized_password)) {
        return __('The Google app password is incomplete or invalid. Replace it with the 16-character app password generated by Google Account security settings.', 'vanregen-content');
    }
    return '';
}

function vanregen_register_smtp_settings() {
    register_setting('vanregen_smtp_settings_group', 'vanregen_smtp_settings', array(
        'type' => 'array',
        'sanitize_callback' => 'vanregen_sanitize_smtp_settings',
        'default' => vanregen_get_smtp_settings(),
    ));
}
add_action('admin_init', 'vanregen_register_smtp_settings');

function vanregen_add_smtp_settings_page() {
    add_options_page(
        __('Van Regen SMTP', 'vanregen-content'),
        __('Van Regen SMTP', 'vanregen-content'),
        'manage_options',
        'vanregen-smtp',
        'vanregen_render_smtp_settings_page'
    );
}
add_action('admin_menu', 'vanregen_add_smtp_settings_page');

function vanregen_render_smtp_settings_page() {
    if (!current_user_can('manage_options')) {
        return;
    }
    $settings = vanregen_get_smtp_settings();
    $configuration_error = vanregen_smtp_configuration_error($settings);
    echo '<div class="wrap"><h1>' . esc_html__('Van Regen SMTP', 'vanregen-content') . '</h1>';
    echo '<p>' . esc_html__('Configure Gmail SMTP for website inquiry notifications. Use a Google app password rather than your normal account password.', 'vanregen-content') . '</p>';
    if ($configuration_error !== '') {
        echo '<div class="notice notice-warning inline"><p><strong>' . esc_html__('Email delivery needs attention:', 'vanregen-content') . '</strong> ' . esc_html($configuration_error) . '</p></div>';
    }
    echo '<form method="post" action="options.php">';
    settings_fields('vanregen_smtp_settings_group');
    echo '<table class="form-table" role="presentation"><tbody>';
    echo '<tr><th scope="row">' . esc_html__('Enable SMTP', 'vanregen-content') . '</th><td><label><input type="checkbox" name="vanregen_smtp_settings[enabled]" value="1" ' . checked($settings['enabled'], true, false) . '> ' . esc_html__('Send WordPress email through SMTP', 'vanregen-content') . '</label></td></tr>';
    echo '<tr><th scope="row"><label for="vanregen_smtp_host">' . esc_html__('SMTP host', 'vanregen-content') . '</label></th><td><input class="regular-text" type="text" id="vanregen_smtp_host" name="vanregen_smtp_settings[host]" value="' . esc_attr($settings['host']) . '"></td></tr>';
    echo '<tr><th scope="row"><label for="vanregen_smtp_port">' . esc_html__('SMTP port', 'vanregen-content') . '</label></th><td><input class="small-text" type="number" min="1" max="65535" id="vanregen_smtp_port" name="vanregen_smtp_settings[port]" value="' . esc_attr($settings['port']) . '"></td></tr>';
    echo '<tr><th scope="row"><label for="vanregen_smtp_encryption">' . esc_html__('Encryption', 'vanregen-content') . '</label></th><td><select id="vanregen_smtp_encryption" name="vanregen_smtp_settings[encryption]"><option value="tls" ' . selected($settings['encryption'], 'tls', false) . '>TLS</option><option value="ssl" ' . selected($settings['encryption'], 'ssl', false) . '>SSL</option><option value="" ' . selected($settings['encryption'], '', false) . '>None</option></select></td></tr>';
    echo '<tr><th scope="row"><label for="vanregen_smtp_username">' . esc_html__('SMTP username', 'vanregen-content') . '</label></th><td><input class="regular-text" type="email" id="vanregen_smtp_username" name="vanregen_smtp_settings[username]" value="' . esc_attr($settings['username']) . '" autocomplete="username"></td></tr>';
    echo '<tr><th scope="row"><label for="vanregen_smtp_password">' . esc_html__('Google app password', 'vanregen-content') . '</label></th><td><input class="regular-text" type="password" id="vanregen_smtp_password" name="vanregen_smtp_settings[password]" value="" autocomplete="new-password"><p class="description">' . esc_html($settings['password'] !== '' ? 'A password is saved. Leave this blank to keep it.' : 'Generate this in Google Account > Security > 2-Step Verification > App passwords.', 'vanregen-content') . '</p></td></tr>';
    echo '<tr><th scope="row"><label for="vanregen_smtp_from_email">' . esc_html__('From email', 'vanregen-content') . '</label></th><td><input class="regular-text" type="email" id="vanregen_smtp_from_email" name="vanregen_smtp_settings[from_email]" value="' . esc_attr($settings['from_email']) . '"></td></tr>';
    echo '<tr><th scope="row"><label for="vanregen_smtp_from_name">' . esc_html__('From name', 'vanregen-content') . '</label></th><td><input class="regular-text" type="text" id="vanregen_smtp_from_name" name="vanregen_smtp_settings[from_name]" value="' . esc_attr($settings['from_name']) . '"></td></tr>';
    echo '<tr><th scope="row"><label for="vanregen_smtp_notification_email">' . esc_html__('Inquiry notification recipient', 'vanregen-content') . '</label></th><td><input class="regular-text" type="email" id="vanregen_smtp_notification_email" name="vanregen_smtp_settings[notification_email]" value="' . esc_attr($settings['notification_email']) . '"><p class="description">' . esc_html__('Contact inquiries are emailed here. Quote inquiries and their attachments are emailed to info@vanregen.in.', 'vanregen-content') . '</p></td></tr>';
    echo '</tbody></table>';
    submit_button();
    echo '</form>';
    echo '<hr><h2>' . esc_html__('Test email delivery', 'vanregen-content') . '</h2>';
    echo '<p>' . esc_html__('Send one test email to the inquiry notification recipient. This does not create an inquiry.', 'vanregen-content') . '</p>';
    echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
    echo '<input type="hidden" name="action" value="vanregen_test_smtp">';
    wp_nonce_field('vanregen_test_smtp', 'vanregen_test_smtp_nonce');
    echo '<p><button type="submit" class="button">' . esc_html__('Send test email', 'vanregen-content') . '</button></p>';
    echo '</form>';
    echo '</div>';
}

function vanregen_send_mail($recipient, $subject, $body, $reply_to = '', $attachments = array()) {
    $recipient = sanitize_email($recipient);
    if (!is_email($recipient)) {
        return array('sent' => false, 'error' => __('No valid notification recipient is configured.', 'vanregen-content'));
    }
    $configuration_error = vanregen_smtp_configuration_error();
    if ($configuration_error !== '') {
        return array('sent' => false, 'error' => $configuration_error);
    }

    $last_error = '';
    $capture_error = function ($error) use (&$last_error) {
        if (is_wp_error($error)) {
            $last_error = implode('; ', $error->get_error_messages());
        }
    };
    add_action('wp_mail_failed', $capture_error);
    $headers = array('Content-Type: text/plain; charset=UTF-8');
    if (is_email($reply_to)) {
        $headers[] = 'Reply-To: <' . $reply_to . '>';
    }
    $sent = wp_mail($recipient, $subject, $body, $headers, $attachments);
    remove_action('wp_mail_failed', $capture_error);

    return array(
        'sent' => (bool) $sent,
        'error' => $sent ? '' : ($last_error !== '' ? sanitize_text_field($last_error) : __('WordPress could not send the email.', 'vanregen-content')),
    );
}

function vanregen_test_smtp() {
    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('You do not have permission to test email delivery.', 'vanregen-content'));
    }
    check_admin_referer('vanregen_test_smtp', 'vanregen_test_smtp_nonce');

    $settings = vanregen_get_smtp_settings();
    $result = vanregen_send_mail(
        $settings['notification_email'],
        __('Van Regen SMTP test', 'vanregen-content'),
        sprintf(
            "This is a test of the Van Regen website inquiry email settings.\n\nRecipient: %s\nSite: %s",
            $settings['notification_email'],
            home_url('/')
        )
    );
    $redirect_url = add_query_arg(
        array('page' => 'vanregen-smtp', 'vanregen_smtp_test' => $result['sent'] ? 'sent' : 'failed'),
        admin_url('options-general.php')
    );
    if (!$result['sent']) {
        error_log('Van Regen SMTP test failed: ' . $result['error']);
    }
    wp_safe_redirect($redirect_url);
    exit;
}
add_action('admin_post_vanregen_test_smtp', 'vanregen_test_smtp');

function vanregen_show_smtp_test_notice() {
    $page = isset($_GET['page']) && is_string($_GET['page']) ? sanitize_key($_GET['page']) : '';
    $result = isset($_GET['vanregen_smtp_test']) && is_string($_GET['vanregen_smtp_test'])
        ? sanitize_key($_GET['vanregen_smtp_test'])
        : '';
    if ($page !== 'vanregen-smtp' || !in_array($result, array('sent', 'failed'), true)) {
        return;
    }

    $class = $result === 'sent' ? 'notice-success' : 'notice-error';
    $message = $result === 'sent'
        ? __('The test email was sent. Check the notification recipient inbox.', 'vanregen-content')
        : __('The test email failed. Confirm SMTP is enabled and the saved app password is valid, then check the PHP error log.', 'vanregen-content');
    echo '<div class="notice ' . esc_attr($class) . ' is-dismissible"><p>' . esc_html($message) . '</p></div>';
}
add_action('admin_notices', 'vanregen_show_smtp_test_notice');

function vanregen_configure_smtp($phpmailer) {
    $settings = vanregen_get_smtp_settings();
    if (!$settings['enabled'] || $settings['host'] === '' || $settings['username'] === '' || $settings['password'] === '') {
        return;
    }

    $phpmailer->isSMTP();
    $phpmailer->Host = $settings['host'];
    $phpmailer->Port = $settings['port'];
    $phpmailer->SMTPAuth = true;
    $phpmailer->Username = $settings['username'];
    $phpmailer->Password = preg_replace('/\s+/', '', (string) $settings['password']);
    $phpmailer->SMTPSecure = $settings['encryption'];
    $phpmailer->From = $settings['from_email'];
    $phpmailer->FromName = $settings['from_name'];
}
add_action('phpmailer_init', 'vanregen_configure_smtp');

function vanregen_smtp_from_email($email) {
    $settings = vanregen_get_smtp_settings();
    return $settings['enabled'] && is_email($settings['from_email']) ? $settings['from_email'] : $email;
}
add_filter('wp_mail_from', 'vanregen_smtp_from_email');

function vanregen_smtp_from_name($name) {
    $settings = vanregen_get_smtp_settings();
    return $settings['enabled'] && $settings['from_name'] !== '' ? $settings['from_name'] : $name;
}
add_filter('wp_mail_from_name', 'vanregen_smtp_from_name');

function vanregen_register_page_copy_meta() {
    $post_types = array('page', 'services', 'projects', 'post');
    foreach ($post_types as $post_type) {
        foreach (array(
            'vanregen_seo_title' => 'vanregen_sanitize_seo_title',
            'vanregen_seo_description' => 'vanregen_sanitize_seo_description',
            'vanregen_seo_canonical_url' => 'esc_url_raw',
            'vanregen_seo_social_title' => 'vanregen_sanitize_seo_title',
            'vanregen_seo_social_description' => 'vanregen_sanitize_seo_description',
            'vanregen_seo_social_image_url' => 'esc_url_raw',
            'vanregen_seo_social_image_alt' => 'sanitize_text_field',
            'vanregen_seo_robots' => 'vanregen_sanitize_seo_robots',
        ) as $key => $sanitize_callback) {
            register_post_meta($post_type, $key, array(
                'type' => 'string',
                'single' => true,
                'show_in_rest' => true,
                'default' => '',
                'sanitize_callback' => $sanitize_callback,
                'auth_callback' => 'vanregen_can_edit_page_copy_meta',
            ));
        }
        register_post_meta($post_type, 'vanregen_seo_sitemap_exclude', array(
            'type' => 'boolean',
            'single' => true,
            'show_in_rest' => true,
            'default' => false,
            'sanitize_callback' => 'rest_sanitize_boolean',
            'auth_callback' => 'vanregen_can_edit_page_copy_meta',
        ));
    }

    foreach ($post_types as $post_type) {
        foreach (array(
            'vanregen_page_hero_image_url' => 'esc_url_raw',
            'vanregen_page_hero_video_url' => 'esc_url_raw',
            'vanregen_page_hero_video_credit' => 'sanitize_text_field',
        ) as $key => $sanitize_callback) {
            register_post_meta($post_type, $key, array(
                'type' => 'string',
                'single' => true,
                'show_in_rest' => true,
                'default' => '',
                'sanitize_callback' => $sanitize_callback,
                'auth_callback' => 'vanregen_can_edit_page_copy_meta',
            ));
        }
    }

    register_post_meta('projects', 'vanregen_project_gallery', array(
        'type' => 'array',
        'single' => true,
        'show_in_rest' => array('schema' => array('type' => 'array', 'items' => array('type' => 'string'))),
        'default' => array(),
        'sanitize_callback' => 'vanregen_sanitize_project_gallery',
        'auth_callback' => 'vanregen_can_edit_page_copy_meta',
    ));

    register_post_meta('services', 'vanregen_service_products', array(
        'type' => 'array',
        'single' => true,
        'show_in_rest' => array('schema' => array('type' => 'array', 'items' => array('type' => 'string'))),
        'default' => array(),
        'sanitize_callback' => 'vanregen_sanitize_service_products',
        'auth_callback' => 'vanregen_can_edit_page_copy_meta',
    ));

    register_post_meta('services', 'vanregen_show_client_carousel', array(
        'type' => 'string',
        'single' => true,
        'show_in_rest' => true,
        'default' => '1',
        'sanitize_callback' => 'vanregen_sanitize_visibility',
        'auth_callback' => 'vanregen_can_edit_page_copy_meta',
    ));

    register_post_meta('page', 'vanregen_show_partner_carousel', array(
        'type' => 'string',
        'single' => true,
        'show_in_rest' => true,
        'default' => '1',
        'sanitize_callback' => 'vanregen_sanitize_visibility',
        'auth_callback' => 'vanregen_can_edit_page_copy_meta',
    ));

    register_post_meta('vr_network_logo', 'vanregen_network_type', array(
        'type' => 'string',
        'single' => true,
        'show_in_rest' => true,
        'default' => 'client',
        'sanitize_callback' => 'vanregen_sanitize_network_type',
        'auth_callback' => 'vanregen_can_edit_page_copy_meta',
    ));

    register_post_meta('vr_network_logo', 'vanregen_network_url', array(
        'type' => 'string',
        'single' => true,
        'show_in_rest' => true,
        'default' => '',
        'sanitize_callback' => 'esc_url_raw',
        'auth_callback' => 'vanregen_can_edit_page_copy_meta',
    ));

    register_post_meta('vr_network_logo', 'vanregen_network_service_ids', array(
        'type' => 'array',
        'single' => true,
        'show_in_rest' => array('schema' => array('type' => 'array', 'items' => array('type' => 'integer'))),
        'default' => array(),
        'sanitize_callback' => 'vanregen_sanitize_network_service_ids',
        'auth_callback' => 'vanregen_can_edit_page_copy_meta',
    ));

    register_post_meta('page', 'vanregen_projects_gallery', array(
        'type' => 'array',
        'single' => true,
        'show_in_rest' => array('schema' => array('type' => 'array', 'items' => array('type' => 'string'))),
        'default' => array(),
        'sanitize_callback' => 'vanregen_sanitize_project_gallery',
        'auth_callback' => 'vanregen_can_edit_page_copy_meta',
    ));

    register_post_meta('page', 'vanregen_impact_metrics', array(
        'type' => 'array',
        'single' => true,
        'show_in_rest' => array('schema' => array(
            'type' => 'array',
            'items' => array(
                'type' => 'object',
                'properties' => array(
                    'label' => array('type' => 'string'),
                    'value' => array('type' => 'string'),
                    'description' => array('type' => 'string'),
                    'icon' => array('type' => 'string'),
                ),
            ),
        )),
        'default' => array(),
        'sanitize_callback' => 'vanregen_sanitize_impact_metrics',
        'auth_callback' => 'vanregen_can_edit_page_copy_meta',
    ));

    register_post_meta('page', 'vanregen_hero_gallery', array(
        'type' => 'array',
        'single' => true,
        'show_in_rest' => array('schema' => array(
            'type' => 'array',
            'items' => array(
                'type' => 'object',
                'properties' => array(
                    'type' => array('type' => 'string', 'enum' => array('photo', 'video')),
                    'url' => array('type' => 'string', 'format' => 'uri'),
                    'alt' => array('type' => 'string'),
                ),
            ),
        )),
        'default' => array(),
        'sanitize_callback' => 'vanregen_sanitize_hero_gallery',
        'auth_callback' => 'vanregen_can_edit_page_copy_meta',
    ));

    foreach (vanregen_page_copy_defaults() as $key => $default) {
        if ($key === 'vanregen_seo_title' || $key === 'vanregen_seo_description') {
            continue;
        }
        register_post_meta('page', $key, array(
            'type' => 'string',
            'single' => true,
            'show_in_rest' => true,
            'default' => $default,
            'sanitize_callback' => $key === 'vanregen_sustainability_processed_kg'
                ? 'vanregen_sanitize_processed_kg'
                : (strpos($key, '_percent') !== false
                    ? 'vanregen_sanitize_metal_recovery_percent'
                    : (strpos($key, '_multiplier') !== false
                        ? 'vanregen_sanitize_scenario_multiplier'
                        : (strpos($key, '_per_kg') !== false
                            ? 'vanregen_sanitize_co2e_factor'
                            : (strpos($key, '_hero_video_url') !== false ? 'esc_url_raw' : 'sanitize_textarea_field')))),
            'auth_callback' => 'vanregen_can_edit_page_copy_meta',
        ));
    }
}
add_action('init', 'vanregen_register_page_copy_meta', 20);

function vanregen_seed_page_copy_meta() {
    $copy_meta_version = '19';
    if (get_option('vanregen_page_copy_meta_version') === $copy_meta_version) {
        return;
    }

    $summary_defaults = array(
        'home' => 'A thoughtful partner for material recovery, equipment retirement and industrial change.',
        'about-us' => 'Company background, leadership, and operating information.',
        'services' => 'Explore Van Regen services for electronic waste, secure IT asset retirement, and EPR documentation. Each project is scoped to the materials and requirements confirmed with the team.',
        'e-waste-recycling' => 'Discuss end-of-life electronics, business equipment, data-handling needs, and relevant downstream processes.',
        'battery-recycling' => 'Discuss end-of-life battery materials, handling requirements, and project-specific logistics.',
        'industrial-demolition-dismantling' => 'Discuss equipment or facility decommissioning needs with the team.',
        'port-crane-dismantling' => 'Discuss port crane dismantling requirements with the team.',
        'sustainability' => 'Environmental outcomes depend on project-specific measurement and verification.',
        'projects' => 'Project stories are added after scope, client permissions, measures, and outcomes have been approved.',
        'contact' => 'Reach the Van Regen team for general questions, partnerships, and other inquiries.',
        'contact-quote' => 'Choose one or more services, products, and quantities, then share your contact details.',
    );

    $defaults = vanregen_page_copy_defaults();
    $quote_defaults = array(
        'vanregen_contact_heading' => 'Tell us which services and products you need.',
        'vanregen_contact_description' => 'Choose the services, products and quantities for your quote, then share your contact details.',
        'vanregen_page_summary' => $summary_defaults['contact-quote'],
    );
    $legacy_quote_copy = array(
        'vanregen_page_summary' => 'Contact Van Regen Private Limited in Patas, Pune about enterprise e-waste and ITAD services.',
        'vanregen_contact_heading' => "Let's talk about your e-waste and ITAD requirements.",
        'vanregen_contact_description' => 'Contact our team directly or send an inquiry. We will follow up about your enterprise recycling and IT asset needs.',
    );
    foreach (get_pages(array('post_status' => 'publish')) as $page) {
        $summary = $summary_defaults[$page->post_name] ?? '';
        foreach (vanregen_page_copy_fields($page->post_name) as $key => $label) {
            $value = $page->post_name === 'contact-quote' && isset($quote_defaults[$key])
                ? $quote_defaults[$key]
                : ($key === 'vanregen_page_summary' ? $summary : ($defaults[$key] ?? ''));
            $existing_value = trim((string) get_post_meta($page->ID, $key, true));
            $is_legacy_quote_value = $page->post_name === 'contact-quote'
                && isset($legacy_quote_copy[$key])
                && $existing_value === $legacy_quote_copy[$key];
            if ($value !== '' && ($existing_value === '' || $is_legacy_quote_value)) {
                update_post_meta($page->ID, $key, $value);
            }
        }
    }

    if (get_option('vanregen_contact_address_pdf_migration') !== '1') {
        $contact_page = get_page_by_path('contact-quote', OBJECT, 'page');
        if ($contact_page) {
            update_post_meta($contact_page->ID, 'vanregen_contact_address', $defaults['vanregen_contact_address']);
            update_option('vanregen_contact_address_pdf_migration', '1', false);
        }
    }

    update_option('vanregen_page_copy_meta_version', $copy_meta_version, false);
}
add_action('init', 'vanregen_seed_page_copy_meta', 20);

function vanregen_migrate_home_hero_copy() {
    if (get_option('vanregen_home_hero_copy_migration') === '3') {
        return;
    }

    $front_page_id = (int) get_option('page_on_front');
    if (!$front_page_id) {
        return;
    }

    $defaults = vanregen_page_copy_defaults();
    foreach (array(
        'vanregen_home_hero_eyebrow',
        'vanregen_home_hero_heading',
        'vanregen_home_hero_tagline',
        'vanregen_home_hero_summary',
        'vanregen_home_primary_link',
    ) as $key) {
        $existing_value = (string) get_post_meta($front_page_id, $key, true);
        if ($existing_value === '' || in_array($existing_value, array(
            'BUILDING A SUSTAINABLE DIGITAL FUTURE',
            'NOT THE END.',
            'A NEW BEGINNING.',
            'Transforming electronic waste into valuable resources through responsible recycling, secure disposal, and sustainable technology solutions.',
            'Give Your E-Waste a',
            'Second Life.',
            'Explore Our Services',
        ), true)) {
            update_post_meta($front_page_id, $key, $defaults[$key]);
        }
    }

    update_post_meta($front_page_id, 'vanregen_home_intro_heading', "A focused partner\nfor enterprise e-waste");
    update_post_meta($front_page_id, 'vanregen_home_intro_body', 'Van ReGen Private Limited provides secure IT asset disposition and regulated e-waste processing supported by asset reconciliation, controlled handling, data sanitisation or destruction, material recovery, and documented closure.');
    update_post_meta($front_page_id, 'vanregen_home_services_heading', "Services built around\nasset accountability");
    update_post_meta($front_page_id, 'vanregen_home_impact_heading', "Measured capacity.\nAccountable operations.");
    update_post_meta($front_page_id, 'vanregen_home_impact_body', 'The corporate profile reports 20,000 MT approved annual e-waste recycling capacity, an 80,000 sq ft Patas facility footprint, and 12+ years of combined leadership and operating experience.');
    update_post_meta($front_page_id, 'vanregen_home_impact_link', 'About Van Regen');
    update_post_meta($front_page_id, 'vanregen_global_footer_statement', "Responsible resource recovery.\nEnterprise confidence.");
    update_post_meta($front_page_id, 'vanregen_global_brand_tagline', 'RESPONSIBLE RESOURCE RECOVERY');
    update_post_meta($front_page_id, 'vanregen_global_topline_descriptor', 'E-WASTE RECYCLING / IT ASSET DISPOSITION');
    update_post_meta($front_page_id, 'vanregen_home_intro_eyebrow', '01 / COMPANY INTRODUCTION');
    update_post_meta($front_page_id, 'vanregen_home_services_eyebrow', '02 / SOLUTIONS');
    update_post_meta($front_page_id, 'vanregen_home_services_link', 'View all services');
    update_post_meta($front_page_id, 'vanregen_home_project_eyebrow', 'FACILITY & OPERATIONS');
    update_post_meta($front_page_id, 'vanregen_home_project_heading', "Accountable handling.\nDocumented closure.");
    update_post_meta($front_page_id, 'vanregen_home_project_link', 'View projects');
    update_post_meta($front_page_id, 'vanregen_home_cta_eyebrow', 'GET IN TOUCH');
    update_post_meta($front_page_id, 'vanregen_home_cta_heading', 'Plan the next step for your assets.');
    update_post_meta($front_page_id, 'vanregen_home_cta_button', 'Request a quote');
    update_option('vanregen_home_hero_copy_migration', '3', false);
}
add_action('init', 'vanregen_migrate_home_hero_copy', 22);

function vanregen_migrate_sustainability_calculator_copy() {
    if (get_option('vanregen_sustainability_calculator_copy_migration') === '3') {
        return;
    }

    $page = get_page_by_path('sustainability', OBJECT, 'page');
    if (!$page) {
        return;
    }

    $old_description = 'This estimate is not an emissions calculation or a promise of planting, recycling outcomes, or carbon credits.';
    $description = get_post_meta($page->ID, 'vanregen_sustainability_description', true);
    if ($description === $old_description) {
        update_post_meta($page->ID, 'vanregen_sustainability_description', vanregen_page_copy_defaults()['vanregen_sustainability_description']);
    }

    $old_factor_note = 'Illustrative assumptions only. Replace these factors with verified, project-specific data before making environmental claims.';
    if (get_post_meta($page->ID, 'vanregen_sustainability_factor_note', true) === $old_factor_note) {
        update_post_meta($page->ID, 'vanregen_sustainability_factor_note', vanregen_page_copy_defaults()['vanregen_sustainability_factor_note']);
    }

    update_option('vanregen_sustainability_calculator_copy_migration', '3', false);
}
add_action('init', 'vanregen_migrate_sustainability_calculator_copy', 22);

function vanregen_migrate_hero_media_meta() {
    if (get_option('vanregen_hero_media_migration') === '1') {
        return;
    }

    $legacy_fields = array(
        'vanregen_home_hero_video_url' => 'vanregen_page_hero_video_url',
        'vanregen_home_hero_video_credit' => 'vanregen_page_hero_video_credit',
        'vanregen_services_hero_video_url' => 'vanregen_page_hero_video_url',
        'vanregen_services_hero_video_credit' => 'vanregen_page_hero_video_credit',
        'vanregen_service_hero_video_url' => 'vanregen_page_hero_video_url',
        'vanregen_service_hero_video_credit' => 'vanregen_page_hero_video_credit',
    );
    $records = array();
    $front_page_id = (int) get_option('page_on_front');
    if ($front_page_id) {
        $records[] = $front_page_id;
    }
    $services_page = get_page_by_path('services', OBJECT, 'page');
    if ($services_page) {
        $records[] = $services_page->ID;
    }
    foreach (get_posts(array('post_type' => array('services', 'projects'), 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids')) as $record_id) {
        $records[] = $record_id;
    }

    foreach (array_unique($records) as $record_id) {
        foreach ($legacy_fields as $legacy_key => $new_key) {
            $legacy_value = get_post_meta($record_id, $legacy_key, true);
            if ($legacy_value !== '') {
                if (get_post_meta($record_id, $new_key, true) === '') {
                    update_post_meta($record_id, $new_key, $legacy_value);
                }
                delete_post_meta($record_id, $legacy_key);
            }
        }
    }

    update_option('vanregen_hero_media_migration', '1', false);
}
add_action('init', 'vanregen_migrate_hero_media_meta', 21);

function vanregen_add_page_copy_meta_box($post) {
    add_meta_box(
        'vanregen-page-copy',
        in_array($post->post_name, array('contact-quote', 'request-a-pickup'), true)
            ? __('Pickup / Quote Page Content', 'vanregen-content')
            : __('Van Regen Frontend Copy', 'vanregen-content'),
        'vanregen_render_page_copy_meta_box',
        'page',
        'normal',
        'high'
    );
}
add_action('add_meta_boxes_page', 'vanregen_add_page_copy_meta_box');

function vanregen_render_page_copy_meta_box($post) {
    wp_nonce_field('vanregen_save_page_copy', 'vanregen_page_copy_nonce');
    if (in_array($post->post_name, array('contact-quote', 'request-a-pickup'), true)) {
        echo '<p class="description">' . esc_html__('The page title, page content, and hero summary appear on the public quote page. The form heading, description, contact details, and privacy note below map directly to the form. Service and product choices are managed on each Service under Quote Product Options. Form fields and submission behavior are provided by the theme; submissions appear under Website Inquiries.', 'vanregen-content') . '</p>';
        echo '<p><a href="' . esc_url(get_permalink($post)) . '" target="_blank" rel="noopener noreferrer">' . esc_html__('Preview the public quote page', 'vanregen-content') . '</a></p>';
    }
    foreach (vanregen_page_copy_fields($post->post_name) as $key => $label) {
        $value = get_post_meta($post->ID, $key, true);
        $is_video_url = strpos($key, '_hero_video_url') !== false;
        $is_numeric_field = $key === 'vanregen_sustainability_processed_kg' || strpos($key, '_percent') !== false || strpos($key, '_per_kg') !== false || strpos($key, '_multiplier') !== false;
        $is_long_copy = strpos($key, '_body') !== false || strpos($key, '_description') !== false || strpos($key, '_notice') !== false || strpos($key, '_heading') !== false || strpos($key, '_address') !== false || strpos($key, '_emails') !== false || strpos($key, '_phones') !== false || strpos($key, '_factor_note') !== false;
        echo '<p><label for="' . esc_attr($key) . '"><strong>' . esc_html($label) . '</strong></label><br>';
        if ($is_numeric_field) {
            $max = $key === 'vanregen_sustainability_processed_kg' ? '1000000000' : (strpos($key, '_percent') !== false ? '100' : (strpos($key, '_multiplier') !== false ? '5' : '1000'));
            $step = $key === 'vanregen_sustainability_processed_kg' ? '1' : (strpos($key, '_multiplier') !== false ? '0.05' : (strpos($key, '_percent') !== false ? '0.1' : '0.001'));
            echo '<input class="widefat" type="number" min="0" max="' . esc_attr($max) . '" step="' . esc_attr($step) . '" id="' . esc_attr($key) . '" name="vanregen_page_copy[' . esc_attr($key) . ']" value="' . esc_attr($value) . '">';
        } elseif ($is_video_url) {
            echo '<input class="widefat" type="url" id="' . esc_attr($key) . '" name="vanregen_page_copy[' . esc_attr($key) . ']" value="' . esc_attr($value) . '">';
        } elseif ($is_long_copy) {
            echo '<textarea class="widefat" rows="3" id="' . esc_attr($key) . '" name="vanregen_page_copy[' . esc_attr($key) . ']">' . esc_textarea($value) . '</textarea>';
        } else {
            echo '<input class="widefat" type="text" id="' . esc_attr($key) . '" name="vanregen_page_copy[' . esc_attr($key) . ']" value="' . esc_attr($value) . '">';
        }
        echo '</p>';
    }
}

function vanregen_save_page_copy_meta($post_id) {
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    if (!isset($_POST['vanregen_page_copy_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['vanregen_page_copy_nonce'])), 'vanregen_save_page_copy')) {
        return;
    }
    if (!current_user_can('edit_post', $post_id) || get_post_type($post_id) !== 'page') {
        return;
    }

    $submitted = isset($_POST['vanregen_page_copy']) && is_array($_POST['vanregen_page_copy'])
        ? wp_unslash($_POST['vanregen_page_copy'])
        : array();
    foreach (vanregen_page_copy_fields(get_post_field('post_name', $post_id)) as $key => $label) {
        if (array_key_exists($key, $submitted)) {
            if ($key === 'vanregen_sustainability_processed_kg') {
                $value = vanregen_sanitize_processed_kg($submitted[$key]);
            } elseif (strpos($key, '_percent') !== false) {
                $value = vanregen_sanitize_metal_recovery_percent($submitted[$key]);
            } elseif (strpos($key, '_multiplier') !== false) {
                $value = vanregen_sanitize_scenario_multiplier($submitted[$key]);
            } elseif (strpos($key, '_per_kg') !== false) {
                $value = vanregen_sanitize_co2e_factor($submitted[$key]);
            } else {
                $value = strpos($key, '_hero_video_url') !== false
                    ? esc_url_raw($submitted[$key])
                    : sanitize_textarea_field($submitted[$key]);
            }
            update_post_meta($post_id, $key, $value);
        }
    }
}
add_action('save_post_page', 'vanregen_save_page_copy_meta');

function vanregen_add_service_products_meta_box() {
    add_meta_box(
        'vanregen-service-products',
        __('Quote Product Options', 'vanregen-content'),
        'vanregen_render_service_products_meta_box',
        'services',
        'normal',
        'high'
    );
}
add_action('add_meta_boxes_services', 'vanregen_add_service_products_meta_box');

function vanregen_render_service_products_meta_box($post) {
    $products = get_post_meta($post->ID, 'vanregen_service_products', true);
    if (!is_array($products)) {
        $products = array();
    }
    if (!$products) {
        $products = array('');
    }

    wp_nonce_field('vanregen_save_service_products', 'vanregen_service_products_nonce');
    $show_client_carousel = get_post_meta($post->ID, 'vanregen_show_client_carousel', true);
    $show_client_carousel = $show_client_carousel === '' || vanregen_sanitize_visibility($show_client_carousel) === '1';
    echo '<p><label><input type="checkbox" name="vanregen_show_client_carousel" value="1"' . checked($show_client_carousel, true, false) . '> ' . esc_html__('Show assigned client logos on this service page', 'vanregen-content') . '</label></p>';
    echo '<p>' . esc_html__('Add the products or assets customers can select for this service. The order here is the order shown in the quote form.', 'vanregen-content') . '</p>';
    echo '<div id="vanregen-service-products-list">';
    foreach ($products as $index => $product) {
        $input_id = 'vanregen_service_product_' . $post->ID . '_' . $index;
        echo '<div class="vanregen-service-product-row" style="margin-bottom:8px">';
        echo '<label class="screen-reader-text" for="' . esc_attr($input_id) . '">' . esc_html(sprintf(__('Product or asset option %d', 'vanregen-content'), $index + 1)) . '</label>';
        echo '<input class="regular-text" type="text" id="' . esc_attr($input_id) . '" name="vanregen_service_products[]" value="' . esc_attr($product) . '" placeholder="' . esc_attr__('Enter a product or asset', 'vanregen-content') . '"> ';
        echo '<button type="button" class="button-link-delete vanregen-remove-service-product">' . esc_html__('Remove', 'vanregen-content') . '</button>';
        echo '</div>';
    }
    echo '</div>';
    echo '<input type="hidden" name="vanregen_service_products[]" value="">';
    echo '<p><button type="button" class="button" id="vanregen-add-service-product">' . esc_html__('Add product or asset', 'vanregen-content') . '</button></p>';
}

function vanregen_enqueue_service_products_editor_script($hook_suffix) {
    if (!in_array($hook_suffix, array('post.php', 'post-new.php'), true)) {
        return;
    }
    $screen = get_current_screen();
    if (!$screen || $screen->post_type !== 'services') {
        return;
    }

    wp_enqueue_script('jquery');
    $labels = wp_json_encode(array(
        'option' => __('Product or asset option', 'vanregen-content'),
        'placeholder' => __('Enter a product or asset', 'vanregen-content'),
        'remove' => __('Remove', 'vanregen-content'),
    ));
    $script = 'jQuery(function($){'
        . 'var list=$("#vanregen-service-products-list");'
        . 'if(!list.length){return;}'
        . 'var labels=' . $labels . ';'
        . 'var nextIndex=list.children().length;'
        . '$("#vanregen-add-service-product").on("click",function(){'
        . 'var index=nextIndex++;'
        . 'var id="vanregen_service_product_new_"+index;'
        . 'var row=$("<div>",{class:"vanregen-service-product-row",style:"margin-bottom:8px"});'
        . 'row.append($("<label>",{class:"screen-reader-text",for:id}).text(labels.option+" "+(index+1)));'
        . 'row.append($("<input>",{class:"regular-text",type:"text",id:id,name:"vanregen_service_products[]",placeholder:labels.placeholder}));'
        . 'row.append(" ").append($("<button>",{type:"button",class:"button-link-delete vanregen-remove-service-product"}).text(labels.remove));'
        . 'list.append(row);'
        . '});'
        . 'list.on("click",".vanregen-remove-service-product",function(){$(this).closest(".vanregen-service-product-row").remove();});'
        . '});';
    wp_add_inline_script('jquery', $script, 'after');
}
add_action('admin_enqueue_scripts', 'vanregen_enqueue_service_products_editor_script');

function vanregen_save_service_products_meta($post_id) {
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    if (!isset($_POST['vanregen_service_products_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['vanregen_service_products_nonce'])), 'vanregen_save_service_products')) {
        return;
    }
    if (!current_user_can('edit_post', $post_id) || get_post_type($post_id) !== 'services') {
        return;
    }
    $products = isset($_POST['vanregen_service_products'])
        ? vanregen_sanitize_service_products(wp_unslash($_POST['vanregen_service_products']))
        : array();
    update_post_meta($post_id, 'vanregen_service_products', $products);
    update_post_meta(
        $post_id,
        'vanregen_show_client_carousel',
        isset($_POST['vanregen_show_client_carousel']) ? '1' : '0'
    );
}
add_action('save_post_services', 'vanregen_save_service_products_meta');

function vanregen_add_hero_media_meta_box() {
    foreach (array('page', 'services', 'projects', 'post') as $post_type) {
        add_meta_box('vanregen-hero-media', __('Hero Media', 'vanregen-content'), 'vanregen_render_hero_media_meta_box', $post_type, 'normal', 'high');
    }
}
add_action('add_meta_boxes', 'vanregen_add_hero_media_meta_box');

function vanregen_enqueue_hero_media_picker($hook_suffix) {
    if (!in_array($hook_suffix, array('post.php', 'post-new.php'), true)) {
        return;
    }

    $screen = get_current_screen();
    $is_seo_settings_page = $screen && $screen->id === 'settings_page_vanregen-seo';
    if (!$screen || (!$is_seo_settings_page && !in_array($screen->post_type, array('page', 'services', 'projects', 'post'), true))) {
        return;
    }

    wp_enqueue_media();
    wp_add_inline_script('media-editor', <<<'JS'
jQuery(function ($) {
    $(document).on('click', '.vanregen-select-media', function (event) {
        event.preventDefault();
        const button = $(this);
        const frame = wp.media({
            title: button.data('title'),
            library: { type: button.data('type') },
            button: { text: button.data('button') },
            multiple: false,
        });
        frame.on('select', function () {
            const attachment = frame.state().get('selection').first().toJSON();
            $('#' + button.data('target')).val(attachment.url).trigger('change');
        });
        frame.open();
    });
    $(document).on('click', '.vanregen-clear-media', function (event) {
        event.preventDefault();
        $('#' + $(this).data('target')).val('').trigger('change');
    });
    $(document).on('click', '.vanregen-select-project-gallery', function (event) {
        event.preventDefault();
        const button = $(this);
        const input = $('#' + button.data('target'));
        const preview = $('#' + button.data('preview'));
        const frame = wp.media({
            title: button.data('title'),
            library: { type: 'image' },
            button: { text: button.data('button') },
            multiple: true,
        });
        frame.on('select', function () {
            let existing = [];
            try { existing = JSON.parse(input.val() || '[]'); } catch {}
            const selected = frame.state().get('selection').toJSON().map(function (attachment) { return attachment.url; });
            const photos = Array.from(new Set(existing.concat(selected)));
            input.val(JSON.stringify(photos));
            preview.empty();
            photos.forEach(function (url, index) {
                $('<img>').attr({ src: url, alt: 'Project photo ' + (index + 1) }).appendTo(preview);
            });
        });
        frame.open();
    });
    $(document).on('click', '.vanregen-clear-project-gallery', function (event) {
        event.preventDefault();
        $('#' + $(this).data('target')).val('[]');
        $('#' + $(this).data('preview')).empty();
    });
    $(document).on('click', '.vanregen-add-gallery-photo', function (event) {
        event.preventDefault();
        const button = $(this);
        const targetId = button.data('target');
        const previewId = button.data('preview');
        
        if (!targetId || !previewId) {
            console.error('Missing data attributes for photo upload button');
            return;
        }
        
        const input = $('#' + targetId);
        const preview = $('#' + previewId);
        
        if (input.length === 0 || preview.length === 0) {
            console.error('Could not find input or preview elements', { targetId, previewId });
            return;
        }
        
        const frame = wp.media({
            title: button.data('title'),
            library: { type: 'image' },
            button: { text: button.data('button') },
            multiple: true,
        });
        frame.on('select', function () {
            let existing = [];
            try { 
                existing = JSON.parse(input.val() || '[]'); 
            } catch (e) {
                console.error('Error parsing existing gallery data:', e);
                existing = [];
            }
            
            if (!Array.isArray(existing)) {
                existing = [];
            }
            
            const selected = frame.state().get('selection').toJSON().map(function (attachment) {
                return { type: 'photo', url: attachment.url, alt: attachment.alt || '' };
            });
            const items = existing.concat(selected);
            input.val(JSON.stringify(items));
            vanregen_update_hero_gallery_preview(preview, items);
            
            // Trigger change event for form detection
            input.trigger('change');
        });
        frame.open();
    });
    $(document).on('click', '.vanregen-add-gallery-video-file', function (event) {
        event.preventDefault();
        const button = $(this);
        const targetId = button.data('target');
        const previewId = button.data('preview');
        if (!targetId || !previewId) return;

        const input = $('#' + targetId);
        const preview = $('#' + previewId);
        if (input.length === 0 || preview.length === 0) return;

        const frame = wp.media({
            title: button.data('title'),
            library: { type: 'video' },
            button: { text: button.data('button') },
            multiple: true,
        });
        frame.on('select', function () {
            let existing = [];
            try {
                existing = JSON.parse(input.val() || '[]');
            } catch (e) {
                existing = [];
            }
            if (!Array.isArray(existing)) existing = [];

            const selected = frame.state().get('selection').toJSON().map(function (attachment) {
                return { type: 'video', url: attachment.url, alt: attachment.title || '' };
            });
            const items = existing.concat(selected);
            input.val(JSON.stringify(items));
            vanregen_update_hero_gallery_preview(preview, items);
            input.trigger('change');
        });
        frame.open();
    });
    $(document).on('click', '.vanregen-add-gallery-video', function (event) {
        event.preventDefault();
        const button = $(this);
        const targetId = button.data('target');
        const previewId = button.data('preview');
        
        if (!targetId || !previewId) {
            console.error('Missing data attributes for video upload button');
            return;
        }
        
        const input = $('#' + targetId);
        const preview = $('#' + previewId);
        
        if (input.length === 0 || preview.length === 0) {
            console.error('Could not find input or preview elements', { targetId, previewId });
            return;
        }
        
        const videoUrl = prompt('Enter video URL (YouTube, Vimeo, or direct MP4):');
        if (videoUrl && videoUrl.trim()) {
            let existing = [];
            try { 
                existing = JSON.parse(input.val() || '[]'); 
            } catch (e) {
                console.error('Error parsing existing gallery data:', e);
                existing = [];
            }
            
            if (!Array.isArray(existing)) {
                existing = [];
            }
            const urls = videoUrl.split(/[\n,]+/).map(function (url) { return url.trim(); }).filter(Boolean);
            urls.forEach(function (url) {
                existing.push({ type: 'video', url: url, alt: '' });
            });
            input.val(JSON.stringify(existing));
            vanregen_update_hero_gallery_preview(preview, existing);
            
            // Trigger change event for form detection
            input.trigger('change');
        }
    });
    $(document).on('click', '.vanregen-remove-gallery-item', function (event) {
        event.preventDefault();
        const button = $(this);
        const container = button.closest('.vanregen-gallery-item');
        const preview = container.parent();
        const indexToRemove = parseInt(button.data('index'), 10);
        const input = preview.siblings('input[type="hidden"]');
        
        if (input.length === 0) {
            console.error('Could not find input element');
            return;
        }
        
        let items = [];
        try { 
            items = JSON.parse(input.val() || '[]'); 
        } catch (e) {
            console.error('Error parsing gallery data:', e);
            return;
        }
        
        if (!Array.isArray(items)) {
            items = [];
        }
        
        items.splice(indexToRemove, 1);
        input.val(JSON.stringify(items));
        vanregen_update_hero_gallery_preview(preview, items);
        input.trigger('change');
    });
    $(document).on('click', '.vanregen-clear-social-impact-gallery', function (event) {
        event.preventDefault();
        const button = $(this);
        const targetId = button.data('target');
        const previewId = button.data('preview');
        
        if (!targetId || !previewId) {
            console.error('Missing data attributes for clear button');
            return;
        }
        
        const input = $('#' + targetId);
        const preview = $('#' + previewId);
        
        if (input.length === 0 || preview.length === 0) {
            console.error('Could not find input or preview elements', { targetId, previewId });
            return;
        }
        
        input.val('[]');
        preview.empty();
        input.trigger('change');
    });
    function vanregen_update_hero_gallery_preview(preview, items) {
        preview.empty();
        items.forEach(function (item, index) {
            if (item.type === 'photo') {
                const container = $('<div>')
                    .addClass('vanregen-gallery-item')
                    .attr({ 'data-index': index })
                    .css({ display: 'inline-block', position: 'relative', margin: '8px' });
                $('<img>').attr({ src: item.url, alt: item.alt }).css({ maxWidth: '150px', maxHeight: '150px', borderRadius: '4px' }).appendTo(container);
                $('<button>').attr({ type: 'button', 'data-index': index }).addClass('button button-small vanregen-remove-gallery-item').text('×').css({ position: 'absolute', top: 0, right: 0, padding: '2px 6px', fontSize: '11px' }).appendTo(container);
                container.appendTo(preview);
            } else if (item.type === 'video') {
                const container = $('<div>')
                    .addClass('vanregen-gallery-item')
                    .attr({ 'data-index': index })
                    .css({ display: 'inline-block', position: 'relative', margin: '8px' });
                $('<span>').text('▶ Video').css({ display: 'inline-block', width: '150px', height: '150px', background: '#666', borderRadius: '4px', textAlign: 'center', lineHeight: '150px', color: '#fff', fontSize: '12px' }).appendTo(container);
                $('<button>').attr({ type: 'button', 'data-index': index }).addClass('button button-small vanregen-remove-gallery-item').text('×').css({ position: 'absolute', top: 0, right: 0, padding: '2px 6px', fontSize: '11px' }).appendTo(container);
                container.appendTo(preview);
            }
        });
    }
});
JS
    );
}
add_action('admin_enqueue_scripts', 'vanregen_enqueue_hero_media_picker');

function vanregen_render_hero_media_meta_box($post) {
    wp_nonce_field('vanregen_save_hero_media', 'vanregen_hero_media_nonce');
    $image_url = get_post_meta($post->ID, 'vanregen_page_hero_image_url', true);
    $video_url = get_post_meta($post->ID, 'vanregen_page_hero_video_url', true);
    $video_credit = get_post_meta($post->ID, 'vanregen_page_hero_video_credit', true);
    if ((int) get_option('page_on_front') === (int) $post->ID) {
        echo '<p class="description">' . esc_html__('The home hero uses a motion graphic instead of the media saved here. These settings remain stored.', 'vanregen-content') . '</p>';
    } else {
        echo '<p class="description">' . esc_html__('Choose media for this item only. Select an existing file or upload a new one from the Media Library.', 'vanregen-content') . '</p>';
    }
    echo '<p><label for="vanregen_page_hero_image_url"><strong>' . esc_html__('Hero image', 'vanregen-content') . '</strong></label><br><input class="widefat" type="url" id="vanregen_page_hero_image_url" name="vanregen_page_hero_image_url" value="' . esc_attr($image_url) . '"> <button type="button" class="button vanregen-select-media" data-target="vanregen_page_hero_image_url" data-type="image" data-title="' . esc_attr__('Choose hero image', 'vanregen-content') . '" data-button="' . esc_attr__('Use this image', 'vanregen-content') . '">' . esc_html__('Choose image', 'vanregen-content') . '</button> <button type="button" class="button vanregen-clear-media" data-target="vanregen_page_hero_image_url">' . esc_html__('Clear', 'vanregen-content') . '</button></p>';
    echo '<p><label for="vanregen_page_hero_video_url"><strong>' . esc_html__('Hero video (MP4)', 'vanregen-content') . '</strong></label><br><input class="widefat" type="url" id="vanregen_page_hero_video_url" name="vanregen_page_hero_video_url" value="' . esc_attr($video_url) . '"> <button type="button" class="button vanregen-select-media" data-target="vanregen_page_hero_video_url" data-type="video" data-title="' . esc_attr__('Choose hero video', 'vanregen-content') . '" data-button="' . esc_attr__('Use this video', 'vanregen-content') . '">' . esc_html__('Choose video', 'vanregen-content') . '</button> <button type="button" class="button vanregen-clear-media" data-target="vanregen_page_hero_video_url">' . esc_html__('Clear', 'vanregen-content') . '</button></p>';
    echo '<p><label for="vanregen_page_hero_video_credit"><strong>' . esc_html__('Video credit (optional)', 'vanregen-content') . '</strong></label><br><input class="widefat" type="text" id="vanregen_page_hero_video_credit" name="vanregen_page_hero_video_credit" value="' . esc_attr($video_credit) . '"></p>';
}

function vanregen_save_hero_media_meta($post_id) {
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (!isset($_POST['vanregen_hero_media_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['vanregen_hero_media_nonce'])), 'vanregen_save_hero_media')) return;
    if (!current_user_can('edit_post', $post_id) || !in_array(get_post_type($post_id), array('page', 'services', 'projects', 'post'), true)) return;

    foreach (array(
        'vanregen_page_hero_image_url' => 'esc_url_raw',
        'vanregen_page_hero_video_url' => 'esc_url_raw',
        'vanregen_page_hero_video_credit' => 'sanitize_text_field',
    ) as $key => $sanitize_callback) {
        if (!isset($_POST[$key]) || !is_scalar($_POST[$key])) continue;
        update_post_meta($post_id, $key, $sanitize_callback(wp_unslash($_POST[$key])));
    }
}
add_action('save_post', 'vanregen_save_hero_media_meta');

function vanregen_add_project_gallery_meta_box() {
    add_meta_box('vanregen-project-gallery', __('Project Photos', 'vanregen-content'), 'vanregen_render_project_gallery_meta_box', 'projects', 'normal', 'high');
}
add_action('add_meta_boxes_projects', 'vanregen_add_project_gallery_meta_box');

function vanregen_render_project_gallery_meta_box($post) {
    wp_nonce_field('vanregen_save_project_gallery', 'vanregen_project_gallery_nonce');
    $photos = get_post_meta($post->ID, 'vanregen_project_gallery', true);
    $photos = is_array($photos) ? vanregen_project_gallery_urls($photos) : array();
    $field_id = 'vanregen_project_gallery';
    echo '<p class="description">' . esc_html__('Add project-specific photos. The Featured Image is used as the project card cover; these photos appear in the project gallery.', 'vanregen-content') . '</p>';
    echo '<input type="hidden" id="' . esc_attr($field_id) . '" name="' . esc_attr($field_id) . '" value="' . esc_attr(wp_json_encode($photos)) . '">';
    echo '<p><button type="button" class="button button-primary vanregen-select-project-gallery" data-target="' . esc_attr($field_id) . '" data-preview="vanregen-project-gallery-preview" data-title="' . esc_attr__('Choose project photos', 'vanregen-content') . '" data-button="' . esc_attr__('Add selected photos', 'vanregen-content') . '">' . esc_html__('Choose or upload photos', 'vanregen-content') . '</button> <button type="button" class="button vanregen-clear-project-gallery" data-target="' . esc_attr($field_id) . '" data-preview="vanregen-project-gallery-preview">' . esc_html__('Clear gallery', 'vanregen-content') . '</button></p>';
    echo '<div id="vanregen-project-gallery-preview" class="vanregen-project-gallery-preview">';
    foreach ($photos as $index => $url) {
        echo '<img src="' . esc_url($url) . '" alt="' . esc_attr(sprintf(__('Project photo %d', 'vanregen-content'), $index + 1)) . '">';
    }
    echo '</div>';
}

function vanregen_save_project_gallery_meta($post_id) {
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (!isset($_POST['vanregen_project_gallery_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['vanregen_project_gallery_nonce'])), 'vanregen_save_project_gallery')) return;
    if (!current_user_can('edit_post', $post_id) || get_post_type($post_id) !== 'projects') return;
    $submitted = isset($_POST['vanregen_project_gallery']) && is_scalar($_POST['vanregen_project_gallery'])
        ? wp_unslash($_POST['vanregen_project_gallery'])
        : '[]';
    update_post_meta($post_id, 'vanregen_project_gallery', vanregen_sanitize_project_gallery($submitted));
}
add_action('save_post_projects', 'vanregen_save_project_gallery_meta');

function vanregen_add_projects_page_gallery_box($post) {
    if (!in_array($post->post_name, array('projects', 'case-studies'), true)) {
        return;
    }
    add_meta_box('vanregen-projects-page-gallery', __('Projects Page Gallery', 'vanregen-content'), 'vanregen_render_projects_page_gallery_box', 'page', 'normal', 'high');
}
add_action('add_meta_boxes_page', 'vanregen_add_projects_page_gallery_box');

function vanregen_render_projects_page_gallery_box($post) {
    wp_nonce_field('vanregen_save_projects_page_gallery', 'vanregen_projects_page_gallery_nonce');
    $photos = get_post_meta($post->ID, 'vanregen_projects_gallery', true);
    $photos = is_array($photos) ? $photos : array();
    echo '<p class="description">' . esc_html__('Photos from every Project record are shown automatically on the Projects page. Use this optional gallery to add additional page-level photos.', 'vanregen-content') . '</p>';
    echo '<input type="hidden" id="vanregen_projects_gallery" name="vanregen_projects_gallery" value="' . esc_attr(wp_json_encode($photos)) . '">';
    echo '<p><button type="button" class="button button-primary vanregen-select-project-gallery" data-target="vanregen_projects_gallery" data-preview="vanregen-projects-page-gallery-preview" data-title="' . esc_attr__('Choose Projects page gallery photos', 'vanregen-content') . '" data-button="' . esc_attr__('Add selected photos', 'vanregen-content') . '">' . esc_html__('Choose or upload gallery photos', 'vanregen-content') . '</button> <button type="button" class="button vanregen-clear-project-gallery" data-target="vanregen_projects_gallery" data-preview="vanregen-projects-page-gallery-preview">' . esc_html__('Clear gallery', 'vanregen-content') . '</button></p>';
    echo '<div id="vanregen-projects-page-gallery-preview" class="vanregen-project-gallery-preview">';
    foreach ($photos as $index => $url) {
        echo '<img src="' . esc_url($url) . '" alt="' . esc_attr(sprintf(__('Gallery photo %d', 'vanregen-content'), $index + 1)) . '">';
    }
    echo '</div>';
}

function vanregen_save_projects_page_gallery($post_id) {
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (!isset($_POST['vanregen_projects_page_gallery_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['vanregen_projects_page_gallery_nonce'])), 'vanregen_save_projects_page_gallery')) return;
    if (!current_user_can('edit_post', $post_id) || get_post_type($post_id) !== 'page' || !in_array(get_post_field('post_name', $post_id), array('projects', 'case-studies'), true)) return;
    $submitted = isset($_POST['vanregen_projects_gallery']) && is_scalar($_POST['vanregen_projects_gallery'])
        ? wp_unslash($_POST['vanregen_projects_gallery'])
        : '[]';
    update_post_meta($post_id, 'vanregen_projects_gallery', vanregen_sanitize_project_gallery($submitted));
}
add_action('save_post_page', 'vanregen_save_projects_page_gallery');

function vanregen_add_social_impact_meta_boxes($post) {
    if ($post->post_name !== 'social-impact') {
        return;
    }
    add_meta_box(
        'vanregen-social-impact-metrics',
        __('Impact Metrics', 'vanregen-content'),
        'vanregen_render_social_impact_metrics_box',
        'page',
        'normal',
        'high'
    );
}
add_action('add_meta_boxes_page', 'vanregen_add_social_impact_meta_boxes');

function vanregen_render_social_impact_metrics_box($post) {
    wp_nonce_field('vanregen_save_social_impact_metrics', 'vanregen_social_impact_metrics_nonce');

    $show_partner_carousel = get_post_meta($post->ID, 'vanregen_show_partner_carousel', true);
    $show_partner_carousel = $show_partner_carousel === '' || vanregen_sanitize_visibility($show_partner_carousel) === '1';
    echo '<p><label><input type="checkbox" name="vanregen_show_partner_carousel" value="1"' . checked($show_partner_carousel, true, false) . '> <strong>' . esc_html__('Show partner logo carousel on the Social Impact page', 'vanregen-content') . '</strong></label></p>';
    echo '<p class="description">' . esc_html__('Logos are managed from Clients & Partners. Hide the carousel here without deleting the partner records.', 'vanregen-content') . '</p>';
    
    $metrics = get_post_meta($post->ID, 'vanregen_impact_metrics', true);
    if (is_string($metrics)) {
        $decoded_metrics = json_decode($metrics, true);
        $metrics = is_array($decoded_metrics) ? $decoded_metrics : array();
    }
    $metrics = is_array($metrics) ? vanregen_sanitize_impact_metrics($metrics) : array();
    
    // Default metrics if none exist
    $default_metrics = array(
        array('label' => 'Children Supported', 'value' => '', 'description' => 'Children receiving access to digital learning, guided technology education and safe opportunities to build confidence, creativity and future-ready skills.', 'icon' => 'users'),
        array('label' => 'Devices Refurbished', 'value' => '', 'description' => 'Eligible electronic devices collected, securely tested and responsibly refurbished before being placed with schools and community learning initiatives.', 'icon' => 'hard-drive'),
        array('label' => 'Schools Reached', 'value' => '', 'description' => 'Schools supported through refurbished technology, digital learning resources, responsible e-waste awareness and practical community partnerships.', 'icon' => 'book'),
        array('label' => 'Community Programs', 'value' => '', 'description' => 'Community-led programs promoting technology access, inclusive participation, environmental awareness and responsible recycling practices.', 'icon' => 'target'),
    );
    
    if (empty($metrics)) {
        $metrics = $default_metrics;
    }
    ?>
    <div style="padding: 20px; background: #f9f9f9; border-radius: 4px;">
        <p class="description"><?php _e('Manage the impact metrics displayed on the Social Impact page. Each metric shows a number, label, and optional description.', 'vanregen-content'); ?></p>
        
        <input type="hidden" id="vanregen_impact_metrics" name="vanregen_impact_metrics" value='<?php echo esc_attr(json_encode($metrics)); ?>'>
        
        <div id="vanregen-impact-metrics-container" style="display: grid; gap: 20px; margin-top: 20px;">
            <?php foreach ($metrics as $index => $metric): ?>
                <div class="vanregen-metric-item" data-index="<?php echo $index; ?>" style="border: 1px solid #ddd; padding: 15px; border-radius: 4px; background: white;">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 10px;">
                        <div>
                            <label><strong><?php _e('Label', 'vanregen-content'); ?></strong></label><br>
                            <input type="text" class="metric-label vanregen-metric-field" value="<?php echo esc_attr($metric['label'] ?? ''); ?>" style="width: 100%; padding: 8px; border: 1px solid #ccc; border-radius: 4px;">
                        </div>
                        <div>
                            <label><strong><?php _e('Value (e.g., 1000+)', 'vanregen-content'); ?></strong></label><br>
                            <input type="text" class="metric-value vanregen-metric-field" value="<?php echo esc_attr($metric['value'] ?? ''); ?>" style="width: 100%; padding: 8px; border: 1px solid #ccc; border-radius: 4px;">
                        </div>
                    </div>
                    <div style="margin-bottom: 10px;">
                        <label><strong><?php _e('Description (shown after clicking the metric)', 'vanregen-content'); ?></strong></label><br>
                        <textarea class="metric-description vanregen-metric-field" style="width: 100%; padding: 8px; border: 1px solid #ccc; border-radius: 4px; min-height: 60px;"><?php echo esc_textarea($metric['description'] ?? ''); ?></textarea>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <div style="margin-top: 15px; color: #666; font-size: 12px;">
            <?php echo sprintf(__('%d metrics configured', 'vanregen-content'), count($metrics)); ?>
        </div>
    </div>

    <script type="text/javascript">
    (function($) {
        function vanregen_update_metrics_input() {
            var metrics = [];
            $('.vanregen-metric-item').each(function(index) {
                metrics.push({
                    label: $(this).find('.metric-label').val(),
                    value: $(this).find('.metric-value').val(),
                    description: $(this).find('.metric-description').val(),
                    icon: 'chart'
                });
            });
            $('#vanregen_impact_metrics').val(JSON.stringify(metrics));
            $('#vanregen_impact_metrics').trigger('change');
        }

        $(document).on('change', '.vanregen-metric-field', function() {
            vanregen_update_metrics_input();
        });

        $(document).on('input', '.vanregen-metric-field', function() {
            vanregen_update_metrics_input();
        });
    })(jQuery);
    </script>
    <?php
}

function vanregen_save_social_impact_metrics($post_id) {
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (!isset($_POST['vanregen_social_impact_metrics_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['vanregen_social_impact_metrics_nonce'])), 'vanregen_save_social_impact_metrics')) return;
    if (!current_user_can('edit_post', $post_id) || get_post_type($post_id) !== 'page' || get_post_field('post_name', $post_id) !== 'social-impact') return;

    update_post_meta(
        $post_id,
        'vanregen_show_partner_carousel',
        isset($_POST['vanregen_show_partner_carousel']) ? '1' : '0'
    );

    if (isset($_POST['vanregen_impact_metrics'])) {
        $submitted = is_scalar($_POST['vanregen_impact_metrics']) ? wp_unslash($_POST['vanregen_impact_metrics']) : '[]';
        update_post_meta($post_id, 'vanregen_impact_metrics', vanregen_sanitize_impact_metrics($submitted));
    }
}
add_action('save_post_page', 'vanregen_save_social_impact_metrics');

function vanregen_sanitize_impact_metrics($value) {
    if (empty($value)) {
        return array();
    }

    if (is_string($value)) {
        $value = json_decode($value, true);
    }

    if (!is_array($value)) {
        return array();
    }

    $sanitized = array();
    $default_descriptions = array(
        'Children Supported' => 'Children receiving access to digital learning, guided technology education and safe opportunities to build confidence, creativity and future-ready skills.',
        'Devices Refurbished' => 'Eligible electronic devices collected, securely tested and responsibly refurbished before being placed with schools and community learning initiatives.',
        'Schools Reached' => 'Schools supported through refurbished technology, digital learning resources, responsible e-waste awareness and practical community partnerships.',
        'Community Programs' => 'Community-led programs promoting technology access, inclusive participation, environmental awareness and responsible recycling practices.',
    );
    foreach ($value as $item) {
        if (!is_array($item)) continue;

        $label = sanitize_text_field($item['label'] ?? '');
        $description = wp_kses_post($item['description'] ?? '');
        if ($description === '' && isset($default_descriptions[$label])) {
            $description = $default_descriptions[$label];
        }
        $sanitized[] = array(
            'label' => $label,
            'value' => sanitize_text_field($item['value'] ?? ''),
            'description' => $description,
            'icon' => sanitize_text_field($item['icon'] ?? 'chart')
        );
    }

    return array_values($sanitized);
}

function vanregen_add_social_impact_hero_gallery_box($post) {
    if ($post->post_name !== 'social-impact') {
        return;
    }
    add_meta_box('vanregen-social-impact-hero-gallery', __('Hero Media Gallery', 'vanregen-content'), 'vanregen_render_social_impact_hero_gallery_box', 'page', 'normal', 'high');
}
add_action('add_meta_boxes_page', 'vanregen_add_social_impact_hero_gallery_box');

function vanregen_render_social_impact_hero_gallery_box($post) {
    wp_nonce_field('vanregen_save_social_impact_hero_gallery', 'vanregen_social_impact_hero_gallery_nonce');
    $gallery = get_post_meta($post->ID, 'vanregen_hero_gallery', true);
    $gallery = is_array($gallery) ? $gallery : array();
    echo '<p class="description">' . esc_html__('Add photos and videos to display in a carousel on the Social Impact page hero section. Upload from Media Library or paste video URLs.', 'vanregen-content') . '</p>';
    echo '<input type="hidden" id="vanregen_hero_gallery" name="vanregen_hero_gallery" value="' . esc_attr(wp_json_encode($gallery)) . '">';
    echo '<div id="vanregen-social-impact-hero-gallery-toolbar" style="margin-bottom: 15px;">';
    echo '<button type="button" class="button button-primary vanregen-add-gallery-photo" data-target="vanregen_hero_gallery" data-preview="vanregen-social-impact-hero-gallery-preview" data-title="' . esc_attr__('Choose gallery photos', 'vanregen-content') . '" data-button="' . esc_attr__('Add selected photos', 'vanregen-content') . '">' . esc_html__('Add photos', 'vanregen-content') . '</button> ';
    echo '<button type="button" class="button button-primary vanregen-add-gallery-video-file" data-target="vanregen_hero_gallery" data-preview="vanregen-social-impact-hero-gallery-preview" data-title="' . esc_attr__('Choose gallery videos', 'vanregen-content') . '" data-button="' . esc_attr__('Add selected videos', 'vanregen-content') . '">' . esc_html__('Add videos', 'vanregen-content') . '</button> ';
    echo '<button type="button" class="button vanregen-add-gallery-video" data-target="vanregen_hero_gallery" data-preview="vanregen-social-impact-hero-gallery-preview">' . esc_html__('Add video URL', 'vanregen-content') . '</button> ';
    echo '<button type="button" class="button vanregen-clear-social-impact-gallery" data-target="vanregen_hero_gallery" data-preview="vanregen-social-impact-hero-gallery-preview">' . esc_html__('Clear all', 'vanregen-content') . '</button>';
    echo '</div>';
    echo '<div id="vanregen-social-impact-hero-gallery-preview" class="vanregen-social-impact-gallery-preview">';
    foreach ($gallery as $index => $item) {
        if (isset($item['type']) && isset($item['url'])) {
            if ($item['type'] === 'photo') {
                echo '<div class="vanregen-gallery-item" data-index="' . esc_attr($index) . '" style="display:inline-block;position:relative;margin:8px;"><img src="' . esc_url($item['url']) . '" alt="' . esc_attr($item['alt'] ?? '') . '" style="max-width:150px;max-height:150px;border-radius:4px;"> <button type="button" class="button button-small vanregen-remove-gallery-item" data-index="' . esc_attr($index) . '" style="position:absolute;top:0;right:0;padding:2px 6px;font-size:11px;">×</button></div>';
            } else {
                echo '<div class="vanregen-gallery-item" data-index="' . esc_attr($index) . '" style="display:inline-block;position:relative;margin:8px;"><span style="display:inline-block;width:150px;height:150px;background:#666;border-radius:4px;text-align:center;line-height:150px;color:#fff;font-size:12px;">▶ Video</span> <button type="button" class="button button-small vanregen-remove-gallery-item" data-index="' . esc_attr($index) . '" style="position:absolute;top:0;right:0;padding:2px 6px;font-size:11px;">×</button></div>';
            }
        }
    }
    echo '</div>';
}

function vanregen_save_social_impact_hero_gallery($post_id) {
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (!isset($_POST['vanregen_social_impact_hero_gallery_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['vanregen_social_impact_hero_gallery_nonce'])), 'vanregen_save_social_impact_hero_gallery')) return;
    if (!current_user_can('edit_post', $post_id) || get_post_type($post_id) !== 'page' || get_post_field('post_name', $post_id) !== 'social-impact') return;
    $submitted = isset($_POST['vanregen_hero_gallery']) && is_scalar($_POST['vanregen_hero_gallery'])
        ? wp_unslash($_POST['vanregen_hero_gallery'])
        : '[]';
    update_post_meta($post_id, 'vanregen_hero_gallery', vanregen_sanitize_hero_gallery($submitted));
}
add_action('save_post_page', 'vanregen_save_social_impact_hero_gallery');

function vanregen_add_seo_meta_box() {
    foreach (array('page', 'services', 'projects', 'post') as $post_type) {
        add_meta_box('vanregen-seo', __('SEO Settings', 'vanregen-content'), 'vanregen_render_seo_meta_box', $post_type, 'normal', 'high');
    }
}
add_action('add_meta_boxes', 'vanregen_add_seo_meta_box');

function vanregen_render_seo_meta_box($post) {
    wp_nonce_field('vanregen_save_seo', 'vanregen_seo_nonce');
    echo '<p class="description">' . esc_html__('Leave fields blank to use the site defaults or generated content. Canonical URLs default to this item’s permalink.', 'vanregen-content') . '</p>';
    echo '<p><label for="vanregen_seo_title"><strong>' . esc_html__('SEO title (70 characters max)', 'vanregen-content') . '</strong></label><br><input class="widefat" type="text" maxlength="70" id="vanregen_seo_title" name="vanregen_seo_title" value="' . esc_attr(get_post_meta($post->ID, 'vanregen_seo_title', true)) . '"></p>';
    echo '<p><label for="vanregen_seo_description"><strong>' . esc_html__('Meta description (160 characters recommended)', 'vanregen-content') . '</strong></label><br><textarea class="widefat" rows="3" maxlength="160" id="vanregen_seo_description" name="vanregen_seo_description">' . esc_textarea(get_post_meta($post->ID, 'vanregen_seo_description', true)) . '</textarea></p>';
    echo '<p><label for="vanregen_seo_canonical_url"><strong>' . esc_html__('Canonical URL (optional)', 'vanregen-content') . '</strong></label><br><input class="widefat" type="url" id="vanregen_seo_canonical_url" name="vanregen_seo_canonical_url" value="' . esc_attr(get_post_meta($post->ID, 'vanregen_seo_canonical_url', true)) . '"></p>';
    echo '<hr><h4>' . esc_html__('Social preview', 'vanregen-content') . '</h4>';
    echo '<p><label for="vanregen_seo_social_title"><strong>' . esc_html__('Social title', 'vanregen-content') . '</strong></label><br><input class="widefat" type="text" maxlength="70" id="vanregen_seo_social_title" name="vanregen_seo_social_title" value="' . esc_attr(get_post_meta($post->ID, 'vanregen_seo_social_title', true)) . '"></p>';
    echo '<p><label for="vanregen_seo_social_description"><strong>' . esc_html__('Social description', 'vanregen-content') . '</strong></label><br><textarea class="widefat" rows="3" maxlength="180" id="vanregen_seo_social_description" name="vanregen_seo_social_description">' . esc_textarea(get_post_meta($post->ID, 'vanregen_seo_social_description', true)) . '</textarea></p>';
    echo '<p><label for="vanregen_seo_social_image_url"><strong>' . esc_html__('Social image', 'vanregen-content') . '</strong></label><br><input class="widefat" type="url" id="vanregen_seo_social_image_url" name="vanregen_seo_social_image_url" value="' . esc_attr(get_post_meta($post->ID, 'vanregen_seo_social_image_url', true)) . '"> <button type="button" class="button vanregen-select-media" data-target="vanregen_seo_social_image_url" data-type="image" data-title="' . esc_attr__('Choose social image', 'vanregen-content') . '" data-button="' . esc_attr__('Use this image', 'vanregen-content') . '">' . esc_html__('Choose image', 'vanregen-content') . '</button> <button type="button" class="button vanregen-clear-media" data-target="vanregen_seo_social_image_url">' . esc_html__('Clear', 'vanregen-content') . '</button></p>';
    echo '<p><label for="vanregen_seo_social_image_alt"><strong>' . esc_html__('Social image alt text', 'vanregen-content') . '</strong></label><br><input class="widefat" type="text" id="vanregen_seo_social_image_alt" name="vanregen_seo_social_image_alt" value="' . esc_attr(get_post_meta($post->ID, 'vanregen_seo_social_image_alt', true)) . '"></p>';
    $robots = get_post_meta($post->ID, 'vanregen_seo_robots', true);
    echo '<p><label for="vanregen_seo_robots"><strong>' . esc_html__('Search indexing', 'vanregen-content') . '</strong></label><br><select id="vanregen_seo_robots" name="vanregen_seo_robots">';
    foreach (array('' => __('Use site default', 'vanregen-content'), 'index,follow' => __('Index, follow', 'vanregen-content'), 'noindex,follow' => __('Noindex, follow', 'vanregen-content'), 'noindex,nofollow' => __('Noindex, nofollow', 'vanregen-content')) as $value => $label) {
        echo '<option value="' . esc_attr($value) . '" ' . selected($robots, $value, false) . '>' . esc_html($label) . '</option>';
    }
    echo '</select></p>';
    $sitemap_excluded = (bool) get_post_meta($post->ID, 'vanregen_seo_sitemap_exclude', true);
    echo '<p><label for="vanregen_seo_sitemap_exclude"><input type="checkbox" id="vanregen_seo_sitemap_exclude" name="vanregen_seo_sitemap_exclude" value="1" ' . checked($sitemap_excluded, true, false) . '> <strong>' . esc_html__('Exclude this item from the XML sitemap', 'vanregen-content') . '</strong></label></p>';
}

function vanregen_save_seo_meta($post_id) {
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;
    if (!isset($_POST['vanregen_seo_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['vanregen_seo_nonce'])), 'vanregen_save_seo')) return;
    if (!current_user_can('edit_post', $post_id) || !in_array(get_post_type($post_id), array('page', 'services', 'projects', 'post'), true)) return;

    foreach (array(
        'vanregen_seo_title' => 'vanregen_sanitize_seo_title',
        'vanregen_seo_description' => 'vanregen_sanitize_seo_description',
        'vanregen_seo_canonical_url' => 'esc_url_raw',
        'vanregen_seo_social_title' => 'vanregen_sanitize_seo_title',
        'vanregen_seo_social_description' => 'vanregen_sanitize_seo_description',
        'vanregen_seo_social_image_url' => 'esc_url_raw',
        'vanregen_seo_social_image_alt' => 'sanitize_text_field',
        'vanregen_seo_robots' => 'vanregen_sanitize_seo_robots',
    ) as $key => $sanitize_callback) {
        if (!isset($_POST[$key]) || !is_scalar($_POST[$key])) continue;
        update_post_meta($post_id, $key, $sanitize_callback(wp_unslash($_POST[$key])));
    }
    update_post_meta($post_id, 'vanregen_seo_sitemap_exclude', !empty($_POST['vanregen_seo_sitemap_exclude']) ? '1' : '0');
}
add_action('save_post', 'vanregen_save_seo_meta');

function vanregen_seed_seo_metadata() {
    $version = '2026-11-page-metadata-5';
    $legacy_quote_seo = array(
        'title' => 'Contact Van Regen | Request an E-Waste Quote',
        'description' => 'Contact Van Regen to discuss e-waste collection, IT asset disposition, secure data destruction, EPR support, recycling, and resource recovery.',
    );
    if (get_option('vanregen_page_seo_metadata_version') === $version) {
        return;
    }

    $metadata = array(
        'page' => array(
            'home' => array(
                'title' => 'Van Regen | Responsible E-Waste Recycling & Resource Recovery',
                'description' => 'Van Regen supports responsible e-waste recycling, secure data destruction, IT asset disposition, material recovery, and circular resource management.',
            ),
            'about-us' => array(
                'title' => 'About Van Regen | Responsible Resource Recovery',
                'description' => 'Learn about Van Regen and our responsible approach to electronic waste, secure asset retirement, material recovery, and sustainable industrial services.',
            ),
            'services' => array(
                'title' => 'E-Waste, ITAD & EPR Services | Van Regen',
                'description' => 'Explore Van Regen services including e-waste recycling, ITAD, secure data destruction, EPR documentation, and responsible material recovery.',
            ),
            'sustainability' => array(
                'title' => 'Sustainability & E-Waste Impact | Van Regen',
                'description' => 'Explore resource recovery, environmental impact, and illustrative sustainability estimates for responsibly managed electronic waste.',
            ),
            'projects' => array(
                'title' => 'E-Waste Projects & Recycling Case Studies | Van Regen',
                'description' => 'View Van Regen projects, responsible recycling work, material recovery stories, and project galleries for managed electronic waste.',
            ),
            'contact' => array(
                'title' => 'Contact Van Regen | General Inquiries',
                'description' => 'Contact Van Regen for general questions, partnerships, or other inquiries about resource recovery and industrial services.',
            ),
            'contact-quote' => array(
                'title' => 'Request a Quote | Van Regen Services',
                'description' => 'Request a quote for e-waste recycling, IT asset disposition, secure data destruction, EPR documentation, and resource recovery.',
            ),
        ),
        'services' => array(
            'e-waste-recycling' => array(
                'title' => 'E-Waste Recycling Services | Van Regen',
                'description' => 'Responsible collection, segregation, dismantling, and recycling for computers, servers, networking equipment, devices, and other electronic waste.',
            ),
            'secure-data-destruction' => array(
                'title' => 'Secure Data Destruction Services | Van Regen',
                'description' => 'Secure data sanitization and physical destruction for laptops, desktops, servers, hard drives, SSDs, and storage media with documented handling.',
            ),
            'it-asset-disposition' => array(
                'title' => 'IT Asset Disposition (ITAD) Services | Van Regen',
                'description' => 'Secure IT asset disposition with asset reconciliation, data destruction, responsible recycling, and documented closure.',
            ),
            'it-asset-buyback' => array(
                'title' => 'Corporate IT Asset Buyback | Van Regen',
                'description' => 'Corporate IT asset buyback for eligible computers, laptops, servers, storage and networking equipment.',
            ),
            'industrial-scrap-recycling' => array(
                'title' => 'Industrial Waste & Scrap Recycling | Van Regen',
                'description' => 'Industrial waste and scrap recycling with material assessment, segregation, controlled collection and authorized channelisation.',
            ),
            'epr-compliance' => array(
                'title' => 'EPR Documentation for E-Waste Compliance | Van Regen',
                'description' => 'EPR documentation and compliance support for responsible e-waste management, including recycling records, reporting, and regulatory guidance.',
            ),
            'rare-earth-recovery' => array(
                'title' => 'Rare Earth Material Recovery | Van Regen',
                'description' => 'Responsible identification, segregation and authorized channelisation of rare-earth-bearing electronic components.',
            ),
        ),
        'projects' => array(
            'e-waste-management' => array(
                'title' => 'E-Waste Management: A Sustainable Future | Van Regen',
                'description' => 'Learn how responsible e-waste collection, secure data destruction, dismantling, recycling, documentation, and material recovery build a circular economy.',
            ),
        ),
    );

    foreach ($metadata as $post_type => $slugs) {
        foreach ($slugs as $slug => $values) {
            $post = get_page_by_path($slug, OBJECT, $post_type);
            if (!$post) {
                continue;
            }
            $seo_title = trim((string) get_post_meta($post->ID, 'vanregen_seo_title', true));
            if ($seo_title === '' || ($slug === 'contact-quote' && $seo_title === $legacy_quote_seo['title'])) {
                update_post_meta($post->ID, 'vanregen_seo_title', vanregen_sanitize_seo_title($values['title']));
            }
            $seo_description = trim((string) get_post_meta($post->ID, 'vanregen_seo_description', true));
            if ($seo_description === '' || ($slug === 'contact-quote' && $seo_description === $legacy_quote_seo['description'])) {
                update_post_meta($post->ID, 'vanregen_seo_description', vanregen_sanitize_seo_description($values['description']));
            }
        }
    }

    foreach (get_posts(array(
        'post_type' => array('page', 'services', 'projects', 'post'),
        'post_status' => 'publish',
        'numberposts' => -1,
        'fields' => 'ids',
    )) as $post_id) {
        $title = get_post_meta($post_id, 'vanregen_seo_title', true);
        $description = get_post_meta($post_id, 'vanregen_seo_description', true);
        $sanitized_title = vanregen_sanitize_seo_title($title);
        $sanitized_description = vanregen_sanitize_seo_description($description);
        if ($title !== $sanitized_title) {
            update_post_meta($post_id, 'vanregen_seo_title', $sanitized_title);
        }
        if ($description !== $sanitized_description) {
            update_post_meta($post_id, 'vanregen_seo_description', $sanitized_description);
        }
    }

    update_option('vanregen_page_seo_metadata_version', $version, false);
}
add_action('init', 'vanregen_seed_seo_metadata', 30);

function vanregen_is_seed_placeholder($content) {
    $markers = array(
        'Draft content: Confirm',
        'Draft for owner review:',
        'Service summaries are a starting point only.',
        'Draft service page:',
        'Every engagement follows an accountable workflow from enterprise intake through documented closure.',
        'Additional services described',
        'Explore Van Regen services for electronic waste, secure IT asset retirement, and EPR documentation.',
        'Impact estimates on this page are illustrative only.',
        'Add only approved case studies',
        '<strong>Draft copy:</strong>',
    );

    foreach ($markers as $marker) {
        if (strpos($content, $marker) !== false) {
            return true;
        }
    }
    return false;
}

function vanregen_social_impact_page_content() {
    return '<h2>A Second Life for Technology. A First Step Towards Opportunity.</h2>
<p>We aim to bridge the digital divide by connecting responsibly refurbished technology with children and communities that need access to digital learning. Our vision is a future where every child has the opportunity to learn, explore and grow through technology.</p>

<h2>Our Social Impact Initiatives</h2>
<p>Four ways VAN REGEN can create meaningful change through technology and education.</p>

<h3>01. Digital Learning Centres</h3>
<p>Establish accessible computer learning environments for children in underserved communities. These centres provide structured digital education, coding introduction and technology skills training in safe, supportive settings.</p>

<h3>02. Computer Donation</h3>
<p>Provide tested, refurbished computers to eligible schools and community organisations. Each device is carefully prepared, securely sanitised and distributed to maximise learning opportunities for young students.</p>

<h3>03. STEM Education</h3>
<p>Introduce children to coding, science, technology and innovation through structured curriculum and hands-on learning. We partner with educators to build foundational technical skills and inspire the next generation of problem-solvers.</p>

<h3>04. Environmental Awareness</h3>
<p>Educate young minds about e-waste, recycling and sustainability. Our programmes help children understand the environmental impact of technology and their role in creating a circular economy.</p>

<h2>From Electronic Waste to Educational Opportunity</h2>

<h3>Step 1: Collection</h3>
<p>Collect reusable electronic equipment through responsible channels from organisations, institutions and individual donors.</p>

<h3>Step 2: Testing &amp; Refurbishment</h3>
<p>Test, repair and securely sanitise eligible devices to ensure they meet quality and security standards before distribution.</p>

<h3>Step 3: Community Distribution</h3>
<p>Connect refurbished devices with eligible schools, learning centres and community organisations that serve underprivileged children.</p>

<h3>Step 4: Learning &amp; Empowerment</h3>
<p>Enable children to access digital learning opportunities, build technology skills and explore futures they might not otherwise encounter.</p>

<h2>Impact Metrics</h2>
<p>Every contribution creates possibilities. Our verified achievements grow as the initiative expands through partnerships and community engagement.</p>

<h2>Be Part of the Change</h2>
<p>Join VAN REGEN in creating opportunities through responsible technology and digital education. We welcome corporate CSR partnerships, school and NGO collaborations, device donations and volunteer support.</p>';
}

function vanregen_projects_page_content() {
    return '<h2>Transforming Electronic Waste into a Sustainable Future</h2>
<p>Technology is evolving rapidly, and electronic devices have become an essential part of our everyday lives. From computers and laptops to smartphones, servers and industrial equipment, electronic products play a major role in modern businesses and households.</p>
<p>However, as technology advances, outdated and unwanted electronic equipment creates a growing environmental challenge: <strong>Electronic Waste (E-Waste).</strong></p>
<p>Responsible e-waste management is no longer just an environmental responsibility; it is an essential step towards building a cleaner, safer and more sustainable future.</p>
<p>Our mission is to transform electronic waste into valuable resources through responsible collection, secure data destruction, systematic dismantling and environmentally responsible recycling.</p>
<h2>What Is E-Waste Management?</h2>
<p>E-waste management refers to the systematic collection, segregation, transportation, dismantling, recycling and safe disposal of discarded electronic and electrical equipment.</p>
<p>Common categories of e-waste include:</p>
<ul>
<li>Computers, laptops and desktops</li>
<li>Servers, networking equipment and IT hardware</li>
<li>Mobile phones, tablets and accessories</li>
<li>Printers, scanners and office electronics</li>
<li>Circuit boards, cables and electronic components</li>
<li>Industrial electrical and electronic equipment</li>
</ul>
<p>When improperly disposed of, electronic waste can release hazardous substances into the environment. Responsible recycling helps recover valuable materials while reducing the need for extracting new natural resources.</p>
<h2>Our Comprehensive E-Waste Management Services</h2>
<h3>1. E-Waste Collection and Recycling</h3>
<p>We support businesses and organizations in managing end-of-life electronic equipment through structured collection, sorting and recycling processes.</p>
<p>Our approach focuses on maximizing material recovery and minimizing waste sent for final disposal.</p>
<h3>2. IT Asset Disposition (ITAD)</h3>
<p>IT Asset Disposition provides a structured approach to managing retired IT equipment.</p>
<p>Our ITAD process includes:</p>
<ul>
<li>Asset identification and inventory management.</li>
<li>Equipment assessment and categorization.</li>
<li>Reuse and refurbishment opportunities.</li>
<li>Responsible dismantling and recycling.</li>
<li>Asset reporting and documentation.</li>
</ul>
<h3>3. Secure Data Destruction</h3>
<p>Protecting sensitive information is an important part of electronic asset disposal.</p>
<p>Our data destruction process focuses on securely sanitizing or physically destroying storage media, depending on the device and required security standards.</p>
<p>This helps organizations protect confidential business information and reduce data security risks.</p>
<h3>4. EPR Documentation and Compliance Support</h3>
<p>Extended Producer Responsibility (EPR) is an important part of India&rsquo;s e-waste regulatory framework.</p>
<p>We support responsible e-waste management through appropriate documentation, recycling records and compliance-related reporting.</p>
<p>Documentation requirements depend on the applicable regulations and the role of the organization in the recycling chain.</p>
<h3>5. Electronic Equipment Dismantling</h3>
<p>Dismantling is a crucial stage in the e-waste recycling process.</p>
<p>Electronic equipment is carefully dismantled into individual components, allowing materials such as metals, plastics, circuit boards and other recoverable resources to be segregated.</p>
<p>The process helps improve material recovery and ensures that non-recyclable and hazardous fractions are handled appropriately.</p>
<h2>Our E-Waste Recycling Process</h2>
<h3>Step 1: Collection</h3>
<p>Electronic waste is collected from businesses, institutions and other authorized sources.</p>
<h3>Step 2: Inspection and Segregation</h3>
<p>Collected equipment is inspected, identified and categorized based on its type, condition and recycling requirements.</p>
<h3>Step 3: Data Destruction</h3>
<p>Storage devices undergo appropriate data sanitization or physical destruction to protect confidential information.</p>
<h3>Step 4: Dismantling</h3>
<p>Equipment is carefully dismantled, and its components are separated for further processing.</p>
<h3>Step 5: Material Recovery</h3>
<p>Recoverable materials are processed through appropriate recycling channels.</p>
<h3>Step 6: Responsible Disposal</h3>
<p>Residual materials that cannot be recovered are directed to authorized facilities for environmentally responsible treatment and disposal.</p>
<h2>Measuring Our Environmental Impact</h2>
<p>Sustainability should be measurable.</p>
<p>We believe that transparent reporting helps organizations understand the environmental value of responsible e-waste management.</p>
<p>Our sustainability dashboard can track:</p>
<ul>
<li><strong>Total E-Waste Processed:</strong> The total weight of electronic waste collected and processed.</li>
<li><strong>CO<sub>2</sub> Emissions Avoided:</strong> Estimated greenhouse gas emissions avoided through recycling and material recovery, using a documented methodology.</li>
<li><strong>Devices Recycled:</strong> The number of electronic devices responsibly processed.</li>
<li><strong>Material Recovery:</strong> The quantity of reusable and recyclable materials recovered.</li>
<li><strong>Responsible Disposal:</strong> The amount of residual waste directed to appropriate treatment facilities.</li>
</ul>
<p>Every kilogram of electronic waste managed responsibly contributes to a more resource-efficient future.</p>
<h2>Why Responsible E-Waste Management Matters</h2>
<p>Improper disposal of electronic equipment can contribute to soil, water and air pollution.</p>
<p>Responsible e-waste management offers several benefits:</p>
<ul>
<li>Reduces environmental pollution.</li>
<li>Recovers valuable metals and reusable materials.</li>
<li>Conserves natural resources.</li>
<li>Supports a circular economy.</li>
<li>Protects sensitive business information.</li>
<li>Helps organizations meet applicable environmental responsibilities.</li>
</ul>
<h2>Building a Circular Economy</h2>
<p>A circular economy focuses on keeping products and materials in use for as long as possible.</p>
<p>Instead of treating outdated electronic equipment as waste, we encourage responsible reuse, refurbishment, component recovery and recycling wherever practical.</p>
<p>This approach reduces resource consumption and supports a more sustainable electronics lifecycle.</p>
<h2>Partner With Us for a Greener Tomorrow</h2>
<p>Electronic waste is a growing challenge, but responsible action can turn that challenge into an opportunity.</p>
<p>Whether you are a corporate organization, educational institution, IT company or industrial enterprise, responsible e-waste management can make a meaningful difference.</p>
<p>Together, we can reduce electronic waste, recover valuable resources, protect sensitive information and contribute to a cleaner environment.</p>
<p><strong>Recycle Responsibly. Recover Resources. Protect the Planet.</strong></p>';
}

function vanregen_content_write_succeeded($result, $context) {
    if (is_wp_error($result) || !$result) {
        $message = is_wp_error($result) ? $result->get_error_message() : 'WordPress returned no post ID.';
        error_log(sprintf('Van Regen: unable to %s: %s', $context, $message));
        return false;
    }
    return true;
}

function vanregen_seed_pages() {
    $version = '2026-12-10-pages-1';
    if (get_option('vanregen_pages_seed_version') === $version) {
        return;
    }
    $succeeded = true;
    $pages = array(
        'home' => array('Home', 0, '<p>Van Regen helps organizations explore next steps for end-of-life materials, equipment, and industrial assets. Contact the team to discuss requirements for a specific project.</p>'),
        'about-us' => array('About Van Regen', 0, '<p>Company, leadership, and operating details will be added as they are confirmed. Contact the team for current information.</p>'),
        'services' => array('Services', 0, '<p>Browse our current capabilities below. Project scope and acceptance criteria are confirmed with the team.</p>'),
        'services/e-waste-recycling' => array('E-Waste Recycling', 'services', '<p>Discuss end-of-life electronics, business equipment, data-handling needs, and relevant downstream processes with the team. Accepted materials and project scope are confirmed for each request.</p>'),
        'services/battery-recycling' => array('Battery Recycling', 'services', '<p>Discuss end-of-life battery materials, handling requirements, and project-specific logistics with the team. Accepted chemistries and scope are confirmed for each request.</p>'),
        'services/industrial-demolition-dismantling' => array('Industrial Demolition and Dismantling', 'services', '<p>Discuss equipment or facility decommissioning needs with the team. Project scope, engineering requirements, and operating arrangements are reviewed for each site.</p>'),
        'services/port-crane-dismantling' => array('Port Crane Dismantling', 'services', '<p>Discuss port crane dismantling requirements with the team. Site conditions, engineering scope, and operating arrangements are reviewed for each project.</p>'),
        'sustainability' => array('Sustainability', 0, '<p>Environmental outcomes, emissions estimates, verified credits, and planting commitments depend on project-specific measurement and verification. The volume estimator below is illustrative only.</p>'),
        'social-impact' => array('Social Impact', 0, vanregen_social_impact_page_content()),
        'projects' => array('Projects', 0, '<p>Explore project work and case studies published by Van Regen.</p>'),
        'contact' => array('Contact', 0, '<p>Contact Van Regen for general questions, partnerships, or other inquiries.</p>'),
        'contact-quote' => array('Request a Quote', 0, '<p>Request pricing for one or more services. Add each product or asset with its quantity, then include any project details in your message so the team can prepare a useful response.</p>'),
        'industries' => array('Industries', 0, '<p>Explore ITAD and recycling support by industry. Project scope is tailored to each organization’s operational, compliance and material requirements.</p>'),
        'industries/it-ites' => array('IT & ITES', 'industries', '<p>Secure IT asset disposition, data sanitisation and responsible e-waste management for IT and IT-enabled services organizations.</p>'),
        'industries/banking-financial-services' => array('Banking & Financial Services', 'industries', '<p>Controlled IT asset retirement and documented data destruction for financial organizations.</p>'),
        'industries/manufacturing' => array('Manufacturing', 'industries', '<p>Responsible management of electronic, industrial and scrap materials generated by manufacturing operations.</p>'),
        'industries/telecom-data-centers' => array('Telecom & Data Centers', 'industries', '<p>Coordinated decommissioning, data sanitisation and recycling support for telecom and data-center environments.</p>'),
        'industries/healthcare-pharmaceuticals' => array('Healthcare & Pharmaceuticals', 'industries', '<p>Structured disposition of electronic equipment with careful data and operational requirements.</p>'),
        'industries/education' => array('Education & Institutions', 'industries', '<p>Responsible reuse, recovery and recycling support for institutional IT and electronic equipment.</p>'),
        'about-us/leadership' => array('Leadership Team', 'about-us', '<p>Leadership profiles will be published after company review and approval.</p>'),
        'about-us/infrastructure' => array('Infrastructure & Facilities', 'about-us', '<p>Facility, process and infrastructure details will be published after verification by Van Regen.</p>'),
        'about-us/certifications-compliance' => array('Certifications & Compliance', 'about-us', '<p>Current approvals, registrations and compliance credentials are shown only after verification.</p>'),
        'sustainability/circular-economy' => array('Circular Economy', 'sustainability', '<p>Keep products, components and materials in productive use through responsible reuse, refurbishment and recovery.</p>'),
        'sustainability/environmental-impact' => array('Environmental Impact', 'sustainability', '<p>Environmental statements and metrics must be supported by verified project records and an approved methodology.</p>'),
        'resources' => array('Resources', 0, '<p>Read company updates, practical guidance, project stories and frequently asked questions.</p>'),
        'case-studies' => array('Projects & Case Studies', 0, '<p>Verified project stories and case studies will be added after client and company approval.</p>'),
        'news' => array('News', 0, '<p>Official Van Regen announcements and company updates.</p>'),
        'resources/faqs' => array('FAQs', 'resources', '<p>Answers to common questions about asset disposition, recycling, data destruction and project enquiries.</p>'),
        'request-a-quote' => array('Request a Quote', 0, '<p>Tell our team about your asset disposal, data destruction, recycling or bulk project requirements.</p>'),
        'contact-us' => array('Contact Us', 0, '<p>Contact Van Regen to discuss project requirements, partnerships or general enquiries.</p>'),
        'privacy-policy' => array('Privacy Policy', 0, '<p>This page describes how Van Regen handles information submitted through this website.</p>'),
        'terms-of-use' => array('Terms of Use', 0, '<p>Terms governing use of the Van Regen website.</p>'),
        'disclaimer' => array('Disclaimer', 0, '<p>Website information is general and subject to confirmation for each project and service.</p>'),
        'sitemap' => array('Sitemap', 0, '<p>Browse the main Van Regen website sections.</p>'),
        'resources/blog' => array('Blogs & Insights', 'resources', '<p>Insights on responsible electronics lifecycle management, IT asset disposition and resource recovery.</p>'),
    );
    $page_ids = array();

    foreach ($pages as $path => $details) {
        $existing = get_page_by_path($path, OBJECT, 'page');
        if ($existing) {
            $page_ids[$path] = (int) $existing->ID;
            if (vanregen_is_seed_placeholder($existing->post_content)) {
                if (!vanregen_content_write_succeeded(wp_update_post(array('ID' => $existing->ID, 'post_content' => $details[2]), true), 'update seed page ' . $path)) {
                    $succeeded = false;
                }
            }

            continue;
        }

        $parent_path = $details[1];
        $parent_id = is_string($parent_path) ? (int) ($page_ids[$parent_path] ?? 0) : (int) $parent_path;
        $page_id = wp_insert_post(array(
            'post_type' => 'page',
            'post_status' => 'publish',
            'post_title' => $details[0],
            'post_name' => basename($path),
            'post_parent' => $parent_id,
            'post_content' => $details[2],
        ), true);

        if (vanregen_content_write_succeeded($page_id, 'create seed page ' . $path)) {
            $page_ids[$path] = (int) $page_id;
        } else {
            $succeeded = false;
        }
    }

    if (!empty($page_ids['home']) && !get_option('page_on_front')) {
        update_option('show_on_front', 'page');
        update_option('page_on_front', $page_ids['home']);
    }
    if ($succeeded) {
        update_option('vanregen_pages_seed_version', $version, false);
    }
}

function vanregen_seed_navigation_items() {
    $version = '2026-12-10-final-content-kit-navigation';
    if (get_option('vanregen_navigation_items_seed_version') === $version) {
        return;
    }
    $succeeded = true;
    $items = array(
        'primary' => array(
            'Home' => '/',
            'Services' => '/services/',
            'Industries' => '/industries/',
            'About Us' => '/about-us/',
            'Sustainability' => '/sustainability/',
            'Resources' => '/resources/',
        ),
        'industries' => array(
            'IT & ITES' => '/industries/it-ites/',
            'Banking & Financial Services' => '/industries/banking-financial-services/',
            'Manufacturing' => '/industries/manufacturing/',
            'Telecom & Data Centers' => '/industries/telecom-data-centers/',
            'Healthcare & Pharmaceuticals' => '/industries/healthcare-pharmaceuticals/',
            'Education & Institutions' => '/industries/education-institutions/',
        ),
        'about-us' => array(
            'Our Story' => '/about-us/our-story/',
            'Leadership Team' => '/about-us/leadership/',
            'Compliance & Authorizations' => '/about-us/compliance-and-authorizations/',
            'Our Process' => '/about-us/our-process/',
            'Careers' => '/about-us/careers/',
        ),
        'sustainability' => array(
            'Circular Economy' => '/sustainability/circular-economy/',
            'Environmental Impact' => '/sustainability/environmental-impact/',
            'Technology Inclusion' => '/sustainability/technology-inclusion/',
        ),
        'resources' => array(
            'Blog & Articles' => '/resources/blog/',
            'Guides & Whitepapers' => '/resources/guides/',
            'FAQs' => '/resources/faqs/',
        ),
    );
    foreach ($items as $group => $children) {
        $order = 0;
        foreach ($children as $title => $path) {
            $item_order = $order++;
            $existing = get_posts(array(
                'post_type' => 'vr_nav_item',
                'post_status' => array('publish', 'draft', 'private'),
                'title' => $title,
                'posts_per_page' => 1,
            ));
            if ($existing) {
                continue;
            }
            $post_id = wp_insert_post(array(
                'post_type' => 'vr_nav_item',
                'post_status' => 'publish',
                'post_title' => $title,
                'menu_order' => $item_order,
            ), true);
            if (vanregen_content_write_succeeded($post_id, 'create navigation item ' . $title)) {
                update_post_meta($post_id, 'vanregen_nav_group', $group);
                update_post_meta($post_id, 'vanregen_nav_url', home_url($path));
            } else {
                $succeeded = false;
            }
        }
    }
    if ($succeeded) {
        update_option('vanregen_navigation_items_seed_version', $version, false);
    }
}
add_action('init', 'vanregen_seed_navigation_items', 19);

function vanregen_remove_duplicate_navigation_items() {
    $version = '2026-12-10-navigation-item-dedup-v3';
    if (get_option('vanregen_navigation_item_dedup_version') === $version) {
        return;
    }
    $items = get_posts(array(
        'post_type' => 'vr_nav_item',
        'post_status' => array('publish', 'draft', 'private', 'pending', 'future'),
        'numberposts' => -1,
        'orderby' => 'ID',
        'order' => 'ASC',
    ));
    $seen = array();
    foreach ($items as $item) {
        $group = trim((string) get_post_meta($item->ID, 'vanregen_nav_group', true));
        $url = untrailingslashit(trim((string) get_post_meta($item->ID, 'vanregen_nav_url', true)));
        $label = strtolower(trim(wp_strip_all_tags(get_the_title($item))));
        if ($group === 'industries' && $label === 'education & institutions') {
            $path = (string) wp_parse_url($url, PHP_URL_PATH);
            $canonical_path = '/industries/education-institutions';
            if (substr(rtrim($path, '/'), -strlen($canonical_path)) !== $canonical_path) {
                wp_trash_post($item->ID);
                continue;
            }
        }
        $key = $group . '|' . $label;
        if ($group === '' || $url === '') {
            continue;
        }
        if (isset($seen[$key])) {
            wp_trash_post($item->ID);
            continue;
        }
        $seen[$key] = $item->ID;
    }
    update_option('vanregen_navigation_item_dedup_version', $version, false);
}
add_action('init', 'vanregen_remove_duplicate_navigation_items', 20);

function vanregen_deduplicate_content_records() {
    $version = '2026-12-10-content-dedup-v2';
    if (get_option('vanregen_content_dedup_version') === $version) {
        return;
    }

    foreach (array('page', 'services', 'projects', 'post') as $post_type) {
        $records = get_posts(array(
            'post_type' => $post_type,
            'post_status' => array('publish', 'future', 'draft', 'private', 'pending'),
            'numberposts' => -1,
            'orderby' => array('ID' => 'ASC'),
        ));
        $kept = array();
        foreach ($records as $record) {
            $parent = $post_type === 'page' ? (int) $record->post_parent : 0;
            $key = strtolower($record->post_name . '|' . $parent);
            if (!isset($kept[$key])) {
                $kept[$key] = $record->ID;
                continue;
            }
            $original = get_post($kept[$key]);
            $duplicate_has_more_content = strlen((string) $record->post_content) > strlen((string) ($original->post_content ?? ''));
            if ($original->post_status !== 'publish' && $record->post_status === 'publish') {
                $duplicate_has_more_content = true;
            }
            if ($duplicate_has_more_content) {
                $kept[$key] = $record->ID;
                wp_update_post(array('ID' => $original->ID, 'post_status' => 'draft'));
            } else {
                wp_update_post(array('ID' => $record->ID, 'post_status' => 'draft'));
            }
        }
    }
    update_option('vanregen_content_dedup_version', $version, false);
}
add_action('init', 'vanregen_deduplicate_content_records', 32);

function vanregen_seed_quote_page_admin_title() {
    $quote_page = get_page_by_path('contact-quote', OBJECT, 'page');
    if (!$quote_page || $quote_page->post_title !== 'Contact') {
        return;
    }

    $updated = wp_update_post(array(
        'ID' => $quote_page->ID,
        'post_title' => 'Request a Quote',
    ), true);
    if (is_wp_error($updated)) {
        error_log(sprintf('Van Regen: unable to rename the quote page: %s', $updated->get_error_message()));
    }
}
add_action('init', 'vanregen_seed_quote_page_admin_title', 20);

function vanregen_sync_quote_page_backend_content() {
    $quote_page = get_page_by_path('contact-quote', OBJECT, 'page');
    if (!$quote_page || strpos((string) $quote_page->post_content, 'The profile reports experience across IT/ITES') === false) {
        return;
    }

    $updated = wp_update_post(array(
        'ID' => $quote_page->ID,
        'post_content' => '<p>Request pricing for one or more services. Add each product or asset with its quantity, then include any project details in your message so the team can prepare a useful response.</p>',
    ), true);
    if (is_wp_error($updated)) {
        error_log(sprintf('Van Regen: unable to update quote page content: %s', $updated->get_error_message()));
    }
}
add_action('init', 'vanregen_sync_quote_page_backend_content', 21);

function vanregen_sync_services_directory_page() {
    $version = '2026-11-22-services-directory-copy-3';
    $page = get_page_by_path('services', OBJECT, 'page');
    if (!$page) {
        return;
    }

    if (get_option('vanregen_services_directory_copy_version') === $version && !vanregen_is_seed_placeholder($page->post_content)) {
        return;
    }

    $summary = 'Explore Van Regen services for electronic waste, secure IT asset retirement, and EPR documentation. Each project is scoped to the materials and requirements confirmed with the team.';
    $intro = 'Browse our current capabilities below. Project scope and acceptance criteria are confirmed with the team.';
    $legacy_summary = 'Explore service areas for electronics and IT equipment, batteries, industrial dismantling, and port crane dismantling.';
    $updates = array('ID' => $page->ID);
    if (vanregen_is_seed_placeholder($page->post_content)) {
        $updates['post_content'] = '<p>' . esc_html($intro) . '</p>';
        if (trim((string) $page->post_excerpt) === $legacy_summary) {
            $updates['post_excerpt'] = $summary;
        }
    }

    if (count($updates) > 1) {
        $updated = wp_update_post($updates, true);
        if (is_wp_error($updated) || !$updated) {
            $message = is_wp_error($updated) ? $updated->get_error_message() : 'WordPress returned no updated page ID.';
            error_log(sprintf('Van Regen: unable to sync the Services page: %s', $message));
            return;
        }
    }

    if (trim((string) get_post_meta($page->ID, 'vanregen_page_summary', true)) === $legacy_summary) {
        update_post_meta($page->ID, 'vanregen_page_summary', $summary);
    }

    if (trim((string) get_post_meta($page->ID, 'vanregen_seo_title', true)) === 'E-Waste & Industrial Recycling Services | Van Regen') {
        update_post_meta($page->ID, 'vanregen_seo_title', vanregen_sanitize_seo_title('E-Waste, ITAD & EPR Services | Van Regen'));
    }

    update_option('vanregen_services_directory_copy_version', $version, false);
}
add_action('init', 'vanregen_sync_services_directory_page', 27);

function vanregen_sync_rare_earth_service_seo() {
    $service = get_page_by_path('rare-earth-minerals', OBJECT, 'services');
    if (!$service) {
        return;
    }

    $title = trim((string) get_post_meta($service->ID, 'vanregen_seo_title', true));
    $description = trim((string) get_post_meta($service->ID, 'vanregen_seo_description', true));
    if ($title === '') {
        update_post_meta($service->ID, 'vanregen_seo_title', 'Rare Earth Elements Recovery from E-Waste | VAN REGEN');
    }
    if ($description === '') {
        update_post_meta(
            $service->ID,
            'vanregen_seo_description',
            'Discover rare earth elements in electronic waste and learn how responsible e-waste recycling helps recover valuable materials and conserve natural resources.'
        );
    }
}
add_action('init', 'vanregen_sync_rare_earth_service_seo', 28);

function vanregen_seed_services() {
    $version = '2026-12-10-services-1';
    if (get_option('vanregen_services_seed_version') === $version) {
        return;
    }
    $succeeded = true;
    $services = array(
        'it-asset-disposition' => array('IT Asset Disposition (ITAD)', 'Controlled assessment, collection, inventory reconciliation and final disposition for retired IT infrastructure.'),
        'it-asset-buyback' => array('Corporate IT Asset Buyback', 'Transparent valuation, refurbishment and resale pathways for eligible corporate IT equipment.'),
        'secure-data-destruction' => array('Secure Data Destruction', 'Technology-appropriate sanitisation and physical destruction for drives, servers and data-bearing media.'),
        'e-waste-recycling' => array('E-Waste Recycling', 'Responsible collection, segregation, dismantling, material recovery and recycling for obsolete electronic equipment.'),
        'industrial-scrap-recycling' => array('Industrial Waste & Scrap Recycling', 'Project-led handling, segregation and channelisation for eligible industrial waste and recoverable scrap.'),
        'epr-compliance' => array('EPR Documentation & Compliance Support', 'Organized records, recycling certificates, reporting inputs and documentation support for applicable EPR obligations.'),
        'rare-earth-recovery' => array('Rare Earth Material Recovery', 'Identification and authorised channelisation of rare-earth-bearing components from end-of-life electronics.'),
    );

    foreach ($services as $slug => $details) {
        $existing = get_page_by_path($slug, OBJECT, 'services');
        if ($existing) {
            if (vanregen_is_seed_placeholder($existing->post_content)) {
                $updated = wp_update_post(array(
                    'ID' => $existing->ID,
                    'post_content' => '<p>' . esc_html($details[1]) . '</p><p>Discuss acceptance criteria and project-specific requirements with the team.</p>',
                ), true);
                if (!vanregen_content_write_succeeded($updated, 'update seed service ' . $slug)) {
                    $succeeded = false;
                }
            }
            continue;
        }
        $created = wp_insert_post(array(
            'post_type' => 'services',
            'post_status' => 'publish',
            'post_name' => $slug,
            'post_title' => $details[0],
            'post_excerpt' => $details[1],
            'post_content' => '<p>' . esc_html($details[1]) . '</p><p>Discuss acceptance criteria and project-specific requirements with the team.</p>',
        ), true);
        if (!vanregen_content_write_succeeded($created, 'create seed service ' . $slug)) {
            $succeeded = false;
        }
    }
    if ($succeeded) {
        update_option('vanregen_services_seed_version', $version, false);
    }
}

function vanregen_activate_plugin() {
    vanregen_register_content_types();
    vanregen_seed_pages();
    vanregen_seed_services();
    flush_rewrite_rules();
}
register_activation_hook(__FILE__, 'vanregen_activate_plugin');
add_action('init', 'vanregen_seed_pages', 18);
add_action('init', 'vanregen_seed_services', 18);

function vanregen_frontend_service_backend_records() {
    return array(
        'e-waste-recycling' => array(
            'title' => 'E-Waste Recycling',
            'excerpt' => 'Responsible collection, segregation, dismantling, material recovery and recycling for obsolete electronic equipment.',
            'content' => '<h2>Responsible Recycling. Sustainable Future.</h2>
<p>Give obsolete electronics a second life through systematic collection, dismantling, material recovery and responsible disposal. Our structured process recovers useful resources and directs hazardous or non-recyclable fractions to appropriate authorized channels.</p>
<h2>Our E-Waste Recycling Process</h2>
<ol>
<li><strong>Collection &amp; Transportation:</strong> Collect obsolete computers, laptops, servers, IT equipment and other electronic assets.</li>
<li><strong>Inspection &amp; Segregation:</strong> Categorize materials by equipment type, composition and recycling potential.</li>
<li><strong>Dismantling &amp; Processing:</strong> Separate circuit boards, cables, metals, plastics, batteries and reusable components.</li>
<li><strong>Material Recovery:</strong> Process recoverable copper, aluminium, iron and other resources for reuse in manufacturing.</li>
<li><strong>Responsible Recycling &amp; Disposal:</strong> Route restricted and non-recyclable fractions through appropriate authorized treatment channels.</li>
</ol>
<h2>Types of E-Waste We Recycle</h2>
<ul><li>Desktop computers and CPUs</li><li>Laptops and notebooks</li><li>IT and networking equipment</li><li>Circuit boards and components</li><li>Office electronics</li><li>Eligible electronic batteries</li></ul>
<h2>Environmental Impact</h2>
<p>Responsible e-waste recycling supports resource conservation, reduced landfill waste, lower environmental impact, material circularity and accountable downstream handling.</p>',
            'seo_title' => 'E-Waste Recycling Services | Responsible Electronic Waste Management',
            'seo_description' => 'Responsible e-waste recycling for computers, laptops, servers, circuit boards and electronic equipment through collection, dismantling and material recovery.',
        ),
        'secure-data-destruction' => array(
            'title' => 'Secure Data Destruction & IT Asset Sanitisation',
            'excerpt' => 'Structured data erasure, degaussing, physical destruction, secure handling and documentation for data-bearing equipment.',
            'content' => '<h2>Your Data. Your Security. Our Responsibility.</h2>
<p>Protect confidential information through structured sanitization and destruction before IT equipment is reused, resold, recycled or disposed of.</p>
<h2>Our Data Destruction &amp; Sanitisation Services</h2>
<ul>
<li><strong>Certified Data Erasure:</strong> Technology-appropriate overwriting or sanitization for supported HDDs and SSDs.</li>
<li><strong>Degaussing:</strong> Magnetic-media sanitization where suitable; not applicable to SSDs or other flash storage.</li>
<li><strong>Physical Data Destruction:</strong> Specialized shredding or crushing where irreversible destruction is required.</li>
<li><strong>IT Asset Sanitisation:</strong> Prepare laptops, desktops, servers and storage equipment for secure disposition.</li>
<li><strong>Certificates &amp; Reporting:</strong> Device records, methods, serial numbers and completion documentation.</li>
<li><strong>Secure Collection &amp; Handling:</strong> Controlled pickup, tracking, transportation and processing.</li>
</ul>
<h2>Our Secure Data Destruction Workflow</h2>
<ol><li>Asset identification and inventory</li><li>Security assessment</li><li>Method selection</li><li>Secure data processing</li><li>Verification and validation</li><li>Certification and reporting</li></ol>
<h2>Storage Security Guidance</h2>
<p>Methods may be aligned with applicable requirements including NIST SP 800-88 Rev. 2, ISO/IEC 27001 and ISO/IEC 27040. Referencing a standard does not imply certification or verified conformity.</p>',
            'seo_title' => 'Secure Data Destruction & IT Asset Sanitisation Services',
            'seo_description' => 'Protect sensitive information with secure HDD and SSD sanitisation, data erasure, physical media destruction, asset tracking and documented IT disposal.',
        ),
        'it-asset-disposition' => array(
            'title' => 'IT Asset Disposition (ITAD)',
            'excerpt' => 'Secure assessment, collection, data sanitization, refurbishment, resale and responsible recycling for retired IT assets.',
            'content' => '<h2>Maximize Asset Value. Minimize Environmental Impact.</h2>
<p>Transform obsolete IT equipment into recoverable business value through secure assessment, collection, data sanitization, refurbishment, resale and responsible recycling.</p>
<h2>Our ITAD &amp; Buyback Services</h2>
<ul>
<li><strong>IT Asset Assessment &amp; Valuation:</strong> Evaluate condition, specifications, age, functionality and resale potential.</li>
<li><strong>Asset Collection &amp; Logistics:</strong> Coordinate verified pickup and transportation from offices, warehouses and data centres.</li>
<li><strong>Secure Data Destruction:</strong> Apply appropriate sanitization or physical destruction controls.</li>
<li><strong>Refurbishment &amp; Remarketing:</strong> Test, repair and prepare suitable equipment for reuse or resale.</li>
<li><strong>Responsible Recycling:</strong> Direct non-reusable equipment through authorized recovery channels.</li>
<li><strong>Buyback &amp; Reporting:</strong> Coordinate transparent valuation and asset-disposition records.</li>
</ul>
<h2>IT Assets We Accept</h2>
<p>Desktop computers, laptops, servers and storage, networking equipment, office IT equipment, hard drives, SSDs, RAM, motherboards and components.</p>
<h2>Our IT Asset Buyback Process</h2>
<ol><li>Share the asset inventory</li><li>Asset inspection and evaluation</li><li>Buyback quotation</li><li>Collection and secure handling</li><li>Data sanitization and processing</li><li>Settlement and documentation</li></ol>',
            'seo_title' => 'IT Asset Disposition Services | Secure ITAD | Van Regen',
            'seo_description' => 'Secure IT asset disposition with controlled collection, inventory, data destruction, responsible recycling and documented closure.',
        ),
        'it-asset-buyback' => array(
            'title' => 'Corporate IT Asset Buyback',
            'excerpt' => 'Transparent valuation, refurbishment and resale pathways for eligible corporate IT equipment.',
            'content' => '<h2>Recover Value from Retired IT Equipment</h2><p>We assess eligible corporate equipment by condition, specification, age and market potential, then coordinate collection, secure handling, processing and settlement.</p><h2>Buyback Process</h2><ol><li>Share the asset inventory</li><li>Site or remote assessment</li><li>Commercial offer</li><li>Verified collection</li><li>Sanitisation and processing</li><li>Settlement and records</li></ol><p>Final eligibility and value are confirmed after physical inspection and applicable data-security requirements.</p>',
            'seo_title' => 'Corporate IT Asset Buyback Services | Van Regen',
            'seo_description' => 'Corporate IT asset buyback for eligible computers, laptops, servers and networking equipment with transparent assessment and secure handling.',
        ),
        'industrial-scrap-recycling' => array(
            'title' => 'Industrial Waste & Scrap Recycling',
            'excerpt' => 'Project-led handling, segregation and channelisation for eligible industrial waste and recoverable scrap.',
            'content' => '<h2>Responsible Industrial Material Recovery</h2><p>Discuss industrial waste and scrap requirements with our team. Each project begins with material identification, quantity review, site conditions and acceptance criteria.</p><h2>Project Workflow</h2><ol><li>Material and site assessment</li><li>Scope and acceptance confirmation</li><li>Collection or coordinated dismantling</li><li>Segregation and material recovery</li><li>Authorised channelisation</li><li>Project documentation</li></ol>',
            'seo_title' => 'Industrial Waste & Scrap Recycling | Van Regen',
            'seo_description' => 'Project-led industrial waste and scrap recycling with controlled assessment, segregation, recovery and authorized channelisation.',
        ),
        'epr-compliance' => array(
            'title' => 'EPR Documentation & Compliance Support',
            'excerpt' => 'Simplifying EPR compliance through organized registration support, records, certificates, reporting and audit preparation.',
            'content' => '<h2>Simplifying EPR Compliance. Strengthening Environmental Responsibility.</h2>
<p>Extended Producer Responsibility assigns producers responsibility for environmentally sound management of products after their useful life. We organize documentation and compliance evidence for applicable e-waste EPR requirements.</p>
<h2>Our EPR Documentation Services</h2>
<ol>
<li><strong>EPR Registration Support:</strong> Prepare information and records for applicable registration through the relevant portal.</li>
<li><strong>Compliance Documentation:</strong> Organize records and supporting information required under applicable EPR regulations.</li>
<li><strong>Recycling Certificate Management:</strong> Maintain eligible recycler certificates and supporting records.</li>
<li><strong>Annual Return &amp; Reporting Support:</strong> Compile recycling, obligation and reporting-period information.</li>
<li><strong>Record Keeping &amp; Audit Support:</strong> Maintain collection, recycling and recovery evidence for verification.</li>
</ol>
<h2>Key EPR Records</h2>
<p>EPR registration details, business registration documents, product and e-waste details, target records, recycling certificates, collection records, annual returns, invoices and agreements.</p>
<p>E-waste EPR requirements in India are principally governed by the E-Waste (Management) Rules, 2022, subsequent amendments and applicable CPCB guidelines. Applicability must be confirmed for each entity and reporting period.</p>',
            'seo_title' => 'EPR Documentation Services in India | E-Waste Compliance',
            'seo_description' => 'EPR documentation support for registration, recycling certificates, compliance records, target tracking and annual reporting under applicable e-waste requirements.',
        ),
        'rare-earth-recovery' => array(
            'title' => 'Rare Earth Material Recovery',
            'excerpt' => 'Identification and authorised channelisation of rare-earth-bearing components from end-of-life electronics.',
            'content' => '<h2>Recovering Value from Electronic Components</h2><p>We identify and segregate electronic components that may contain rare-earth-bearing materials, including magnets, drives, motors and other eligible fractions.</p><h2>Recovery Pathway</h2><ol><li>Collection and segregation</li><li>Component identification</li><li>Mechanical separation</li><li>Authorised specialist processing</li><li>Material channelisation and records</li></ol><p>Actual extraction and refining are performed by suitable authorised specialist facilities.</p>',
            'seo_title' => 'Rare Earth Material Recovery from E-Waste | Van Regen',
            'seo_description' => 'Responsible identification, segregation and authorised channelisation of rare-earth-bearing electronic components for specialist recovery.',
        ),
    );
}

function vanregen_service_product_defaults() {
    return array(
        'e-waste-recycling' => array(
            'Desktop Computers, Workstations & CPUs',
            'Laptops & Notebooks',
            'Servers & Data-Centre Equipment',
            'IT & Networking Equipment',
            'Mobile Phones & Tablets',
            'Printers, Scanners & Office Electronics',
            'Circuit Boards & Components',
            'Eligible Electronic Batteries',
        ),
        'it-asset-disposition' => array(
            'Desktop Computers & Workstations',
            'Laptops & Notebooks',
            'Servers & Enterprise Storage',
            'Networking & Telecom Equipment',
            'Mobile Phones & Tablets',
            'Printers, Scanners & Office IT Equipment',
            'IT Components',
        ),
        'it-asset-buyback' => array(
            'Desktop Computers & Workstations',
            'Laptops & Notebooks',
            'Servers & Enterprise Storage',
            'Networking & Telecom Equipment',
            'Mobile Phones & Tablets',
            'Printers, Scanners & Office IT Equipment',
        ),
        'secure-data-destruction' => array(
            'Hard Disk Drives (HDDs)',
            'Solid-State Drives (SSDs)',
            'Servers & Enterprise Storage Systems',
            'Laptops & Desktop Computers',
            'Mobile Phones & Tablets',
            'USB Drives, Memory Cards & Embedded Storage',
            'Magnetic Tapes & Backup Media',
        ),
        'industrial-scrap-recycling' => array(
            'Ferrous Scrap',
            'Non-Ferrous Scrap',
            'Electrical & Mechanical Equipment',
            'Industrial Cables & Components',
            'Other Material - Subject to Review',
        ),
        'epr-compliance' => array(
            'Producer & Company Details',
            'Product & Electronic-Waste Categories',
            'EPR Registration Documents',
            'EPR Targets & Compliance Records',
            'Recycling Certificates',
            'Annual Returns',
            'Supporting Invoices & Agreements',
        ),
        'rare-earth-recovery' => array(
            'Rare-Earth Magnets & Assemblies',
            'Hard Drives & Motors',
            'Speakers & Acoustic Components',
            'Electronic Displays & Components',
            'Other Rare-Earth-Bearing Fractions',
        ),
    );
}

function vanregen_seed_service_product_options() {
    foreach (vanregen_service_product_defaults() as $slug => $products) {
        $service = get_page_by_path($slug, OBJECT, 'services');
        if (!$service || metadata_exists('post', $service->ID, 'vanregen_service_products')) {
            continue;
        }

        update_post_meta($service->ID, 'vanregen_service_products', vanregen_sanitize_service_products($products));
    }
}
add_action('init', 'vanregen_seed_service_product_options', 27);

function vanregen_migrate_service_product_options() {
    $version = '2026-11-22-service-product-order-1';
    if (get_option('vanregen_service_product_options_version') === $version) {
        return;
    }

    $legacy_defaults = array(
        'e-waste-recycling' => array(
            'Desktop Computers & CPUs',
            'Laptops & Notebooks',
            'IT & Networking Equipment',
            'Circuit Boards & Components',
            'Office Electronics',
            'Electronic Batteries',
        ),
        'data-destruction' => array(
            'HDDs',
            'SSDs',
            'USB Drives & Memory Cards',
            'Enterprise Storage Systems',
        ),
        'itad-asset-buyback' => array(
            'Desktop Computers',
            'Laptops & Notebooks',
            'Servers & Storage',
            'Networking Equipment',
            'Office IT Equipment',
            'IT Components',
        ),
        'epr-documentation' => array(
            'Product & E-Waste Details',
            'EPR Registration Details',
            'EPR Target Records',
            'Recycling Certificates',
            'Annual Returns',
            'Supporting Invoices & Agreements',
        ),
    );

    $sync_succeeded = true;
    foreach (vanregen_service_product_defaults() as $slug => $products) {
        $service = get_page_by_path($slug, OBJECT, 'services');
        if (!$service) {
            $sync_succeeded = false;
            continue;
        }

        $existing = get_post_meta($service->ID, 'vanregen_service_products', true);
        $legacy = $legacy_defaults[$slug] ?? array();
        if (!is_array($existing) || $existing === $legacy) {
            update_post_meta($service->ID, 'vanregen_service_products', vanregen_sanitize_service_products($products));
        }
    }

    if ($sync_succeeded) {
        update_option('vanregen_service_product_options_version', $version, false);
    }
}
add_action('init', 'vanregen_migrate_service_product_options', 28);

function vanregen_sync_frontend_service_records() {
    $version = '2026-12-10-section-01-services-1';
    $provision_version = '2026-12-10-section-01-service-records-1';
    $needs_sync = get_option('vanregen_frontend_service_sync_version') !== $version;
    $needs_provision = get_option('vanregen_service_record_provision_version') !== $provision_version;
    if (!$needs_sync && !$needs_provision) {
        return;
    }

    $sync_succeeded = true;

    foreach (vanregen_frontend_service_backend_records() as $slug => $record) {
        $service = get_page_by_path($slug, OBJECT, 'services');
        $created = false;
        if (!$service) {
            $service_id = wp_insert_post(array(
                'post_type' => 'services',
                'post_status' => 'publish',
                'post_name' => $slug,
                'post_title' => $record['title'],
                'post_excerpt' => $record['excerpt'],
                'post_content' => wp_kses_post($record['content']),
            ), true);
            if (is_wp_error($service_id)) {
                error_log(sprintf('Van Regen: unable to create service "%s": %s', $slug, $service_id->get_error_message()));
                $sync_succeeded = false;
                continue;
            }
            $service = get_post($service_id);
            if (!$service) {
                error_log(sprintf('Van Regen: service "%s" was created but could not be loaded.', $slug));
                $sync_succeeded = false;
                continue;
            }
            $created = true;
        }

        if (!$needs_sync && !$created) {
            continue;
        }

        $updated = wp_update_post(array(
            'ID' => $service->ID,
            'post_title' => $record['title'],
            'post_excerpt' => $record['excerpt'],
            'post_content' => wp_kses_post($record['content']),
        ), true);
        if (is_wp_error($updated) || !$updated) {
            $message = is_wp_error($updated) ? $updated->get_error_message() : 'WordPress returned no updated post ID.';
            error_log(sprintf('Van Regen: unable to sync service "%s": %s', $slug, $message));
            $sync_succeeded = false;
            continue;
        }

        update_post_meta($service->ID, 'vanregen_seo_title', vanregen_sanitize_seo_title($record['seo_title']));
        update_post_meta($service->ID, 'vanregen_seo_description', vanregen_sanitize_seo_description($record['seo_description']));
        update_post_meta($service->ID, 'vanregen_page_summary', sanitize_textarea_field($record['excerpt']));
    }

    if ($sync_succeeded) {
        if ($needs_sync) {
            update_option('vanregen_frontend_service_sync_version', $version, false);
        }
        if ($needs_provision) {
            update_option('vanregen_service_record_provision_version', $provision_version, false);
        }
    }
}
add_action('init', 'vanregen_sync_frontend_service_records', 26);

function vanregen_retire_legacy_service_records() {
    $version = 'section-01-service-migration-2026-12-10';
    if (get_option('vanregen_service_migration_version') === $version) {
        return;
    }

    $legacy_service_slugs = array(
        'data-destruction',
        'itad-asset-buyback',
        'epr-documentation',
        'rare-earth-minerals',
    );
    foreach ($legacy_service_slugs as $slug) {
        $service = get_page_by_path($slug, OBJECT, 'services');
        if ($service && $service->post_status !== 'draft') {
            wp_update_post(array('ID' => $service->ID, 'post_status' => 'draft'));
        }
    }

    $duplicate_page_slugs = array(
        'e-waste-recycling',
        'battery-recycling',
        'industrial-demolition-dismantling',
        'port-crane-dismantling',
        'it-asset-disposition',
        'it-asset-buyback',
        'secure-data-destruction',
        'industrial-scrap-recycling',
        'epr-compliance',
        'rare-earth-recovery',
    );
    foreach ($duplicate_page_slugs as $slug) {
        $pages = get_posts(array(
            'post_type' => 'page',
            'post_status' => array('publish', 'future', 'private'),
            'name' => $slug,
            'numberposts' => -1,
        ));
        foreach ($pages as $page) {
            if ((int) $page->post_parent && get_post_field('post_name', $page->post_parent) === 'services') {
                wp_update_post(array('ID' => $page->ID, 'post_status' => 'draft'));
            }
        }
    }

    update_option('vanregen_service_migration_version', $version, false);
    flush_rewrite_rules(false);
}
add_action('init', 'vanregen_retire_legacy_service_records', 29);

function vanregen_apply_final_content_kit() {
    $version = 'final-content-kit-2026-12-10-v4';
    if (get_option('vanregen_final_content_kit_version') === $version) {
        return;
    }
    $succeeded = true;

    $services = array(
        'itad-and-asset-buyback' => array(
            'title' => 'ITAD & Asset Buyback',
            'excerpt' => 'Asset audit, valuation, reconciliation and compliant disposition.',
            'seo_title' => 'ITAD & Asset Buyback Services in Pune | Van Regen',
            'seo_description' => 'Secure, documented IT asset disposition with asset audit, valuation and buyback. Serial-wise records and audit-ready reports from Van Regen, Pune.',
            'content' => '<h2>ITAD, handled end to end.</h2><p>IT asset disposition is the managed process of removing end-of-life equipment safely, protecting data and recovering value or materials. Van Regen runs the process from collection to the final report.</p><h2>What is included</h2><ul><li>Asset audit and tagging at pickup: make, model, serial number and condition.</li><li>Valuation and condition assessment.</li><li>Data sanitisation or destruction.</li><li>Reconciliation of your asset register against the final disposition report.</li><li>Responsible recycling of items that cannot be reused.</li><li>Disposal documentation.</li></ul><h2>Buyback</h2><p>Share the asset list, receive an assessment and offer, agree terms, then arrange pickup and secure processing. Value depends on age, model, condition, specification, working status and market demand. Equipment too old to resell is still recycled responsibly.</p><p><strong>Equipment handled:</strong> IT devices, non-IT devices, batteries, and industrial and steel waste.</p>',
        ),
        'secure-data-destruction' => array(
            'title' => 'Secure Data Destruction',
            'excerpt' => 'Software sanitisation, degaussing and physical destruction, with serial-wise records.',
            'seo_title' => 'Secure Data Destruction & Hard Drive Shredding in Pune | Van Regen',
            'seo_description' => 'Software sanitisation, degaussing and physical HDD/SSD destruction with serial-wise records. On-site destruction available. Van Regen, Pune.',
            'content' => '<h2>Data destroyed. Proof delivered.</h2><p>A deleted file is not a destroyed file. Van Regen offers software sanitisation, degaussing and physical destruction, matched to the sensitivity of your data and the condition of the device.</p><h2>Our methods</h2><ul><li><strong>Software sanitisation:</strong> overwrite using agreed tools and standards, including NIST SP 800-88 or DoD 5220.22-M as agreed.</li><li><strong>Degaussing:</strong> for compatible magnetic media.</li><li><strong>Physical destruction:</strong> for faulty, highly sensitive or non-reusable HDD and SSD media.</li><li><strong>On-site destruction:</strong> available at your premises, subject to the agreed scope.</li></ul><h2>Our six-step approach</h2><p>Inventory → Sanitise → Destroy → Evidence → Certify → Reconcile.</p><p>Tracked custody, sealed containers, restricted-access handling and confidentiality arrangements protect data before and during processing.</p>',
        ),
        'e-waste-recycling' => array(
            'title' => 'E-Waste Recycling',
            'excerpt' => 'Dismantling, segregation and material recovery at our Patas plant.',
            'seo_title' => 'E-Waste Recycling Company in Pune, Maharashtra | Van Regen',
            'seo_description' => 'MPCB-authorised e-waste recycling for businesses, with in-house dismantling, material recovery and documentation aligned to India’s E-Waste (Management) Rules, 2022.',
            'content' => '<h2>E-waste, recycled the responsible way.</h2><p>Van Regen processes end-of-life electronics at its own plant at Patas, Pune, under an MPCB Consent to Operate.</p><h2>What we recycle</h2><p>IT devices, non-IT devices, batteries, and industrial and steel waste.</p><h2>How we handle it</h2><p>Collection and weighment → asset audit → data security → dismantling and segregation → material recovery → authorised downstream treatment → documentation and closure.</p><p>The typical closure target is up to 15 working days, subject to project scope.</p><h2>In-house capability</h2><p>Shredding, magnetic and eddy-current separation, cable stripping and granulation, PCB processing, baling, air and dust extraction, CCTV, controlled storage and a 2,000 LPD effluent treatment plant.</p>',
        ),
        'epr-documentation' => array(
            'title' => 'EPR Documentation',
            'excerpt' => 'Recycling certificates, disposal records and CPCB EPR portal-aligned support.',
            'seo_title' => 'EPR Documentation & Recycling Certificates | Van Regen',
            'seo_description' => 'Recycling certificates, disposal records and CPCB EPR portal-aligned support for producers and bulk consumers. Van Regen, Pune.',
            'content' => '<h2>The paperwork that proves it happened.</h2><p>Producers and bulk consumers need records, not promises. Van Regen provides recycling certificates, disposal records and support aligned to the CPCB EPR portal, so your compliance team has a clean trail from collection to closure.</p>',
        ),
    );
    $services['rare-earth-minerals'] = array(
        'title' => 'Rare Earth Minerals',
        'excerpt' => 'Responsible identification, segregation and channelisation of rare-earth-bearing components.',
        'seo_title' => 'Rare Earth Minerals Recovery | Van Regen',
        'seo_description' => 'Responsible identification and channelisation of rare-earth-bearing electronic components from eligible end-of-life equipment.',
        'content' => '<h2>Recovering value from specialist material streams.</h2><p>Eligible electronic components that may contain rare-earth-bearing materials are identified, segregated and channelled through appropriate specialist recovery pathways.</p><p>Actual extraction and refining are completed by suitable authorised specialist facilities. Scope and acceptance are confirmed for each engagement.</p>',
    );
    $service_slugs = array_keys($services);
    foreach ($services as $slug => $record) {
        $post = get_page_by_path($slug, OBJECT, 'services');
        $data = array(
            'post_type' => 'services',
            'post_status' => 'publish',
            'post_name' => $slug,
            'post_title' => $record['title'],
            'post_excerpt' => $record['excerpt'],
            'post_content' => wp_kses_post($record['content']),
            'menu_order' => array_search($slug, $service_slugs, true),
        );
        if ($post) $data['ID'] = $post->ID;
        $post_id = wp_insert_post($data, true);
        if (vanregen_content_write_succeeded($post_id, 'apply content kit service ' . $slug)) {
            update_post_meta($post_id, 'vanregen_seo_title', $record['seo_title']);
            update_post_meta($post_id, 'vanregen_seo_description', $record['seo_description']);
            update_post_meta($post_id, 'vanregen_page_summary', $record['excerpt']);
        } else {
            $succeeded = false;
        }
    }
    foreach (get_posts(array('post_type' => 'services', 'post_status' => 'publish', 'numberposts' => -1)) as $service) {
        if ($succeeded && !in_array($service->post_name, $service_slugs, true)) {
            if (!vanregen_content_write_succeeded(wp_update_post(array('ID' => $service->ID, 'post_status' => 'draft'), true), 'retire legacy service ' . $service->post_name)) {
                $succeeded = false;
            }
        }
    }

    $pages = array(
        'services' => array('Services built around asset accountability.', 'Most vendors handle one step. Van Regen handles the whole exit: collection, security, data destruction, recycling and the paperwork at the end.'),
        'about-us/our-story' => array('Why we exist.', 'Van ReGen Private Limited is an e-waste recycling and IT asset disposition company based at Patas, Daund, Pune. It operates under an MPCB Consent to Operate and runs an 80,000 sq ft facility with approved annual e-waste recycling capacity of 20,000 MT.'),
        'about-us/leadership' => array('The people behind Van Regen.', 'Van Regen is led by Co-Founder & CEO Ranjit Dattatray Kate and Co-Founder & Director Omkar Dattatray Nimbalkar.'),
        'about-us/compliance-and-authorizations' => array('Compliance you can verify.', 'MPCB Consent to Operate UAN MPCB-CONSENT-0000293890, granted 05 October 2026 and valid until 31 August 2031. Approved capacities are not volumes processed.'),
        'about-us/our-process' => array('A process you can follow from start to finish.', 'Enquiry and assessment → Scheduling and pickup → Tagging and inventory → Data destruction → Dismantling and material recovery → Documentation and closure.'),
        'about-us/careers' => array('Build a career that matters.', 'There are no open roles right now. Send your CV to pooja.t@vanregen.in or shiv.m@vanregen.in for future consideration.'),
        'sustainability/technology-inclusion' => array('A device finished with you can start something for someone else.', 'Technology inclusion is coming soon. Suitable reusable devices may later be assessed for secure refurbishment and potential donation, subject to device suitability and programme arrangements.'),
        'resources/guides' => array('Guides & Whitepapers', 'This resource is coming soon while final PDFs and review requirements are completed.'),
        'industries/education-institutions' => array('Learning continues, even when devices retire.', 'Schools, colleges and universities can arrange secure campus pickups, data destruction and asset value assessment. Technology inclusion is coming soon.'),
        'request-a-pickup' => array('Tell us what you need to retire.', 'Share a few details and we will reply with a plan and quote within 24 hours.'),
        'contact' => array('Contact Van Regen.', 'Plant Gate No. 182, Baramati Road, Near Palkhi Mahamarg, Patas, Tal. Daund, Dist. Pune, Maharashtra – 412219.'),
    );
    foreach ($pages as $path => $record) {
        $existing = get_page_by_path($path, OBJECT, 'page');
        $parent = dirname($path);
        $parent_id = ($parent !== '.' && $parent !== '') ? (get_page_by_path($parent, OBJECT, 'page')->ID ?? 0) : 0;
        $data = array(
            'post_type' => 'page',
            'post_status' => 'publish',
            'post_title' => ucwords(str_replace('-', ' ', basename($path))),
            'post_name' => basename($path),
            'post_parent' => $parent_id,
            'post_content' => '<h2>' . esc_html($record[0]) . '</h2><p>' . esc_html($record[1]) . '</p>',
        );
        if ($existing) $data['ID'] = $existing->ID;
        $id = wp_insert_post($data, true);
        if (vanregen_content_write_succeeded($id, 'apply content kit page ' . $path)) {
            update_post_meta($id, 'vanregen_page_summary', $record[1]);
        } else {
            $succeeded = false;
        }
    }

    $home = get_page_by_path('home', OBJECT, 'page');
    if ($home) {
        update_post_meta($home->ID, 'vanregen_home_hero_eyebrow', 'Responsible IT asset recovery');
        update_post_meta($home->ID, 'vanregen_home_hero_heading', 'Not the end.');
        update_post_meta($home->ID, 'vanregen_home_hero_tagline', 'A new beginning.');
        update_post_meta($home->ID, 'vanregen_home_hero_summary', 'Van Regen recycles end-of-life electronics and retires IT assets securely, with your data destroyed and every step documented.');
        update_post_meta($home->ID, 'vanregen_seo_title', 'Van Regen | E-Waste Recycling & ITAD in Pune, Maharashtra');
        update_post_meta($home->ID, 'vanregen_seo_description', 'Van Regen helps businesses retire IT assets safely. MPCB-authorised e-waste recycling, secure data destruction and a documented trail for every device. Request a pickup today.');
        update_post_meta($home->ID, 'vanregen_home_intro_heading', 'The safer path from retirement to closure.');
        update_post_meta($home->ID, 'vanregen_home_intro_body', 'Old laptops, servers, drives, networking equipment and batteries can carry data, occupy space and lose value while they wait. Van Regen provides a controlled route: assess, collect, secure, process and document.');
        $updated = wp_update_post(array(
            'ID' => $home->ID,
            'post_content' => '<h2>Responsible disposal begins with accountability.</h2><p>Every retiring device needs a documented next step. Van Regen brings collection, data security, processing and reporting into one managed programme for businesses and institutions.</p><h2>How it works</h2><ol><li><strong>Tell us what you have.</strong> Share an asset list or approximate quantity and pickup location.</li><li><strong>We collect and weigh.</strong> Assets are tagged, audited and moved under tracked custody.</li><li><strong>We process securely.</strong> Data is sanitised or destroyed before dismantling and material recovery.</li><li><strong>You receive proof.</strong> Project records and serial-wise documentation are provided as agreed.</li></ol><h2>Industries we support</h2><p>IT &amp; ITES, Banking &amp; Financial Services, Manufacturing, Telecom &amp; Data Centers, Healthcare &amp; Pharmaceuticals, and Education &amp; Institutions.</p>',
        ), true);
        if (!vanregen_content_write_succeeded($updated, 'apply home content')) {
            $succeeded = false;
        }
    }
    $contact = get_page_by_path('contact', OBJECT, 'page');
    $pickup = get_page_by_path('request-a-pickup', OBJECT, 'page');
    foreach (array_filter(array($contact, $pickup)) as $contact_page) {
        update_post_meta($contact_page->ID, 'vanregen_contact_address', 'Plant Gate No. 182, Baramati Road, Near Palkhi Mahamarg, Patas, Tal. Daund, Dist. Pune, Maharashtra – 412219');
        update_post_meta($contact_page->ID, 'vanregen_contact_emails', "pooja.t@vanregen.in\nshiv.m@vanregen.in");
        update_post_meta($contact_page->ID, 'vanregen_contact_phones', "+91 72763 99109\n+91 99755 39109");
        update_post_meta($contact_page->ID, 'vanregen_contact_privacy_note', 'Your information is used to respond to this request. Please do not include sensitive personal information.');
    }

    $content_pages = array(
        'services' => array(
            'title' => 'Services',
            'summary' => 'ITAD, secure data destruction, e-waste recycling and EPR documentation for businesses and institutions.',
            'content' => '<h2>Services built around asset accountability.</h2><p>Choose one service or a complete retirement programme. Van Regen connects collection, security, data destruction, processing and documentation so your IT, audit and sustainability teams have a clear record.</p><h2>Four core services</h2><ul><li><strong>ITAD &amp; Asset Buyback:</strong> audit, valuation, reconciliation and compliant disposition.</li><li><strong>Secure Data Destruction:</strong> software sanitisation, degaussing and physical destruction with serial-wise records.</li><li><strong>E-Waste Recycling:</strong> controlled dismantling, segregation and material recovery at our Patas facility.</li><li><strong>EPR Documentation:</strong> recycling certificates, disposal records and CPCB EPR portal-aligned support.</li></ul><p>Specialist services may be scoped per engagement, including solar-panel recycling, carbon and Net Zero support, and SEZ/STPI documentation.</p>',
            'seo_title' => 'E-Waste Recycling & ITAD Services in Pune | Van Regen',
            'seo_description' => 'Explore Van Regen services: ITAD and asset buyback, secure data destruction, e-waste recycling and EPR documentation for businesses and institutions.',
        ),
        'industries' => array(
            'title' => 'Industries We Serve',
            'summary' => 'Sector-specific IT asset disposition, secure data destruction and responsible recycling programmes.',
            'content' => '<h2>Every industry retires technology differently.</h2><p>A bank manages customer records, a hospital manages patient data, and a factory manages mixed equipment at scale. Van Regen adapts the programme to the operating, security and documentation needs of each sector.</p><h2>Industry coverage</h2><ul><li>IT &amp; ITES</li><li>Banking &amp; Financial Services</li><li>Manufacturing</li><li>Telecom &amp; Data Centers</li><li>Healthcare &amp; Pharmaceuticals</li><li>Education &amp; Institutions</li></ul><p>On-site destruction is available for all industries, subject to the agreed project scope. Van Regen is also registered on GeM for eligible public-sector buyers.</p>',
            'seo_title' => 'Industries We Serve | E-Waste Recycling & ITAD | Van Regen',
            'seo_description' => 'Explore Van Regen ITAD, data destruction and e-waste recycling programmes for IT, finance, manufacturing, telecom, healthcare and education.',
        ),
        'about-us' => array(
            'title' => 'About Van Regen',
            'summary' => 'E-waste recycling and IT asset disposition, with secure handling and traceable documentation.',
            'content' => '<h2>Why we exist.</h2><p>Van Regen Private Limited is an e-waste recycling and IT asset disposition company based at Patas, Daund, Pune. It operates under an MPCB Consent to Operate and runs an 80,000 sq ft facility with approved annual e-waste recycling capacity of 20,000 MT.</p><h2>Mission</h2><p>To help organizations retire technology safely and return materials to the economy responsibly.</p><h2>Vision</h2><p>A future where no data or material is lost to irresponsible disposal.</p><h2>Values</h2><p>Security first · Transparency in every step · Compliance without shortcuts · Respect for people and community.</p>',
            'seo_title' => 'About Van Regen | E-Waste Recycling & ITAD, Pune',
            'seo_description' => 'Van Regen Private Limited provides secure IT asset disposition and MPCB-authorised e-waste recycling from its Patas, Pune facility.',
        ),
        'sustainability' => array(
            'title' => 'Sustainability',
            'summary' => 'Closing the loop on electronics through regulated processing, material recovery and documented outcomes.',
            'content' => '<h2>Closing the loop on electronics.</h2><p>Electronic waste can carry risks to health, data and the environment when it enters informal channels. Van Regen offers a regulated path: segregate, secure, dismantle, recover and document.</p><h2>Our commitments</h2><ol><li><strong>Recycle responsibly.</strong> Process eligible material at an authorised facility.</li><li><strong>Document every step.</strong> Give clients records they can verify.</li><li><strong>Share the benefit.</strong> Technology inclusion is planned, subject to device suitability and programme arrangements.</li></ol><p>Van Regen publishes processed-volume, recycling and emissions claims only when supported by records, a reporting period and an approved method.</p>',
            'seo_title' => 'Sustainability & Circular Economy | Van Regen',
            'seo_description' => 'Learn how Van Regen supports responsible e-waste processing, material recovery, circularity and documented sustainability outcomes.',
        ),
        'resources' => array(
            'title' => 'Resources',
            'summary' => 'Knowledge for responsible technology retirement, data security and e-waste compliance.',
            'content' => '<h2>Knowledge for responsible technology retirement.</h2><p>Explore practical guidance for IT, procurement, facilities, sustainability and compliance teams.</p><h2>Resource areas</h2><ul><li><strong>Blog &amp; Articles:</strong> ITAD, data security, e-waste compliance, circular economy and industry guidance.</li><li><strong>Guides &amp; Whitepapers:</strong> coming soon while the final documents complete legal and technical review.</li><li><strong>FAQs:</strong> direct answers about equipment, pickup, proof, data destruction, costs and project timelines.</li></ul>',
            'seo_title' => 'Resources: E-Waste, ITAD & Data Security Guides | Van Regen',
            'seo_description' => 'Read Van Regen articles, FAQs and upcoming guides for responsible IT asset disposition, data destruction and e-waste compliance.',
        ),
    );
    foreach ($content_pages as $path => $record) {
        $page = get_page_by_path($path, OBJECT, 'page');
        if (!$page) {
            error_log('Van Regen: content kit page is missing: ' . $path);
            $succeeded = false;
            continue;
        }
        $updated = wp_update_post(array(
            'ID' => $page->ID,
            'post_title' => $record['title'],
            'post_content' => wp_kses_post($record['content']),
        ), true);
        if (!vanregen_content_write_succeeded($updated, 'apply overview content ' . $path)) {
            $succeeded = false;
            continue;
        }
        update_post_meta($page->ID, 'vanregen_page_summary', $record['summary']);
        update_post_meta($page->ID, 'vanregen_seo_title', $record['seo_title']);
        update_post_meta($page->ID, 'vanregen_seo_description', $record['seo_description']);
    }

    $detail_pages = array(
        'industries/it-ites' => '<h2>Keep your refresh cycle moving without leaving data behind.</h2><p>IT and ITES organizations replace equipment frequently, and retired devices may still contain client code, credentials, project information or support records. Van Regen structures pickups around refresh calendars, asset registers and client evidence requirements.</p><h2>Common requirements</h2><ul><li>Frequent device refresh cycles across offices and delivery centres.</li><li>Client contracts requiring proof of data destruction.</li><li>Serial-level asset records that can be reconciled after processing.</li><li>Buyback assessment for eligible equipment.</li></ul><h2>How Van Regen responds</h2><p>We coordinate pickup, tag assets by serial number, apply the agreed destruction method and provide records suitable for internal and client review. Security requirements and documentation formats are agreed before work begins.</p>',
        'industries/banking-financial-services' => '<h2>When the data is sensitive, disposal must be controlled.</h2><p>Banks, NBFCs, insurers and brokers manage confidential customer and transaction information across head offices, branches and data centres. Van Regen provides tracked handling and serial-wise records for the disposition of eligible IT assets.</p><h2>Common requirements</h2><ul><li>Customer or account data on drives and endpoints.</li><li>Internal-audit evidence for asset disposal.</li><li>Complete chain-of-custody and asset reconciliation.</li><li>On-site or witnessed destruction where required by the agreed scope.</li></ul><h2>Control framework</h2><p>Assets are identified and collected under tracked custody. Software sanitisation, degaussing or physical destruction is selected according to media type, sensitivity and project requirements. Completion records connect serial numbers, methods and dates.</p>',
        'industries/manufacturing' => '<h2>Clear the plant floor and storeroom responsibly.</h2><p>Manufacturing locations accumulate office IT, production-line computers, controllers, UPS units, batteries, cabling and eligible industrial scrap. Van Regen can scope mixed material streams before collection and processing.</p><h2>Common requirements</h2><ul><li>Mixed electronic, battery, cable and industrial material.</li><li>Large-volume clearances during plant upgrades.</li><li>Segregation of hazardous or restricted items.</li><li>Records for environmental and asset-management review.</li></ul><h2>Data still matters</h2><p>Control-system computers may contain proprietary configurations or process information. Where applicable, data destruction is included in the project plan alongside material recovery.</p>',
        'industries/telecom-data-centers' => '<h2>Retire network and server equipment with confidence.</h2><p>Network upgrades and data-centre migrations release high-value, sensitive equipment on tight schedules. Van Regen supports project planning, inventory, pickup, media destruction, processing and final reporting.</p><h2>Common requirements</h2><ul><li>Servers, storage, switches, routers and network equipment.</li><li>Bulk batteries, power equipment and cabling.</li><li>Planned rack removal or on-site decommissioning.</li><li>Asset-level records and controlled project windows.</li></ul><h2>Project approach</h2><p>Activities are coordinated with your operations team. Equipment is inventoried, storage media is handled to the agreed security requirement, and eligible recoverable material follows an authorised pathway.</p>',
        'industries/healthcare-pharmaceuticals' => '<h2>Protect patient data. Protect the environment.</h2><p>Hospitals, clinics, laboratories and pharmaceutical companies use equipment that may store personal, clinical, trial or research information. Disposal therefore requires security as well as responsible material handling.</p><h2>Common requirements</h2><ul><li>Patient and trial data on computers, servers and portable storage.</li><li>Smaller, repeated pickups across departments or sites.</li><li>Documentation for internal audit and information-security review.</li><li>Collection of eligible healthcare, laboratory and IT equipment.</li></ul><h2>Van Regen support</h2><p>Projects can combine scheduled collection, agreed data-destruction methods, serial-wise records and recycling of eligible equipment, subject to material review.</p>',
        'industries/education-institutions' => '<h2>Learning continues, even when devices retire.</h2><p>Schools, colleges and universities manage ageing computer laboratories, staff systems and examination or administrative equipment. Van Regen arranges practical campus clearances with clear records and secure data handling.</p><h2>How we help</h2><ul><li>Coordinated pickup from campuses or institutional sites.</li><li>Data destruction for administrative and examination systems.</li><li>Asset value assessment through buyback.</li><li>Documentation for institutional asset and audit records.</li></ul><p><strong>Technology inclusion:</strong> assessment and potential donation of suitable devices is a coming-soon programme, subject to device suitability and programme arrangements.</p>',
        'about-us/our-story' => '<h2>Why we exist.</h2><p>Van Regen Private Limited is an e-waste recycling and IT asset disposition company based at Patas, Daund, Pune. It was incorporated on 3 February 2026 and operates under an MPCB Consent to Operate.</p><p>The company was created to give organisations a partner that can combine secure data handling, regulated processing and records that support audit and internal review. The 80,000 sq ft facility has approved annual e-waste recycling capacity of 20,000 MT.</p><h2>Mission</h2><p>Help organisations retire technology safely and return materials to the economy responsibly.</p><h2>Vision</h2><p>A future where no data or material is lost to irresponsible disposal.</p><h2>Values</h2><p>Security first · Transparency in every step · Compliance without shortcuts · Respect for people and community.</p>',
        'about-us/leadership' => '<h2>The people behind Van Regen.</h2><h3>Ranjit Dattatray Kate — Co-Founder &amp; CEO</h3><p>A civil engineer with an infrastructure execution background through RK Infracon, Ranjit brings an execution-focused approach to Van Regen’s plant and projects. He leads the company’s work to build an accountable service for enterprise e-waste.</p><h3>Omkar Dattatray Nimbalkar — Co-Founder &amp; Director</h3><p>Omkar holds a B.E. in Mechanical Engineering and has experience across industrial financial consulting, government liaison and e-waste recycling. His technical, financial and regulatory exposure informs operational planning and enterprise engagement.</p>',
        'about-us/compliance-and-authorizations' => '<h2>Compliance you can verify.</h2><p>Trust in responsible recycling comes from current evidence. Supporting documents are available to clients through the appropriate review process.</p><ul><li><strong>MPCB Consent to Operate:</strong> UAN MPCB-CONSENT-0000293890, granted 05 October 2026, valid until 31 August 2031.</li><li><strong>Approved capacities:</strong> 20,000 MT per year e-waste recycling; 1,000 MT per year refurbishment; 1,000 MT per year aluminium and copper cable peeling. These are approved capacities, not volumes processed.</li><li><strong>Company identity:</strong> CIN U38210PN2026PTC251532; GSTIN 27AALCV8512G1Z1.</li></ul><p>Certification, registration and authorisation details are published only when current supporting documents are available for verification.</p>',
        'about-us/our-process' => '<h2>A process you can follow from start to finish.</h2><ol><li>Enquiry and assessment</li><li>Scheduling and pickup</li><li>Tagging and inventory</li><li>Data destruction</li><li>Dismantling and material recovery</li><li>Documentation and closure</li></ol><p>The typical closure target is up to 15 working days, subject to project scope.</p><h2>Facility capability</h2><p>Shredding · magnetic and eddy-current separation · cable stripping and granulation · PCB processing · baling · air and dust extraction · CCTV · controlled storage · 2,000 LPD effluent treatment plant.</p>',
        'about-us/careers' => '<h2>Build a career that matters.</h2><p>There are no open roles right now. If you would like to be considered for future operations, technical, sales or compliance opportunities, send your CV to <a href="mailto:pooja.t@vanregen.in">pooja.t@vanregen.in</a> or <a href="mailto:shiv.m@vanregen.in">shiv.m@vanregen.in</a>.</p>',
        'sustainability/circular-economy' => '<h2>From take-make-dispose to recover-and-renew.</h2><p>Van Regen applies circular principles through sorting, segregation, in-house dismantling and routing residual fractions to authorised downstream treatment. Hazardous items such as batteries are identified first, while plastics, ferrous and non-ferrous metals and circuit boards are separated for eligible recovery pathways.</p><p>Batch-level documentation connects collected assets with the agreed processing outcome.</p>',
        'sustainability/environmental-impact' => '<h2>What we measure, and how.</h2><p>Van Regen reports impact only when the result can be supported by project records. The plant includes air and dust extraction and a 2,000 LPD effluent treatment plant. Carbon and Net Zero support may be scoped with clients on request.</p><p>We do not publish unsupported claims such as “100% green” or “zero waste.” Processed-volume, recovery and emissions figures require a defined period, source records and a stated method.</p>',
        'sustainability/technology-inclusion' => '<h2>A device finished with you can start something for someone else.</h2><p>This programme is coming soon. Van Regen plans to assess suitable reusable devices for secure refurbishment and potential donation to government schools, subject to device suitability, data-security requirements and programme arrangements.</p><p>Contact Van Regen to register interest and receive an update when the programme launches.</p>',
        'resources/guides' => '<h2>Guides &amp; Whitepapers</h2><p>This section is coming soon while the final PDFs, legal and technical review, and open-or-gated download decision are completed.</p><ul><li>The IT Asset Retirement Checklist</li><li>The Data Destruction Guide</li><li>E-Waste Compliance Guide for Indian Businesses</li><li>ITAD Vendor Evaluation Scorecard</li><li>Circular Economy for Corporate IT</li></ul>',
        'resources/faqs' => '<h2>Frequently asked questions.</h2><h3>What equipment can Van Regen handle?</h3><p>IT devices, non-IT devices, batteries, and industrial and steel waste. Acceptance is confirmed for each engagement.</p><h3>How is data destroyed?</h3><p>Methods can include software sanitisation, degaussing or physical destruction, depending on the media and agreed requirement.</p><h3>Will I receive proof?</h3><p>Yes. Serial-wise sanitisation or destruction records and disposition reporting are provided as agreed.</p><h3>How does pickup work?</h3><p>Share the equipment list and location. We schedule the pickup, tag and weigh eligible equipment and issue a handover record.</p><h3>What does it cost?</h3><p>Cost depends on equipment type, quantity, location and selected services. Eligible working equipment may have buyback value. Pickup is free for quantities of 30 kg and above, subject to confirmation.</p><h3>How long does a project take?</h3><p>The typical closure target is up to 15 working days, subject to project scope.</p>',
    );
    foreach ($detail_pages as $path => $content) {
        $page = get_page_by_path($path, OBJECT, 'page');
        if (!$page) {
            error_log('Van Regen: content kit detail page is missing: ' . $path);
            $succeeded = false;
            continue;
        }
        if (!vanregen_content_write_succeeded(wp_update_post(array('ID' => $page->ID, 'post_content' => wp_kses_post($content)), true), 'apply detail content ' . $path)) {
            $succeeded = false;
            continue;
        }
        if (trim((string) get_post_meta($page->ID, 'vanregen_page_summary', true)) === '') {
            update_post_meta($page->ID, 'vanregen_page_summary', trim(wp_strip_all_tags(substr($content, 0, 320))));
        }
    }

    $removed_paths = array('resources/news', 'case-studies', 'news', 'blog', 'faqs');
    foreach ($removed_paths as $path) {
        $page = get_page_by_path($path, OBJECT, 'page');
        if ($page && $page->post_status === 'publish'
            && !vanregen_content_write_succeeded(wp_update_post(array('ID' => $page->ID, 'post_status' => 'draft'), true), 'retire legacy page ' . $path)) {
            $succeeded = false;
        }
    }
    $approved_navigation = array(
        'primary' => array('/', '/services/', '/industries/', '/about-us/', '/sustainability/', '/resources/', '/contact/'),
        'industries' => array('/industries/it-ites/', '/industries/banking-financial-services/', '/industries/manufacturing/', '/industries/telecom-data-centers/', '/industries/healthcare-pharmaceuticals/', '/industries/education-institutions/'),
        'about-us' => array('/about-us/our-story/', '/about-us/leadership/', '/about-us/compliance-and-authorizations/', '/about-us/our-process/', '/about-us/careers/'),
        'sustainability' => array('/sustainability/circular-economy/', '/sustainability/environmental-impact/', '/sustainability/technology-inclusion/'),
        'resources' => array('/resources/blog/', '/resources/guides/', '/resources/faqs/'),
    );
    foreach (get_posts(array('post_type' => 'vr_nav_item', 'post_status' => array('publish', 'draft', 'private'), 'numberposts' => -1)) as $nav_item) {
        $group = (string) get_post_meta($nav_item->ID, 'vanregen_nav_group', true);
        $path = (string) wp_parse_url((string) get_post_meta($nav_item->ID, 'vanregen_nav_url', true), PHP_URL_PATH);
        $site_path = trim((string) wp_parse_url(home_url('/'), PHP_URL_PATH), '/');
        if ($site_path && strpos($path, '/' . $site_path . '/') === 0) {
            $path = substr($path, strlen($site_path) + 1);
            $path = '/' . ltrim($path, '/');
        }
        if (isset($approved_navigation[$group]) && !in_array($path, $approved_navigation[$group], true)) {
            if (!vanregen_content_write_succeeded(wp_update_post(array('ID' => $nav_item->ID, 'post_status' => 'draft'), true), 'retire legacy navigation item ' . $nav_item->ID)) {
                $succeeded = false;
            }
        }
    }
    if ($succeeded) {
        update_option('vanregen_final_content_kit_version', $version, false);
    }
    flush_rewrite_rules(false);
}
add_action('init', 'vanregen_apply_final_content_kit', 31);

function vanregen_repair_resource_page_paths() {
    $version = '2026-12-10-resource-paths-1';
    if (get_option('vanregen_resource_paths_version') === $version) {
        return;
    }

    $resources = get_page_by_path('resources', OBJECT, 'page');
    if (!$resources) {
        return;
    }

    $succeeded = true;
    foreach (array('blog', 'faqs') as $slug) {
        if (get_page_by_path('resources/' . $slug, OBJECT, 'page')) {
            continue;
        }
        $legacy = get_page_by_path($slug, OBJECT, 'page');
        if (!$legacy) {
            continue;
        }
        $updated = wp_update_post(array(
            'ID' => $legacy->ID,
            'post_parent' => $resources->ID,
            'post_status' => 'publish',
        ), true);
        if (is_wp_error($updated) || !$updated) {
            $message = is_wp_error($updated) ? $updated->get_error_message() : 'WordPress returned no updated page ID.';
            error_log(sprintf('Van Regen: unable to move resource page "%s": %s', $slug, $message));
            $succeeded = false;
        }
    }

    if ($succeeded) {
        update_option('vanregen_resource_paths_version', $version, false);
    }
}
// Move existing records before the page seeder creates missing canonical pages.
add_action('init', 'vanregen_repair_resource_page_paths', 17);

function vanregen_repair_faq_navigation() {
    $version = '2026-12-10-faq-navigation-1';
    if (get_option('vanregen_faq_navigation_version') === $version) {
        return;
    }
    $page = get_page_by_path('resources/faqs', OBJECT, 'page');
    if (!$page || $page->post_status !== 'publish') {
        return;
    }
    $succeeded = true;
    $items = get_posts(array(
        'post_type' => 'vr_nav_item',
        'post_status' => array('publish', 'draft'),
        'title' => 'FAQs',
        'numberposts' => -1,
    ));
    foreach ($items as $item) {
        if (get_post_meta($item->ID, 'vanregen_nav_group', true) !== 'resources'
            || rtrim((string) get_post_meta($item->ID, 'vanregen_nav_url', true), '/') !== rtrim(home_url('/faqs/'), '/')) {
            continue;
        }
        if (!vanregen_content_write_succeeded(wp_update_post(array('ID' => $item->ID, 'post_status' => 'publish'), true), 'restore FAQ navigation')) {
            $succeeded = false;
            continue;
        }
        update_post_meta($item->ID, 'vanregen_nav_url', home_url('/resources/faqs/'));
        if (get_post_meta($item->ID, 'vanregen_nav_url', true) !== home_url('/resources/faqs/')) {
            error_log('Van Regen: unable to update the FAQ navigation URL.');
            $succeeded = false;
        }
    }
    if ($succeeded) {
        update_option('vanregen_faq_navigation_version', $version, false);
    }
}
add_action('init', 'vanregen_repair_faq_navigation', 34);

function vanregen_seed_pickup_form_copy() {
    if (get_option('vanregen_pickup_form_copy_version') === '1') {
        return;
    }
    $page = get_page_by_path('request-a-pickup', OBJECT, 'page');
    if (!$page) {
        return;
    }
    foreach (array(
        'vanregen_contact_heading' => 'Tell us what you need to retire.',
        'vanregen_contact_description' => 'Share a few details and we will reply with a plan and quote within 24 hours.',
    ) as $key => $value) {
        if (!metadata_exists('post', $page->ID, $key) && !add_post_meta($page->ID, $key, $value, true)) {
            error_log('Van Regen: unable to seed pickup form copy: ' . $key);
            return;
        }
    }
    update_option('vanregen_pickup_form_copy_version', '1', false);
}
add_action('init', 'vanregen_seed_pickup_form_copy', 34);

function vanregen_retire_redirected_page_aliases() {
    $version = '2026-12-10-page-aliases-1';
    if (get_option('vanregen_page_aliases_version') === $version) {
        return;
    }
    $succeeded = true;
    foreach (array(
        'contact-us' => 'contact',
        'contact-quote' => 'request-a-pickup',
        'request-a-quote' => 'request-a-pickup',
        'industries/education' => 'industries/education-institutions',
        'projects' => 'resources',
    ) as $legacy_path => $canonical_path) {
        $legacy = get_page_by_path($legacy_path, OBJECT, 'page');
        if (!$legacy || $legacy->post_status !== 'publish') {
            continue;
        }
        $canonical = get_page_by_path($canonical_path, OBJECT, 'page');
        if (!$canonical || $canonical->post_status !== 'publish') {
            error_log('Van Regen: cannot retire redirected page without its published destination: ' . $canonical_path);
            $succeeded = false;
            continue;
        }
        if (!vanregen_content_write_succeeded(wp_update_post(array('ID' => $legacy->ID, 'post_status' => 'draft'), true), 'retire redirected page ' . $legacy_path)) {
            $succeeded = false;
        }
    }
    if ($succeeded) {
        update_option('vanregen_page_aliases_version', $version, false);
    }
}
add_action('init', 'vanregen_retire_redirected_page_aliases', 35);

function vanregen_restore_canonical_service_videos() {
    if (get_option('vanregen_canonical_service_videos_version') === '1') {
        return;
    }

    $succeeded = true;
    foreach (array(
        'itad-asset-buyback' => 'itad-and-asset-buyback',
        'data-destruction' => 'secure-data-destruction',
    ) as $legacy_slug => $canonical_slug) {
        $legacy = get_page_by_path($legacy_slug, OBJECT, 'services');
        $canonical = get_page_by_path($canonical_slug, OBJECT, 'services');
        if (!$legacy || !$canonical || $canonical->post_status !== 'publish') {
            continue;
        }
        $video = (string) get_post_meta($legacy->ID, 'vanregen_page_hero_video_url', true);
        if ($video === '' || metadata_exists('post', $canonical->ID, 'vanregen_page_hero_video_url')
            || metadata_exists('post', $canonical->ID, 'vanregen_page_hero_image_url')) {
            continue;
        }
        if (!add_post_meta($canonical->ID, 'vanregen_page_hero_video_url', wp_slash($video), true)) {
            error_log('Van Regen: unable to restore the saved service hero video for ' . $canonical_slug);
            $succeeded = false;
        }
    }
    if ($succeeded) {
        update_option('vanregen_canonical_service_videos_version', '1', false);
    }
}
add_action('init', 'vanregen_restore_canonical_service_videos', 36);

function vanregen_retire_header_contact_navigation() {
    if (get_option('vanregen_header_contact_navigation_version') === '1') {
        return;
    }

    $succeeded = true;
    $items = get_posts(array(
        'post_type' => 'vr_nav_item',
        'post_status' => 'publish',
        'numberposts' => -1,
    ));
    foreach ($items as $item) {
        if (get_post_meta($item->ID, 'vanregen_nav_group', true) !== 'primary'
            || rtrim((string) get_post_meta($item->ID, 'vanregen_nav_url', true), '/') !== rtrim(home_url('/contact/'), '/')) {
            continue;
        }
        if (!vanregen_content_write_succeeded(wp_update_post(array('ID' => $item->ID, 'post_status' => 'draft'), true), 'retire header Contact navigation')) {
            $succeeded = false;
        }
    }
    if ($succeeded) {
        update_option('vanregen_header_contact_navigation_version', '1', false);
    }
}
add_action('init', 'vanregen_retire_header_contact_navigation', 37);

function vanregen_correct_contact_page_address() {
    if (get_option('vanregen_contact_page_address_spelling_version') === '1') {
        return;
    }

    $found = false;
    $succeeded = true;
    foreach (array('contact', 'request-a-pickup', 'contact-quote') as $path) {
        $page = get_page_by_path($path, OBJECT, 'page');
        if (!$page) {
            continue;
        }
        $found = true;
        $updates = array('ID' => $page->ID);
        foreach (array('post_content', 'post_excerpt') as $field) {
            $corrected = preg_replace('/\bPlant Gat\b/', 'Plant Gate', $page->$field);
            if ($corrected !== $page->$field) {
                $updates[$field] = $corrected;
            }
        }
        if (count($updates) > 1
            && !vanregen_content_write_succeeded(wp_update_post(wp_slash($updates), true), 'correct contact page address')) {
            $succeeded = false;
        }
        $summary = (string) get_post_meta($page->ID, 'vanregen_page_summary', true);
        $corrected_summary = preg_replace('/\bPlant Gat\b/', 'Plant Gate', $summary);
        if ($corrected_summary !== $summary) {
            update_post_meta($page->ID, 'vanregen_page_summary', wp_slash($corrected_summary));
            if (get_post_meta($page->ID, 'vanregen_page_summary', true) !== $corrected_summary) {
                error_log('Van Regen: unable to correct the contact page address summary.');
                $succeeded = false;
            }
        }
    }
    if ($found && $succeeded) {
        update_option('vanregen_contact_page_address_spelling_version', '1', false);
    }
}
add_action('init', 'vanregen_correct_contact_page_address', 38);

function vanregen_refresh_rewrite_rules() {
    $rewrite_version = '2026-12-10-service-routes-3';
    if (get_option('vanregen_rewrite_version') === $rewrite_version) {
        return;
    }
    flush_rewrite_rules(false);
    update_option('vanregen_rewrite_version', $rewrite_version, false);
}
add_action('init', 'vanregen_refresh_rewrite_rules', 99);

function vanregen_register_inquiry_route() {
    register_rest_route('vanregen/v1', '/inquiries', array(
        'methods' => WP_REST_Server::CREATABLE,
        'permission_callback' => '__return_true',
        'callback' => 'vanregen_create_inquiry',
    ));
    register_rest_route('vanregen/v1', '/site-content', array(
        'methods' => WP_REST_Server::READABLE,
        'permission_callback' => '__return_true',
        'callback' => 'vanregen_rest_site_content',
        'args' => array(
            'page' => array('type' => 'integer', 'default' => 1, 'minimum' => 1),
            'per_page' => array('type' => 'integer', 'default' => 200, 'minimum' => 1, 'maximum' => 200),
        ),
    ));
    register_rest_route('vanregen/v1', '/site-content/missing', array(
        'methods' => WP_REST_Server::READABLE,
        'permission_callback' => function() {
            return current_user_can('manage_options');
        },
        'callback' => 'vanregen_rest_missing_content',
    ));
}
add_action('rest_api_init', 'vanregen_register_inquiry_route');
add_action('rest_api_init', 'vanregen_register_impact_metrics_meta');

function vanregen_rest_content_status($post) {
    if ($post->post_status !== 'publish') {
        return $post->post_status === 'draft' ? 'draft' : 'inactive';
    }
    $explicit = sanitize_key((string) get_post_meta($post->ID, 'vanregen_content_status', true));
    if (in_array($explicit, array('draft', 'content_required', 'review_required', 'inactive'), true)) {
        return $explicit;
    }
    $content = trim(wp_strip_all_tags($post->post_content));
    return $content === '' ? 'content_required' : 'published';
}

function vanregen_rest_media_data($attachment_id) {
    $attachment_id = absint($attachment_id);
    if (!$attachment_id) {
        return null;
    }
    $url = wp_get_attachment_url($attachment_id);
    return $url ? array(
        'id' => $attachment_id,
        'url' => esc_url_raw($url),
        'alt_text' => (string) get_post_meta($attachment_id, '_wp_attachment_image_alt', true),
    ) : null;
}

function vanregen_rest_serialize_post($post) {
    $robots = (string) get_post_meta($post->ID, 'vanregen_seo_robots', true);
    if ($robots === '') {
        $settings = vanregen_get_site_seo_settings();
        $robots = $settings['default_robots'];
    }
    $seo = array(
        'seo_title' => (string) get_post_meta($post->ID, 'vanregen_seo_title', true),
        'meta_description' => (string) get_post_meta($post->ID, 'vanregen_seo_description', true),
        'canonical_url' => (string) get_post_meta($post->ID, 'vanregen_seo_canonical_url', true),
        'focus_keyword' => (string) get_post_meta($post->ID, 'vanregen_seo_focus_keyword', true),
        'og_title' => (string) get_post_meta($post->ID, 'vanregen_seo_social_title', true),
        'og_description' => (string) get_post_meta($post->ID, 'vanregen_seo_social_description', true),
        'og_image' => (string) get_post_meta($post->ID, 'vanregen_seo_social_image_url', true),
        'robots_index' => strpos($robots, 'noindex') === false,
        'robots_follow' => strpos($robots, 'nofollow') === false,
    );
    if ($seo['canonical_url'] === '') {
        $seo['canonical_url'] = get_permalink($post);
    }
    $featured = vanregen_rest_media_data(get_post_thumbnail_id($post));
    $gallery = array_merge(
        vanregen_project_gallery_urls(vanregen_sanitize_project_gallery(get_post_meta($post->ID, 'vanregen_project_gallery', true))),
        vanregen_sanitize_project_gallery(get_post_meta($post->ID, 'vanregen_projects_gallery', true)),
        array_column(vanregen_sanitize_hero_gallery(get_post_meta($post->ID, 'vanregen_hero_gallery', true)), 'url')
    );
    return array(
        'id' => (int) $post->ID,
        'post_type' => $post->post_type,
        'title' => wp_specialchars_decode(wp_strip_all_tags(get_the_title($post)), ENT_QUOTES),
        'slug' => $post->post_name,
        'url' => get_permalink($post),
        'status' => vanregen_rest_content_status($post),
        'publication_status' => $post->post_status,
        'excerpt' => $post->post_excerpt ? wp_strip_all_tags($post->post_excerpt) : null,
        'hero' => array(
            'heading' => (string) get_post_meta($post->ID, 'vanregen_page_hero_heading', true) ?: null,
            'description' => (string) get_post_meta($post->ID, 'vanregen_page_summary', true) ?: null,
            'media_url' => (string) (get_post_meta($post->ID, 'vanregen_page_hero_image_url', true) ?: get_post_meta($post->ID, 'vanregen_page_hero_video_url', true)) ?: null,
        ),
        'sections' => array(
            array(
                'section_type' => 'content',
                'sort_order' => 1,
                'body' => apply_filters('the_content', $post->post_content),
            ),
        ),
        'featured_image' => $featured,
        'gallery' => array_values(array_unique($gallery)),
        'related' => array(
            'services' => array_values(array_filter(array_map('absint', (array) get_post_meta($post->ID, 'vanregen_related_service_ids', true)))),
            'industries' => array_values(array_filter(array_map('absint', (array) get_post_meta($post->ID, 'vanregen_related_industry_ids', true)))),
        ),
        'seo' => $seo,
        'published_at' => get_post_time(DATE_ATOM, true, $post),
        'updated_at' => get_post_modified_time(DATE_ATOM, true, $post),
        'sort_order' => (int) $post->menu_order,
    );
}

function vanregen_rest_navigation_export() {
    $navigation = function_exists('vanregen_primary_navigation') && function_exists('vanregen_frontend_page_urls')
        ? vanregen_primary_navigation(vanregen_frontend_page_urls())
        : array();
    $items = array();
    $position = 0;
    foreach ($navigation as $parent) {
        $position++;
        $items[] = array(
            'id' => (string) $parent['id'],
            'parent_id' => null,
            'label' => wp_specialchars_decode(wp_strip_all_tags($parent['title']), ENT_QUOTES),
            'slug' => trim((string) wp_parse_url($parent['url'], PHP_URL_PATH), '/'),
            'url' => $parent['url'],
            'menu_group' => 'header',
            'sort_order' => $position,
            'is_active' => true,
            'open_in_new_tab' => ($parent['target'] ?? '') === '_blank',
        );
        foreach (($parent['children'] ?? array()) as $child_position => $child) {
            $items[] = array(
                'id' => (string) $child['id'],
                'parent_id' => (string) $parent['id'],
                'label' => wp_specialchars_decode(wp_strip_all_tags($child['title']), ENT_QUOTES),
                'slug' => trim((string) wp_parse_url($child['url'], PHP_URL_PATH), '/'),
                'url' => $child['url'],
                'menu_group' => 'header',
                'sort_order' => $child_position + 1,
                'is_active' => true,
                'open_in_new_tab' => ($child['target'] ?? '') === '_blank',
            );
        }
    }
    return $items;
}

function vanregen_get_frontend_copy() {
    $home_id = (int) get_option('page_on_front');
    $keys = array(
        'companyName' => 'global_company_name',
        'brandName' => 'global_brand_name',
        'brandTagline' => 'global_brand_tagline',
        'toplineDescriptor' => 'global_topline_descriptor',
        'footerStatement' => 'global_footer_statement',
        'footerCta' => 'global_footer_cta',
        'footerCredit' => 'global_footer_credit',
        'footerCtaEyebrow' => 'home_cta_eyebrow',
        'footerCtaHeading' => 'home_cta_heading',
        'footerCtaButton' => 'home_cta_button',
    );
    $copy = array();
    foreach ($keys as $key => $meta_key) {
        if ($home_id && metadata_exists('post', $home_id, 'vanregen_' . $meta_key)) {
            $copy[$key] = (string) get_post_meta($home_id, 'vanregen_' . $meta_key, true);
        }
    }
    return $copy;
}

function vanregen_legal_navigation() {
    $items = array();
    foreach (array('privacy-policy', 'terms-of-use', 'disclaimer', 'sitemap') as $slug) {
        $post = get_page_by_path($slug, OBJECT, 'page');
        if ($post && $post->post_status === 'publish') {
            $items[] = array(
                'id' => $post->ID,
                'title' => wp_specialchars_decode(get_the_title($post), ENT_QUOTES),
                'url' => get_permalink($post),
            );
        }
    }
    return $items;
}

function vanregen_rest_site_content(WP_REST_Request $request) {
    $settings = vanregen_get_site_seo_settings();
    $home = get_post((int) get_option('page_on_front')) ?: get_page_by_path('home', OBJECT, 'page');
    $contact = get_page_by_path('contact', OBJECT, 'page') ?: get_page_by_path('contact-us', OBJECT, 'page');
    $page = (int) ($request->get_param('page') ?? 1);
    $per_page = (int) ($request->get_param('per_page') ?? 200);
    $query = new WP_Query(array(
        'post_type' => array('page', 'services', 'projects', 'post'),
        'post_status' => 'publish',
        'posts_per_page' => $per_page,
        'paged' => $page,
        'orderby' => array('menu_order' => 'ASC', 'date' => 'DESC', 'ID' => 'DESC'),
    ));
    if ($page > max(1, (int) $query->max_num_pages)) {
        return new WP_Error('rest_post_invalid_page_number', __('The requested content page does not exist.', 'vanregen-content'), array('status' => 400));
    }
    $response = rest_ensure_response(array(
        'site' => array(
            'name' => $settings['site_name'],
            'legal_name' => $settings['organization_legal_name'],
            'tagline' => $home ? ((string) get_post_meta($home->ID, 'vanregen_global_brand_tagline', true) ?: 'Not the End. A New Beginning.') : null,
            'base_url' => home_url('/'),
            'copy' => vanregen_get_frontend_copy(),
            'legal_navigation' => vanregen_legal_navigation(),
            'logo' => function_exists('vanregen_brand_logo') ? vanregen_brand_logo() : null,
            'contact' => array(
                'address' => $settings['organization_address'] ?: null,
                'email' => $settings['organization_email'] ?: null,
                'phone' => $settings['organization_phone'] ?: null,
                'emails' => array_values(array_unique(array_filter(array_map('sanitize_email', array_merge(
                    array($settings['organization_email']),
                    $contact ? preg_split('/\r\n|\r|\n/', (string) get_post_meta($contact->ID, 'vanregen_contact_emails', true)) : array()
                ))))),
                'phones' => array_values(array_unique(array_filter(array_map('trim', array_merge(
                    array((string) $settings['organization_phone']),
                    $contact ? preg_split('/\r\n|\r|\n/', (string) get_post_meta($contact->ID, 'vanregen_contact_phones', true)) : array()
                ))))),
                'privacy_notice' => $contact ? ((string) get_post_meta($contact->ID, 'vanregen_contact_privacy_note', true) ?: null) : null,
            ),
            'social' => array_values(array_filter(array(
                'linkedin' => $settings['linkedin_url'] ?? '',
                'youtube' => $settings['youtube_url'] ?? '',
                'instagram' => $settings['instagram_url'] ?? '',
                'whatsapp' => $settings['whatsapp_url'] ?? '',
            ))),
        ),
        'navigation' => vanregen_rest_navigation_export(),
        'pages' => array_map('vanregen_rest_serialize_post', $query->posts),
        'pagination' => array(
            'page' => $page,
            'per_page' => $per_page,
            'total' => (int) $query->found_posts,
            'total_pages' => (int) $query->max_num_pages,
        ),
    ));
    $response->header('X-WP-Total', (int) $query->found_posts);
    $response->header('X-WP-TotalPages', (int) $query->max_num_pages);
    return $response;
}

function vanregen_rest_missing_content() {
    $report = array();
    $posts = get_posts(array(
        'post_type' => array('page', 'services', 'projects', 'post'),
        'post_status' => array('publish', 'draft', 'pending', 'private', 'future'),
        'numberposts' => -1,
    ));
    foreach ($posts as $post) {
        $issues = array();
        $title = trim((string) get_post_meta($post->ID, 'vanregen_seo_title', true));
        $description = trim((string) get_post_meta($post->ID, 'vanregen_seo_description', true));
        if (trim(wp_strip_all_tags($post->post_content)) === '') $issues[] = 'content_required';
        if ($title === '') $issues[] = 'seo_title_required';
        if ($description === '') $issues[] = 'meta_description_required';
        $status = vanregen_rest_content_status($post);
        if ($status !== 'published') $issues[] = $status;
        if (!$issues) continue;
        $report[] = array(
            'id' => (int) $post->ID,
            'post_type' => $post->post_type,
            'title' => get_the_title($post),
            'url' => get_permalink($post),
            'status' => $status,
            'issues' => array_values(array_unique($issues)),
        );
    }
    return rest_ensure_response(array('generated_at' => gmdate(DATE_ATOM), 'items' => $report));
}

function vanregen_register_impact_metrics_meta() {
    register_rest_field('page', 'vanregen_impact_metrics', array(
        'get_callback' => function($page) {
            $metrics = get_post_meta($page['id'], 'vanregen_impact_metrics', true);
            if (is_string($metrics)) {
                $metrics = json_decode($metrics, true);
            }
            return is_array($metrics) ? vanregen_sanitize_impact_metrics($metrics) : array();
        },
        'update_callback' => function($value, $page) {
            if (!is_array($value)) {
                return;
            }
            update_post_meta($page->ID, 'vanregen_impact_metrics', vanregen_sanitize_impact_metrics($value));
        },
        'schema' => array(
            'type' => 'array',
        ),
    ));
}

function vanregen_create_inquiry(WP_REST_Request $request) {
    $data = $request->get_json_params();
    if (!is_array($data)) {
        $payload = $request->get_param('payload');
        $data = is_string($payload) ? json_decode($payload, true) : null;
    }
    if (!is_array($data)) {
        return new WP_Error('invalid_request', __('Please submit the form again.', 'vanregen-content'), array('status' => 400));
    }

    if (!empty($data['website'])) {
        return new WP_REST_Response(array('message' => __('Your inquiry was received.', 'vanregen-content')), 201);
    }

    $name = sanitize_text_field($data['name'] ?? '');
    $company = sanitize_text_field($data['company'] ?? '');
    $email = sanitize_email($data['email'] ?? '');
    $phone = sanitize_text_field($data['phone'] ?? '');
    $message = sanitize_textarea_field($data['message'] ?? '');
    $pickup_city = sanitize_text_field($data['city'] ?? '');
    $pickup_address = sanitize_textarea_field($data['pickupAddress'] ?? '');
    $pickup_industry = sanitize_text_field($data['industry'] ?? '');
    $preferred_pickup_date = sanitize_text_field($data['preferredPickupDate'] ?? '');
    $data_destruction = sanitize_text_field($data['dataDestruction'] ?? '');
    $consent = !empty($data['consent']);
    $request_type = sanitize_key($data['request_type'] ?? '');
    if ($request_type === '') {
        $request_type = isset($data['services']) || isset($data['service']) ? 'quote' : 'contact';
    }
    if (!in_array($request_type, array('contact', 'quote'), true)) {
        return new WP_Error('invalid_inquiry_type', __('Please submit the form again.', 'vanregen-content'), array('status' => 422));
    }

    $is_pickup = $request_type === 'quote' && (
        array_key_exists('city', $data) || array_key_exists('pickupAddress', $data)
        || array_key_exists('industry', $data) || array_key_exists('dataDestruction', $data)
        || array_key_exists('preferredPickupDate', $data)
    );
    if ($is_pickup && (!$pickup_city || !$pickup_address || !$pickup_industry
        || !in_array($data_destruction, array('Yes', 'No', 'Not sure'), true))) {
        return new WP_Error('invalid_pickup', __('Complete the pickup city, address, industry and data destruction selection.', 'vanregen-content'), array('status' => 422));
    }
    if ($preferred_pickup_date !== '') {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $preferred_pickup_date);
        if (!$date || $date->format('Y-m-d') !== $preferred_pickup_date) {
            return new WP_Error('invalid_pickup_date', __('Choose a valid preferred pickup date.', 'vanregen-content'), array('status' => 422));
        }
    }

    if (!$name || !$company || !$email || !is_email($email) || !$phone || !$message || !$consent) {
        return new WP_Error('invalid_inquiry', __('Complete all required fields and accept the contact consent.', 'vanregen-content'), array('status' => 422));
    }

    $services = array();
    $service_names = array();
    if ($request_type === 'quote') {
        $raw_services = $data['services'] ?? null;
        if (null === $raw_services && isset($data['service'])) {
            $legacy_products = $data['products'] ?? null;
            if (null === $legacy_products && isset($data['product'])) {
                $legacy_products = array(array('product' => $data['product'], 'quantity' => 1));
            }
            $raw_services = array(array(
                'service' => $data['service'],
                'products' => $legacy_products,
            ));
        }
        if (!is_array($raw_services) || empty($raw_services)) {
            return new WP_Error('invalid_services', __('Select at least one service and at least one product or asset for each.', 'vanregen-content'), array('status' => 422));
        }

        foreach ($raw_services as $service_selection) {
            if (!is_array($service_selection)) {
                return new WP_Error('invalid_services', __('Each service needs at least one product or asset.', 'vanregen-content'), array('status' => 422));
            }

            $service = sanitize_text_field($service_selection['service'] ?? '');
            $raw_products = $service_selection['products'] ?? null;
            if (!$service || !is_array($raw_products) || empty($raw_products)) {
                return new WP_Error('invalid_services', __('Select a service and at least one product or asset for each service.', 'vanregen-content'), array('status' => 422));
            }

            $products = array();
            foreach ($raw_products as $product_selection) {
                if (!is_array($product_selection)) {
                    return new WP_Error('invalid_products', __('Each product or asset needs a name and a positive whole-number quantity.', 'vanregen-content'), array('status' => 422));
                }

                $product = sanitize_text_field($product_selection['product'] ?? '');
                $quantity = filter_var($product_selection['quantity'] ?? null, FILTER_VALIDATE_INT, array(
                    'options' => array('min_range' => 1),
                ));
                if (!$product || false === $quantity) {
                    return new WP_Error('invalid_products', __('Each product or asset needs a name and a positive whole-number quantity.', 'vanregen-content'), array('status' => 422));
                }

                $products[] = array(
                    'product' => $product,
                    'quantity' => $quantity,
                );
            }

            $services[] = array(
                'service' => $service,
                'products' => $products,
            );
            $service_names[] = $service;
        }
    }
    $context_service = $request_type === 'contact'
        ? sanitize_text_field($data['context_service'] ?? '')
        : '';
    if (strlen($message) > 5000) {
        return new WP_Error('message_too_long', __('Please keep your message under 5,000 characters.', 'vanregen-content'), array('status' => 422));
    }

    $ip = sanitize_text_field($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    $rate_key = 'vanregen_inquiry_' . hash_hmac('sha256', $ip, wp_salt('auth'));
    if (get_transient($rate_key)) {
        return new WP_Error('rate_limited', __('Please wait a few minutes before sending another inquiry.', 'vanregen-content'), array('status' => 429));
    }

    $files = $request->get_file_params();
    $attachment = null;
    if (!empty($files)) {
        $file = $files['attachment'] ?? null;
        if ($request_type !== 'quote' || count($files) !== 1 || !is_array($file)
            || !isset($file['error'], $file['tmp_name'], $file['name']) || !is_int($file['error'])
            || !is_string($file['tmp_name']) || !is_string($file['name'])) {
            return new WP_Error('invalid_attachment', __('Please select one valid attachment for your quote.', 'vanregen-content'), array('status' => 422));
        }
        if ((int) $file['error'] !== UPLOAD_ERR_OK) {
            return new WP_Error('attachment_upload_failed', __('The attachment could not be uploaded. Please select a file no larger than 2 MB and try again.', 'vanregen-content'), array('status' => 422));
        }
        $size = is_uploaded_file($file['tmp_name']) ? filesize($file['tmp_name']) : false;
        if ($size === false || $size < 1 || $size > 2 * 1024 * 1024) {
            return new WP_Error('invalid_attachment_size', __('The attachment must be non-empty and no larger than 2 MB.', 'vanregen-content'), array('status' => 422));
        }
        $allowed_types = array(
            'pdf' => 'application/pdf',
            'doc' => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'xls' => 'application/vnd.ms-excel',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'jpg|jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
        );
        $filename = sanitize_file_name($file['name']);
        $file_type = wp_check_filetype_and_ext($file['tmp_name'], $filename, $allowed_types);
        if ($filename === '' || empty($file_type['ext']) || empty($file_type['type']) || !empty($file_type['proper_filename'])) {
            return new WP_Error('invalid_attachment_type', __('Please attach a PDF, Word, Excel, JPG, PNG or WebP file.', 'vanregen-content'), array('status' => 422));
        }
        $contents = file_get_contents($file['tmp_name']);
        if ($contents === false || strlen($contents) !== $size) {
            return new WP_Error('attachment_read_failed', __('The attachment could not be read. Please try again.', 'vanregen-content'), array('status' => 500));
        }
        $attachment = array(
            'name' => $filename,
            'size' => $size,
            'hash' => hash('sha256', $contents),
            'data' => str_split(base64_encode($contents), 65536),
        );
    }

    set_transient($rate_key, 1, 60);

    $submitted_at = current_time('mysql');
    $service_lines = array();
    foreach ($services as $service_selection) {
        $product_lines = array();
        foreach ($service_selection['products'] as $product_selection) {
            $product_lines[] = sprintf('%s (Quantity: %d)', $product_selection['product'], $product_selection['quantity']);
        }
        $service_lines[] = sprintf(
            "Service: %s\nProducts / Assets:\n%s",
            $service_selection['service'],
            implode("\n", $product_lines)
        );
    }
    $inquiry_details = $request_type === 'quote'
        ? "Service selections:\n" . implode("\n\n", $service_lines) . "\n"
        : ($context_service !== '' ? "Related service: %s\n" : '');
    if ($request_type === 'contact' && $context_service !== '') {
        $inquiry_details = sprintf($inquiry_details, $context_service);
    }
    $record_content = sprintf(
        "Name: %s\nCompany: %s\nEmail: %s\nPhone: %s\nInquiry type: %s\n%sCity: %s\nPickup address: %s\nIndustry: %s\nPreferred pickup date: %s\nData destruction needed: %s\nConsent: yes\n\nMessage:\n%s",
        $name,
        $company,
        $email,
        $phone,
        ucfirst($request_type),
        $inquiry_details,
        $pickup_city,
        $pickup_address,
        $pickup_industry,
        $preferred_pickup_date,
        $data_destruction,
        $message
    );
    $request_summary = array();
    foreach ($services as $service_selection) {
        $products = array();
        foreach ($service_selection['products'] as $product_selection) {
            $products[] = sprintf('%s (Quantity: %d)', $product_selection['product'], $product_selection['quantity']);
        }
        $request_summary[] = sprintf('%s: %s', $service_selection['service'], implode(', ', $products));
    }
    if (!$request_summary && $context_service !== '') {
        $request_summary[] = $context_service;
    }
    $inquiry_id = wp_insert_post(wp_slash(array(
        'post_type' => 'vanregen_inquiry',
        'post_status' => 'private',
        'post_title' => sprintf(
            __('%1$s request - %2$s - %3$s', 'vanregen-content'),
            $request_type === 'quote' ? __('Quote', 'vanregen-content') : __('Contact', 'vanregen-content'),
            $name,
            $submitted_at
        ),
        'post_content' => $record_content,
    )), true);

    if (!vanregen_content_write_succeeded($inquiry_id, 'save website inquiry')) {
        delete_transient($rate_key);
        return new WP_Error('save_failed', __('Your inquiry could not be saved. Please try again.', 'vanregen-content'), array('status' => 500));
    }

    if ($attachment) {
        $metadata = array(
            'name' => $attachment['name'],
            'size' => $attachment['size'],
            'hash' => $attachment['hash'],
            'chunks' => count($attachment['data']),
        );
        $attachment_saved = (bool) add_post_meta($inquiry_id, 'vanregen_inquiry_attachment', wp_slash($metadata), true);
        foreach ($attachment['data'] as $chunk) {
            if (!$attachment_saved || !add_post_meta($inquiry_id, 'vanregen_inquiry_attachment_data', $chunk)) {
                $attachment_saved = false;
                break;
            }
        }
        if (!$attachment_saved) {
            if (!wp_delete_post($inquiry_id, true)) {
                error_log('Van Regen: could not remove inquiry ' . $inquiry_id . ' after attachment storage failed.');
            }
            delete_transient($rate_key);
            return new WP_Error('attachment_save_failed', __('Your attachment could not be saved. Please try again.', 'vanregen-content'), array('status' => 500));
        }
    }

    update_post_meta($inquiry_id, 'vanregen_inquiry_type', $request_type);
    foreach (array(
        'vanregen_inquiry_city' => $pickup_city,
        'vanregen_inquiry_pickup_address' => $pickup_address,
        'vanregen_inquiry_industry' => $pickup_industry,
        'vanregen_inquiry_pickup_date' => $preferred_pickup_date,
        'vanregen_inquiry_data_destruction' => $data_destruction,
        'vanregen_inquiry_name' => $name,
        'vanregen_inquiry_company' => $company,
        'vanregen_inquiry_email' => $email,
        'vanregen_inquiry_phone' => $phone,
        'vanregen_inquiry_context_service' => $context_service,
        'vanregen_inquiry_request_summary' => implode('; ', $request_summary),
    ) as $meta_key => $value) {
        update_post_meta($inquiry_id, $meta_key, wp_slash($value));
    }

    $smtp_settings = vanregen_get_smtp_settings();
    $recipient = $request_type === 'quote' ? 'info@vanregen.in' : $smtp_settings['notification_email'];
    $subject_context = $request_type === 'quote' ? implode(', ', $service_names) : __('Contact', 'vanregen-content');
    $subject = sprintf(__('Website %1$s inquiry: %2$s', 'vanregen-content'), ucfirst($request_type), $subject_context);
    $admin_inquiry_url = admin_url('post.php?post=' . (int) $inquiry_id . '&action=edit');
    $mail_body = sprintf(
        "%s\n\nSubmitted: %s\n\nView and reply to this inquiry in WordPress:\n%s",
        $record_content,
        $submitted_at,
        $admin_inquiry_url
    );
    if ($attachment && (!is_uploaded_file($file['tmp_name']) || !is_readable($file['tmp_name']))) {
        $mail_result = array('sent' => false, 'error' => __('The saved attachment could not be prepared for email.', 'vanregen-content'));
    } else {
        $mail_attachments = $attachment ? array($attachment['name'] => $file['tmp_name']) : array();
        $mail_result = vanregen_send_mail($recipient, $subject, $mail_body, $email, $mail_attachments);
    }
    $email_sent = (bool) $mail_result['sent'];
    update_post_meta($inquiry_id, 'vanregen_inquiry_email_status', $email_sent
        ? 'sent'
        : ($smtp_settings['enabled'] ? 'failed' : 'not_configured'));
    update_post_meta($inquiry_id, 'vanregen_inquiry_email_error', $mail_result['error']);
    if (!$email_sent) {
        error_log(sprintf('Van Regen: inquiry %d was saved but email delivery failed: %s', $inquiry_id, $mail_result['error']));
    }

    return new WP_REST_Response(array(
        'message' => $email_sent
            ? __('Your inquiry was received. The team will follow up soon.', 'vanregen-content')
            : __('Your inquiry was saved in WordPress, but the email notification could not be delivered.', 'vanregen-content'),
        'emailSent' => (bool) $email_sent,
    ), 201);
}
