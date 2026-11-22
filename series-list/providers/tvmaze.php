<?php
//TVmaze data provider (no key required).
if (!defined('ABSPATH')) {
    exit;
}

//series meta key => key in provider data
function sl_tvmaze_fields() {
    return ['sl_poster' => 'poster', 'sl_rating' => 'rating', 'sl_genre' => 'genre', 'sl_episodes' => 'episodes'];
}

function sl_needs_fill($id, $force) {
    if ($force || trim((string) get_post_field('post_content', $id)) === '') {
        return true;
    }
    foreach (array_keys(sl_tvmaze_fields()) as $meta) {
        if (get_post_meta($id, $meta, true) === '') {
            return true;
        }
    }
    return false;
}

// Saves series fields. Returns 'ok' or 'skip'.
function sl_save_fields($id, $force, $f) {
    $changed = false;
    foreach (sl_tvmaze_fields() as $meta => $k) {
        $val = isset($f[$k]) ? (string) $f[$k] : '';
        if ($val !== '' && ($force || get_post_meta($id, $meta, true) === '')) {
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
        update_option('sl_tvmaze_used', '1', false);
    }
    return $changed ? 'ok' : 'skip';
}

//GET request to TVmaze. Returns array, null (404), or WP_Error. TVmaze rate limit: 20 requests / 10 s.
function sl_tvmaze_get($path, $params = [], $retry = true) {
    usleep(500000);
    $url = add_query_arg($params, 'https://api.tvmaze.com' . $path);
    $res = wp_remote_get($url, ['timeout' => 20, 'headers' => ['Accept' => 'application/json']]);
    if (is_wp_error($res)) {
        return $res;
    }
    $code = (int) wp_remote_retrieve_response_code($res);
    if ($code === 404) {
        return null;
    }
    if ($code === 429 && $retry) {
        sleep(4);
        return sl_tvmaze_get($path, $params, false);
    }
    if ($code !== 200) {
        return new WP_Error('tvmaze_' . $code, 'TVmaze returned status code ' . $code);
    }
    $body = json_decode(wp_remote_retrieve_body($res), true);
    return is_array($body) ? $body : new WP_Error('bad_json', 'Invalid response from TVmaze');
}

function sl_tvmaze_year_ok($show, $year) {
    $fy = (int) substr($show['premiered'] ?? '', 0, 4);
    return $fy && abs($fy - $year) <= 1;
}

function sl_tvmaze_find($q, $year) {
    $show = sl_tvmaze_get('/singlesearch/shows', ['q' => $q, 'embed' => 'episodes']);
    if (is_wp_error($show)) {
        return $show;
    }
    if ($show && (!$year || sl_tvmaze_year_ok($show, $year))) {
        return $show;
    }
    $list = sl_tvmaze_get('/search/shows', ['q' => $q]);
    if (is_wp_error($list)) {
        return $list;
    }
    foreach (($list ?: []) as $x) {
        $sh = $x['show'] ?? [];
        if (empty($sh['id'])) {
            continue;
        }
        if (!$year || sl_tvmaze_year_ok($sh, $year)) {
            $full = sl_tvmaze_get('/shows/' . (int) $sh['id'], ['embed' => 'episodes']);
            return is_wp_error($full) ? $full : ($full ?: null);
        }
    }
    return null;
}

//Returns 'ok' | 'skip' | 'not_found' or WP_Error
function sl_tvmaze_fill($id, $force) {
    if (!sl_needs_fill($id, $force)) {
        return 'skip';
    }
    $title = get_the_title($id);
    $year  = (int) get_post_meta($id, 'sl_year', true);
    $q     = trim(preg_replace('/\s*\(.*?\)\s*/', ' ', $title));

    $show = sl_tvmaze_find($q, $year);
    if (is_wp_error($show)) {
        return $show;
    }
    if (!$show) {
        return 'not_found';
    }

    $rating = !empty($show['rating']['average']) ? number_format((float) $show['rating']['average'], 1, '.', '') : '';
    $eps    = isset($show['_embedded']['episodes']) ? count($show['_embedded']['episodes']) : 0;

    return sl_save_fields($id, $force, [
        'poster'   => $show['image']['medium'] ?? '',
        'rating'   => $rating,
        'genre'    => implode(', ', array_slice($show['genres'] ?? [], 0, 2)),
        'episodes' => $eps ? (string) $eps : '',
        'overview' => $show['summary'] ?? '',
    ]);
}
