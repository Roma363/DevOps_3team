<?php
//REST API 
//saving status / favorite / score

if (!defined('ABSPATH')) {
    exit;
}

add_action('rest_api_init', function () {
    register_rest_route('series/v1', '/set', [
        'methods'             => 'POST',
        'callback'            => 'sl_rest_set',
        'permission_callback' => function () {
            return is_user_logged_in();
        },
    ]);
});

function sl_rest_set(WP_REST_Request $r) {
    global $wpdb;
    $uid = get_current_user_id();
    $p   = $r->get_params();
    $sid = isset($p['series_id']) ? (int) $p['series_id'] : 0;

    if (get_post_type($sid) !== 'series' || get_post_status($sid) !== 'publish') {
        return new WP_Error('bad_series', 'Series not found', ['status' => 404]);
    }

    $t   = sl_table();
    $row = sl_user_row($uid, $sid);

    $status = $row ? $row->status : null;
    $fav    = $row ? (int) $row->favorite : 0;
    $score  = $row ? $row->score : null;

    if (array_key_exists('status', $p)) {
        $s = sanitize_key($p['status']);
        if ($s === '') {
            $status = null;
        } elseif (isset(sl_statuses()[$s])) {
            $status = $s;
        } else {
            return new WP_Error('bad_status', 'Invalid status', ['status' => 400]);
        }
    }
    if (array_key_exists('favorite', $p)) {
        $fav = filter_var($p['favorite'], FILTER_VALIDATE_BOOLEAN) ? 1 : 0;
    }
    if (array_key_exists('score', $p)) {
        $v = (int) $p['score'];
        $score = ($v >= 1 && $v <= 10) ? $v : null;
    }

    if ($status === null && !$fav && $score === null) {
        if ($row) {
            $wpdb->delete($t, ['id' => $row->id]);
        }
    } else {
        $data = [
            'status'     => $status,
            'favorite'   => $fav,
            'score'      => $score,
            'updated_at' => current_time('mysql'),
        ];
        if ($row) {
            $wpdb->update($t, $data, ['id' => $row->id]);
        } else {
            $wpdb->insert($t, $data + ['user_id' => $uid, 'series_id' => $sid]);
        }
    }

    return ['ok' => true, 'status' => $status, 'favorite' => $fav, 'score' => $score];
}
