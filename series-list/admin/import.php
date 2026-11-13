<?php
//import series from CSV via admin

if (!defined('ABSPATH')) {
    exit;
}

add_action('admin_menu', function () {
    add_submenu_page('edit.php?post_type=series', 'CSV Import', 'CSV Import', 'manage_options', 'sl-import', 'sl_import_page');
});

function sl_import_page() {
    if (!current_user_can('manage_options')) {
        return;
    }
    echo '<div class="wrap"><h1>Import TV Series from CSV</h1>';

    if (!empty($_FILES['csv']['tmp_name']) && check_admin_referer('sl_import')) {
        $n = sl_import_csv($_FILES['csv']['tmp_name']);
        echo '<div class="notice notice-success"><p>Imported / updated series: ' . (int) $n . '</p></div>';
    }

    echo '<p>CSV columns (first row — headers, UTF-8): <code>title, year, genre, episodes, rating, poster_url, description</code>. ';
    echo 'Top rank = row order. A series with the same title is updated, not duplicated.</p>';
    echo '<form method="post" enctype="multipart/form-data">';
    wp_nonce_field('sl_import');
    echo '<input type="file" name="csv" accept=".csv" required> ';
    submit_button('Import', 'primary', 'submit', false);
    echo '</form></div>';
}

function sl_import_csv($path) {
    global $wpdb;
    $f = fopen($path, 'r');
    if (!$f) {
        return 0;
    }
    $head = fgetcsv($f);
    if (!$head) {
        fclose($f);
        return 0;
    }
    $head = array_map(function ($h) {
        return strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', $h)));
    }, $head);
    $cols = count($head);

    $rank = 0;
    $n = 0;
    while (($r = fgetcsv($f)) !== false) {
        $r = array_pad(array_slice($r, 0, $cols), $cols, '');
        $d = array_combine($head, $r);
        $title = trim($d['title'] ?? '');
        if ($title === '') {
            continue;
        }
        $rank++;

        $id = (int) $wpdb->get_var($wpdb->prepare(
            "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'series' AND post_title = %s AND post_status != 'trash' LIMIT 1",
            $title
        ));
        $args = [
            'post_type'    => 'series',
            'post_status'  => 'publish',
            'post_title'   => $title,
            'post_content' => wp_kses_post($d['description'] ?? ''),
        ];
        if ($id) {
            $args['ID'] = $id;
            $id = wp_update_post(wp_slash($args));
        } else {
            $id = wp_insert_post(wp_slash($args));
        }
        if (!$id || is_wp_error($id)) {
            continue;
        }

        update_post_meta($id, 'sl_rank', $rank);
        foreach (['year', 'genre', 'episodes', 'rating'] as $k) {
            update_post_meta($id, 'sl_' . $k, sanitize_text_field($d[$k] ?? ''));
        }
        update_post_meta($id, 'sl_poster', esc_url_raw($d['poster_url'] ?? ''));
        $n++;
    }
    fclose($f);
    return $n;
}
