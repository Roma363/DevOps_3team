<?php
//control widget, series card, filter panel

if (!defined('ABSPATH')) {
    exit;
}

function sl_status_options($selected = '') {
    $h = '';
    foreach (sl_statuses() as $k => $l) {
        $h .= '<option value="' . esc_attr($k) . '"' . selected($selected, $k, false) . '>' . esc_html($l) . '</option>';
    }
    return $h;
}

function sl_login_link() {
    return '<a href="' . esc_url(wp_login_url(get_permalink())) . '">Log in</a>';
}

//callers must check that the user is logged in
function sl_controls($sid, $row) {
    $st    = $row ? (string) $row->status : '';
    $fav   = $row ? (int) $row->favorite : 0;
    $score = $row ? (int) $row->score : 0;

    $h  = '<div class="sl-controls" data-series="' . (int) $sid . '">';
    $h .= '<select class="sl-status" aria-label="Status"><option value="">— status —</option>' . sl_status_options($st) . '</select>';
    $h .= '<button type="button" class="sl-fav' . ($fav ? ' on' : '') . '" title="Favorite" aria-label="Favorite">&#9829;</button>';
    $h .= '<select class="sl-score" aria-label="Score"><option value="">Score</option>';
    for ($i = 10; $i >= 1; $i--) {
        $h .= '<option value="' . $i . '"' . selected($score, $i, false) . '>' . $i . '</option>';
    }
    $h .= '</select></div>';
    return $h;
}

function sl_card($p, $row, $c, $uid) {
    $id     = $p->ID;
    $st     = ($row && $row->status) ? (string) $row->status : '';
    $fav    = $row ? (int) $row->favorite : 0;
    $rating = get_post_meta($id, 'sl_rating', true);
    $year   = get_post_meta($id, 'sl_year', true);
    $genre  = get_post_meta($id, 'sl_genre', true);
    $sub    = trim($year . ($genre !== '' ? ' · ' . $genre : ''));
    $url    = esc_url(get_permalink($id));

    $h = sprintf(
        '<div class="sl-card" data-title="%s" data-status="%s" data-fav="%d" data-year="%d">',
        esc_attr(mb_strtolower($p->post_title)),
        esc_attr($st),
        $fav,
        (int) $year
    );
    $h .= '<a class="sl-cover" href="' . $url . '">' . sl_poster($id, 'medium', $p->post_title);
    $h .= '<span class="sl-rank">#' . (int) get_post_meta($id, 'sl_rank', true) . '</span>';
    if ($rating !== '') {
        $h .= '<span class="sl-rate">&#9733; ' . esc_html($rating) . '</span>';
    }
    if ($uid) {
        $h .= '<span class="sl-badge" data-s="' . esc_attr($st) . '"' . ($st ? '' : ' hidden') . '>' . esc_html($st ? sl_statuses()[$st] : '') . '</span>';
        $h .= '<span class="sl-heart-badge"' . ($fav ? '' : ' hidden') . '>&#9829;</span>';
    }
    $h .= '</a>';
    $h .= '<a class="sl-title" href="' . $url . '">' . esc_html($p->post_title) . '</a>';
    if ($sub !== '') {
        $h .= '<div class="sl-sub">' . esc_html($sub) . '</div>';
    }
    $h .= '<div class="sl-stats">Watched: ' . ($c ? (int) $c->w : 0) . ' &middot; &#9829; ' . ($c ? (int) $c->f : 0) . '</div>';
    if ($uid) {
        $h .= sl_controls($id, $row);
    }
    return $h . '</div>';
}

function sl_filter_panel($uid) {
    echo '<aside class="sl-side"><h3>Filters</h3>';
    echo '<label>Search<input type="search" id="sl-q" placeholder="Title…"></label>';
    if ($uid) {
        echo '<label>My List<select id="sl-f"><option value="">All</option>' . sl_status_options();
        echo '<option value="fav">Favorites</option><option value="none">No status</option></select></label>';
    }
    echo '<div class="sl-range"><span>Release Year</span><div><input type="number" id="sl-y1" placeholder="From"><input type="number" id="sl-y2" placeholder="To"></div></div>';
    echo '<button type="button" id="sl-reset">Reset</button></aside>';
}
