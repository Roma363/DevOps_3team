<?php
//shared logic for series data providers

if (!defined('ABSPATH')) {
    exit;
}

function sl_needs_fill($id, $force) {
    return $force
        || get_post_meta($id, 'sl_poster', true) === ''
        || get_post_meta($id, 'sl_rating', true) === ''
        || get_post_meta($id, 'sl_genre', true) === ''
        || get_post_meta($id, 'sl_episodes', true) === ''
        || trim((string) get_post_field('post_content', $id)) === '';
}

// Saves series fields. Returns 'ok' or 'skip'.
function sl_save_fields($id, $force, $f, $flag) {
    $changed = false;
    $map = ['sl_poster' => 'poster', 'sl_rating' => 'rating', 'sl_genre' => 'genre', 'sl_episodes' => 'episodes'];
    foreach ($map as $meta => $k) {
        $val = isset($f[$k]) ? (string) $f[$k] : '';
        if ($val === '') {
            continue;
        }
        if ($force || get_post_meta($id, $meta, true) === '') {
            update_post_meta($id, $meta, $val);
            $changed = true;
        }
    }
    $ov = trim((string) ($f['overview'] ?? ''));
    if ($ov !== '' && ($force || trim((string) get_post_field('post_content', $id)) === '')) {
        wp_update_post(wp_slash(['ID' => $id, 'post_content' => wp_kses_post($ov)]));
        $changed = true;
    }
    if ($changed) {
        update_option($flag, '1', false);
    }
    return $changed ? 'ok' : 'skip';
}
