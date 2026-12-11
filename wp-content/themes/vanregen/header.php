<!doctype html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#073E48">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preload" href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&amp;display=swap" as="style" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&amp;display=swap"></noscript>
    <link rel="preload" href="<?php echo esc_url(vanregen_brand_logo()['url']); ?>" as="image">
    <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="screen-reader-text" href="#vanregen-root"><?php esc_html_e('Skip to content', 'vanregen'); ?></a>
<div id="vanregen-root" tabindex="-1">
    <div class="seo-fallback">
        <header>
            <a href="<?php echo esc_url(home_url('/')); ?>" rel="home"><?php bloginfo('name'); ?></a>
            <nav aria-label="<?php esc_attr_e('Main navigation', 'vanregen'); ?>">
                <?php
                $page_urls = vanregen_frontend_page_urls();
                vanregen_render_fallback_navigation(vanregen_header_navigation(vanregen_primary_navigation($page_urls), $page_urls));
                ?>
            </nav>
        </header>
        <main>
            <?php
            $queried_post = get_queried_object();
            if ($queried_post instanceof WP_Post) {
                if (is_front_page()) {
                    $heading = trim((string) get_post_meta($queried_post->ID, 'vanregen_home_hero_heading', true)) ?: 'Responsible recycling.';
                    $tagline = trim((string) get_post_meta($queried_post->ID, 'vanregen_home_hero_tagline', true)) ?: 'Enterprise confidence.';
                    $summary = trim((string) get_post_meta($queried_post->ID, 'vanregen_home_hero_summary', true)) ?: 'Secure IT asset disposition, compliant e-waste processing and traceable circular outcomes.';
                    echo '<h1>' . esc_html($heading . ' ' . $tagline) . '</h1>';
                    echo '<p>' . esc_html($summary) . '</p>';
                } else {
                    echo '<h1>' . esc_html(get_the_title($queried_post)) . '</h1>';
                }
                if (!is_front_page() && !empty($queried_post->post_excerpt)) {
                    echo '<p>' . esc_html(wp_strip_all_tags($queried_post->post_excerpt)) . '</p>';
                }
                echo apply_filters('the_content', $queried_post->post_content);
                if (is_page('projects')) {
                    $projects = get_posts(array('post_type' => 'projects', 'post_status' => 'publish', 'numberposts' => -1));
                    if ($projects) {
                        echo '<h2>' . esc_html__('Projects', 'vanregen') . '</h2><ul>';
                        foreach ($projects as $project) {
                            echo '<li><a href="' . esc_url(get_permalink($project)) . '">' . esc_html(get_the_title($project)) . '</a></li>';
                        }
                        echo '</ul>';
                    }
                }
            } elseif (is_404()) {
                echo '<h1>' . esc_html__('Page not found', 'vanregen') . '</h1>';
            }
            ?>
        </main>
    </div>
