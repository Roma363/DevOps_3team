<?php
//shortcodes 
//[series_top], [series_profile], [series_members]

if (!defined('ABSPATH')) {
    exit;
}

add_shortcode('series_top', 'sl_sc_top');

function sl_sc_top() {
    sl_assets();
    $list = sl_top_series();
    if (!$list) {
        return '<p>The list is empty. Add series in admin (Series → CSV Import).</p>';
    }

    $uid = get_current_user_id();
    $map = $uid ? sl_user_map($uid) : [];
    $cnt = sl_counts();

    ob_start();

    if (!$uid) {
        echo '<p class="sl-note">' . sl_login_link();
        if (get_option('users_can_register')) {
            echo ' or <a href="' . esc_url(wp_registration_url()) . '">register</a>';
        }
        echo ' to track your own list.</p>';
    }

    echo '<div class="sl-layout"><div class="sl-main"><div class="sl-grid" id="sl-list">';
    foreach ($list as $p) {
        echo sl_card($p, $map[$p->ID] ?? null, $cnt[$p->ID] ?? null, $uid);
    }
    echo '</div><p class="sl-empty" id="sl-empty" hidden>No results found.</p></div>';
    sl_filter_panel($uid);
    echo '</div>';
    if (get_option('sl_tvmaze_used')) {
        echo '<p class="sl-attrib">Posters and data: <a href="https://www.tvmaze.com" target="_blank" rel="noopener">TVmaze</a> (CC BY-SA).</p>';
    }

    return '<div class="sl-wide">' . ob_get_clean() . '</div>';
}

add_shortcode('series_profile', 'sl_sc_profile');

function sl_sc_profile() {
    global $wpdb;
    sl_assets();

    $login = isset($_GET['sl_user']) ? sanitize_user(wp_unslash($_GET['sl_user'])) : '';
    $user  = $login ? get_user_by('login', $login) : (is_user_logged_in() ? wp_get_current_user() : null);
    if (!$user) {
        return '<p>User not found. ' . sl_login_link() . ' to view your profile.</p>';
    }

    $own     = get_current_user_id() === $user->ID;
    $private = get_user_meta($user->ID, 'sl_private', true) === '1';
    if ($private && !$own && !current_user_can('manage_options')) {
        return '<p>This profile is private.</p>';
    }

    $tabs = sl_statuses() + ['favorite' => 'Favorites', 'all' => 'All'];
    $tab  = isset($_GET['tab']) ? sanitize_key($_GET['tab']) : 'all';
    if (!isset($tabs[$tab])) {
        $tab = 'all';
    }

    //all user's rows at once; tab counts and tab filter are done in PHP
    $all = $wpdb->get_results($wpdb->prepare(
        'SELECT u.* FROM ' . sl_table() . " u JOIN {$wpdb->posts} p ON p.ID = u.series_id
         WHERE u.user_id = %d AND p.post_status = 'publish'
         ORDER BY u.updated_at DESC",
        $user->ID
    ));

    $c = array_fill_keys(array_keys($tabs), 0);
    $c['all'] = count($all);
    foreach ($all as $r) {
        $c['favorite'] += (int) $r->favorite;
        if (isset(sl_statuses()[(string) $r->status])) {
            $c[$r->status]++;
        }
    }

    $rows = array_filter($all, function ($r) use ($tab) {
        return $tab === 'all' || ($tab === 'favorite' ? (bool) $r->favorite : $r->status === $tab);
    });

    ob_start();
    echo '<div class="sl-profile-head">' . get_avatar($user->ID, 64) . '<h2>' . esc_html($user->display_name) . '</h2></div>';

    echo '<nav class="sl-tabs">';
    foreach ($tabs as $k => $l) {
        $url = add_query_arg(['sl_user' => rawurlencode($user->user_login), 'tab' => $k], get_permalink());
        printf(
            '<a href="%s" class="%s">%s <span>%d</span></a>',
            esc_url($url),
            $k === $tab ? 'active' : '',
            esc_html($l),
            (int) ($c[$k] ?? 0)
        );
    }
    echo '</nav>';

    if (!$rows) {
        echo '<p>Nothing here yet.</p>';
    } else {
        echo '<div class="sl-wrap"><table class="sl-table"><thead><tr><th></th><th>Title</th><th>Status</th><th>Score</th>';
        echo $own ? '<th>Edit</th>' : '';
        echo '</tr></thead><tbody>';
        foreach ($rows as $r) {
            $sid = (int) $r->series_id;
            echo '<tr><td>' . sl_poster($sid) . '</td>';
            echo '<td><a href="' . esc_url(get_permalink($sid)) . '">' . esc_html(get_the_title($sid)) . '</a>' . ($r->favorite ? ' <span class="sl-heart">&#9829;</span>' : '') . '</td>';
            echo '<td>' . esc_html($r->status ? sl_statuses()[$r->status] : '—') . '</td>';
            echo '<td>' . ($r->score ? (int) $r->score . '/10' : '—') . '</td>';
            if ($own) {
                echo '<td>' . sl_controls($sid, $r) . '</td>';
            }
            echo '</tr>';
        }
        echo '</tbody></table></div>';
    }

    if ($own) {
        echo '<form class="sl-privacy" method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
        wp_nonce_field('sl_privacy', 'sl_privacy_nonce');
        echo '<input type="hidden" name="action" value="sl_privacy">';
        echo '<label><input type="checkbox" name="private" value="1"' . checked($private, true, false) . '> Hide my profile from others</label> ';
        echo '<button type="submit">Save</button></form>';
    }
    return '<div class="sl-wide">' . ob_get_clean() . '</div>';
}

add_action('admin_post_sl_privacy', function () {
    if (!is_user_logged_in()
        || !isset($_POST['sl_privacy_nonce'])
        || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['sl_privacy_nonce'])), 'sl_privacy')) {
        wp_die('Invalid request');
    }
    update_user_meta(get_current_user_id(), 'sl_private', !empty($_POST['private']) ? '1' : '0');
    wp_safe_redirect(wp_get_referer() ?: home_url('/'));
    exit;
});

add_shortcode('series_members', function () {
    global $wpdb;
    sl_assets();
    $counts = $wpdb->get_results('SELECT user_id, COUNT(*) AS n FROM ' . sl_table() . ' GROUP BY user_id', OBJECT_K);
    $users  = get_users(['number' => 200, 'orderby' => 'registered', 'order' => 'DESC']);

    $out = '<ul class="sl-members">';
    $shown = 0;
    foreach ($users as $u) {
        if (get_user_meta($u->ID, 'sl_private', true) === '1') {
            continue;
        }
        $n = isset($counts[$u->ID]) ? (int) $counts[$u->ID]->n : 0;
        $out .= '<li>' . get_avatar($u->ID, 32) . ' <a href="' . esc_url(sl_profile_url($u)) . '">' . esc_html($u->display_name) . '</a> <span>(' . $n . ')</span></li>';
        $shown++;
    }
    $out .= '</ul>';
    return $shown ? $out : '<p>No public profiles yet.</p>';
});
