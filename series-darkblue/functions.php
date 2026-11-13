<?php
if (!defined('ABSPATH')) {
    exit;
}

add_action('after_setup_theme', function () {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('html5', ['search-form', 'gallery', 'caption', 'style', 'script']);
    register_nav_menus(['primary' => 'Primary Menu']);
});

add_action('wp_enqueue_scripts', function () {
    wp_enqueue_style('series-dark', get_stylesheet_uri(), [], wp_get_theme()->get('Version'));
});

// Default menu: plugin pages + other pages (excluding Sample Page)
function sd_fallback_menu() {
    $ids = array_filter(array_map('intval', [
        get_option('sl_page_top'),
        get_option('sl_page_profile'),
        get_option('sl_page_members'),
    ]));
    $exclude = $ids;
    $sample = get_page_by_path('sample-page');
    if ($sample) {
        $exclude[] = $sample->ID;
    }

    $items = [];
    foreach ($ids as $id) {
        if (get_post($id)) {
            $items[] = $id;
        }
    }
    foreach (get_pages(['exclude' => $exclude]) as $pg) {
        $items[] = $pg->ID;
    }

    echo '<ul>';
    foreach ($items as $id) {
        printf(
            '<li class="%s"><a href="%s">%s</a></li>',
            is_page($id) ? 'current_page_item' : '',
            esc_url(get_permalink($id)),
            esc_html(get_the_title($id))
        );
    }
    echo '</ul>';
}
