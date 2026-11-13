<?php
//create table and default pages

if (!defined('ABSPATH')) {
    exit;
}

function sl_activate() {
    global $wpdb;
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';

    $t = sl_table();
    $charset = $wpdb->get_charset_collate();
    dbDelta("CREATE TABLE $t (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        user_id bigint(20) unsigned NOT NULL,
        series_id bigint(20) unsigned NOT NULL,
        status varchar(20) DEFAULT NULL,
        favorite tinyint(1) NOT NULL DEFAULT 0,
        score tinyint(3) unsigned DEFAULT NULL,
        updated_at datetime NOT NULL,
        PRIMARY KEY  (id),
        UNIQUE KEY user_series (user_id,series_id),
        KEY series_id (series_id)
    ) $charset;");

    sl_register_cpt();

    $pages = [
        'sl_page_top'     => ['Top 100 TV Series', '[series_top]'],
        'sl_page_profile' => ['My Profile', '[series_profile]'],
        'sl_page_members' => ['Members', '[series_members]'],
    ];
    foreach ($pages as $opt => $p) {
        $id = (int) get_option($opt);
        if (!$id || !get_post($id)) {
            $id = wp_insert_post([
                'post_type'    => 'page',
                'post_status'  => 'publish',
                'post_title'   => $p[0],
                'post_content' => $p[1],
            ]);
            if ($id && !is_wp_error($id)) {
                update_option($opt, $id);
            }
        }
    }
    flush_rewrite_rules();
}
