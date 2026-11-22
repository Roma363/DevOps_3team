<?php
//statuses, table, data access, posters, CSS/JS enqueuing

if (!defined('ABSPATH')) {
    exit;
}

function sl_statuses() {
    return [
        'watching' => 'Watching',
        'watched'  => 'Watched',
        'planned'  => 'Planned',
        'dropped'  => 'Dropped',
    ];
}

function sl_table() {
    global $wpdb;
    return $wpdb->prefix . 'sl_user_series';
}

function sl_top_series($limit = 100, $fields = '') {
    return get_posts([
        'post_type'   => 'series',
        'fields'      => $fields,
        'post_status' => 'publish',
        'numberposts' => $limit,
        'meta_key'    => 'sl_rank',
        'orderby'     => 'meta_value_num',
        'order'       => 'ASC',
    ]);
}

function sl_user_map($uid) {
    global $wpdb;
    return $wpdb->get_results(
        $wpdb->prepare('SELECT series_id, status, favorite, score FROM ' . sl_table() . ' WHERE user_id = %d', $uid),
        OBJECT_K
    );
}

function sl_user_row($uid, $sid) {
    global $wpdb;
    return $wpdb->get_row(
        $wpdb->prepare('SELECT * FROM ' . sl_table() . ' WHERE user_id = %d AND series_id = %d', $uid, $sid)
    );
}

function sl_counts() {
    global $wpdb;
    return $wpdb->get_results(
        "SELECT series_id, SUM(status = 'watched') AS w, SUM(favorite) AS f FROM " . sl_table() . ' GROUP BY series_id',
        OBJECT_K
    );
}

function sl_poster($id, $size = 'thumb', $title = '') {
    $big = ($size === 'medium');
    if (has_post_thumbnail($id)) {
        return get_the_post_thumbnail($id, $big ? 'medium' : [60, 90], ['class' => 'sl-poster', 'loading' => 'lazy']);
    }
    $u = get_post_meta($id, 'sl_poster', true);
    if ($u) {
        return '<img class="sl-poster" src="' . esc_url($u) . '" ' . ($big ? '' : 'width="60" height="90" ') . 'loading="lazy" alt="' . esc_attr($title) . '">';
    }
    return '<span class="sl-poster sl-noposter"><span>' . esc_html($title) . '</span></span>';
}

function sl_profile_url($user) {
    $pid = (int) get_option('sl_page_profile');
    $base = $pid ? get_permalink($pid) : home_url('/');
    return add_query_arg('sl_user', rawurlencode($user->user_login), $base);
}

function sl_assets() {
    wp_enqueue_style('series-list', SL_URL . 'assets/series-list.css', [], SL_VER);
    wp_enqueue_script('series-list', SL_URL . 'assets/series-list.js', [], SL_VER, true);
    wp_localize_script('series-list', 'SL', [
        'rest'  => esc_url_raw(rest_url()),
        'nonce' => wp_create_nonce('wp_rest'),
    ]);
}
