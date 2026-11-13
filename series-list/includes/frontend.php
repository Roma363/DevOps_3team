<?php
//single series page and frontend settings

if (!defined('ABSPATH')) {
    exit;
}

add_filter('the_content', function ($content) {
    if (!is_singular('series') || !in_the_loop() || !is_main_query()) {
        return $content;
    }
    sl_assets();
    $id = get_the_ID();

    $info = [];
    foreach (['sl_year' => 'Year', 'sl_genre' => 'Genre', 'sl_episodes' => 'Episodes', 'sl_rating' => 'Rating'] as $k => $l) {
        $v = get_post_meta($id, $k, true);
        if ($v !== '') {
            $info[] = '<strong>' . esc_html($l) . ':</strong> ' . esc_html($v);
        }
    }
    $html = '<div class="sl-single">' . sl_poster($id, 'medium', get_the_title($id));
    if ($info) {
        $html .= '<p>' . implode(' &middot; ', $info) . '</p>';
    }
    $uid = get_current_user_id();
    $html .= $uid ? sl_controls($id, sl_user_row($uid, $id)) : '<p class="sl-note"><a href="' . esc_url(wp_login_url(get_permalink())) . '">Log in</a> to add to your list.</p>';
    $html .= '</div>';

    return $html . $content;
});

add_filter('show_admin_bar', function ($show) {
    return current_user_can('edit_posts') ? $show : false;
});
