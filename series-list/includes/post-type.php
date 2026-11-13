<?php
//"Series" post type and its meta fields

if (!defined('ABSPATH')) {
    exit;
}

add_action('init', 'sl_register_cpt');

function sl_register_cpt() {
    register_post_type('series', [
        'labels' => [
            'name'          => 'TV Series',
            'singular_name' => 'Series',
            'add_new_item'  => 'Add New Series',
            'edit_item'     => 'Edit Series',
            'menu_name'     => 'Series',
        ],
        'public'       => true,
        'has_archive'  => false,
        'menu_icon'    => 'dashicons-video-alt3',
        'supports'     => ['title', 'editor', 'thumbnail'],
        'show_in_rest' => true,
        'rewrite'      => ['slug' => 'series'],
    ]);
}

function sl_fields() {
    return [
        'sl_rank'     => 'Top Rank (1–100)',
        'sl_year'     => 'Year',
        'sl_genre'    => 'Genre',
        'sl_episodes' => 'Episodes',
        'sl_rating'   => 'Rating (e.g. 9.5)',
        'sl_poster'   => 'Poster URL (if featured image is not set)',
    ];
}

add_action('add_meta_boxes', function () {
    add_meta_box('sl_meta', 'Series Details', 'sl_meta_box', 'series', 'normal', 'high');
});

function sl_meta_box($post) {
    wp_nonce_field('sl_meta', 'sl_meta_nonce');
    echo '<table class="form-table">';
    foreach (sl_fields() as $k => $label) {
        printf(
            '<tr><th><label for="%1$s">%2$s</label></th><td><input type="text" class="regular-text" id="%1$s" name="%1$s" value="%3$s"></td></tr>',
            esc_attr($k),
            esc_html($label),
            esc_attr(get_post_meta($post->ID, $k, true))
        );
    }
    echo '</table>';
}

add_action('save_post_series', function ($id) {
    if (!isset($_POST['sl_meta_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['sl_meta_nonce'])), 'sl_meta')) {
        return;
    }
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    if (!current_user_can('edit_post', $id)) {
        return;
    }
    foreach (array_keys(sl_fields()) as $k) {
        $v = isset($_POST[$k]) ? wp_unslash($_POST[$k]) : '';
        update_post_meta($id, $k, $k === 'sl_poster' ? esc_url_raw($v) : sanitize_text_field($v));
    }
});
