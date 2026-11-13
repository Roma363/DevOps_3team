<?php
//fetch posters and data from TVmaze via admin

if (!defined('ABSPATH')) {
    exit;
}

add_action('admin_menu', function () {
    add_submenu_page('edit.php?post_type=series', 'Posters', 'Posters', 'manage_options', 'sl-posters', 'sl_posters_page');
});

add_action('wp_ajax_sl_posters_batch', function () {
    if (!current_user_can('manage_options')) {
        wp_send_json_error('Insufficient permissions', 403);
    }
    check_ajax_referer('sl_posters', 'nonce');

    $offset = isset($_POST['offset']) ? max(0, (int) $_POST['offset']) : 0;
    $force  = !empty($_POST['force']);
    $batch  = 2;

    $ids = get_posts([
        'post_type'   => 'series',
        'post_status' => 'publish',
        'fields'      => 'ids',
        'numberposts' => -1,
        'meta_key'    => 'sl_rank',
        'orderby'     => 'meta_value_num',
        'order'       => 'ASC',
    ]);
    $total = count($ids);
    $log   = [];

    foreach (array_slice($ids, $offset, $batch) as $id) {
        $title = get_the_title($id);
        $r = sl_tvmaze_fill($id, $force);
        if (is_wp_error($r)) {
            $log[] = '✗ ' . $title . ': ' . $r->get_error_message();
        } elseif ($r === 'ok') {
            $log[] = '✓ ' . $title;
        } elseif ($r === 'skip') {
            $log[] = '– ' . $title . ' (already filled)';
        } else {
            $log[] = '✗ ' . $title . ': not found in TVmaze';
        }
    }

    $next = min($total, $offset + $batch);
    wp_send_json_success(['log' => $log, 'next' => $next, 'total' => $total, 'done' => $next >= $total]);
});

function sl_posters_page() {
    if (!current_user_can('manage_options')) {
        return;
    }
    echo '<div class="wrap"><h1>TVmaze Posters and Data</h1>';
    echo '<p>For each series, posters, rating, genre, episode count, and overview will be fetched from TVmaze. By default, only empty fields are filled.</p>';
    echo '<p><label><input type="checkbox" id="sl-posters-force"> Overwrite already filled fields</label></p>';
    echo '<p><button type="button" class="button button-primary" id="sl-posters-run">Fetch posters and data</button></p>';
    echo '<progress id="sl-posters-bar" value="0" max="100" style="width:420px"></progress>';
    echo '<pre id="sl-posters-log" style="max-height:360px;overflow:auto;background:#fff;border:1px solid #ccd0d4;padding:10px;margin-top:10px"></pre>';
    echo '<p style="opacity:.7">Posters and data are provided by <a href="https://www.tvmaze.com" target="_blank" rel="noopener">TVmaze</a>.</p>';
    ?>
    <script>
    (function () {
      var NONCE = <?php echo wp_json_encode(wp_create_nonce('sl_posters')); ?>;
      var run = document.getElementById('sl-posters-run');
      var log = document.getElementById('sl-posters-log');
      var bar = document.getElementById('sl-posters-bar');
      var force = document.getElementById('sl-posters-force');

      function fail(msg) {
        log.textContent += 'Error: ' + msg + '\n';
        run.disabled = false;
      }

      function step(offset) {
        var fd = new FormData();
        fd.append('action', 'sl_posters_batch');
        fd.append('nonce', NONCE);
        fd.append('offset', offset);
        if (force.checked) fd.append('force', '1');
        fetch(ajaxurl, { method: 'POST', credentials: 'same-origin', body: fd })
          .then(function (r) { return r.json(); })
          .then(function (j) {
            if (!j.success) { fail(j.data); return; }
            j.data.log.forEach(function (l) { log.textContent += l + '\n'; });
            log.scrollTop = log.scrollHeight;
            bar.max = j.data.total;
            bar.value = j.data.next;
            if (j.data.done) {
              log.textContent += 'Done.\n';
              run.disabled = false;
            } else {
              step(j.data.next);
            }
          })
          .catch(function (e) { fail(e.message); });
      }

      run.addEventListener('click', function () {
        run.disabled = true;
        log.textContent = '';
        step(0);
      });
    })();
    </script>
    <?php
    echo '</div>';
}
