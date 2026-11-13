(function () {
  'use strict';
  var cfg = window.SL || {};

  function $(id) { return document.getElementById(id); }

  function applyFilter() {
    var q = $('sl-q');
    if (!q) return;
    var term = q.value.trim().toLowerCase();
    var fv = $('sl-f') ? $('sl-f').value : '';
    var y1 = parseInt($('sl-y1').value, 10);
    var y2 = parseInt($('sl-y2').value, 10);
    var shown = 0;
    document.querySelectorAll('#sl-list [data-title]').forEach(function (el) {
      var ok = !term || (el.dataset.title || '').indexOf(term) !== -1;
      if (ok && fv === 'fav') ok = el.dataset.fav === '1';
      else if (ok && fv === 'none') ok = !el.dataset.status;
      else if (ok && fv) ok = el.dataset.status === fv;
      var y = parseInt(el.dataset.year, 10) || 0;
      if (ok && !isNaN(y1) && y < y1) ok = false;
      if (ok && !isNaN(y2) && y > y2) ok = false;
      el.hidden = !ok;
      if (ok) shown++;
    });
    var empty = $('sl-empty');
    if (empty) empty.hidden = shown !== 0;
  }

  function sync(box, j) {
    var sel = box.querySelector('.sl-status');
    sel.value = j.status || '';
    box.querySelector('.sl-score').value = j.score ? String(j.score) : '';
    box.querySelector('.sl-fav').classList.toggle('on', !!j.favorite);

    var item = box.closest('[data-title]');
    if (item) {
      item.dataset.status = j.status || '';
      item.dataset.fav = j.favorite ? '1' : '0';
      var badge = item.querySelector('.sl-badge');
      if (badge) {
        badge.dataset.s = j.status || '';
        badge.textContent = j.status ? sel.options[sel.selectedIndex].text : '';
        badge.hidden = !j.status;
      }
      var heart = item.querySelector('.sl-heart-badge');
      if (heart) heart.hidden = !j.favorite;
    }
    applyFilter();
  }

  function send(box, patch) {
    var sid = parseInt(box.dataset.series, 10);
    box.classList.add('busy');
    return fetch(cfg.rest + 'series/v1/set', {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': cfg.nonce },
      body: JSON.stringify(Object.assign({ series_id: sid }, patch))
    })
      .then(function (r) {
        return r.json().then(function (j) {
          if (!r.ok) throw new Error(j.message || 'Failed to save');
          return j;
        });
      })
      .then(function (j) {
        sync(box, j);
        box.classList.add('saved');
        setTimeout(function () { box.classList.remove('saved'); }, 800);
      })
      .catch(function (e) { alert(e.message); })
      .then(function () { box.classList.remove('busy'); });
  }

  document.addEventListener('change', function (e) {
    var box = e.target.closest ? e.target.closest('.sl-controls') : null;
    if (box) {
      if (e.target.classList.contains('sl-status')) send(box, { status: e.target.value });
      else if (e.target.classList.contains('sl-score')) send(box, { score: e.target.value });
      return;
    }
    if (e.target.id === 'sl-f' || e.target.id === 'sl-y1' || e.target.id === 'sl-y2') applyFilter();
  });

  document.addEventListener('click', function (e) {
    var b = e.target.closest ? e.target.closest('.sl-fav') : null;
    if (b) {
      send(b.closest('.sl-controls'), { favorite: !b.classList.contains('on') });
      return;
    }
    if (e.target.id === 'sl-reset') {
      ['sl-q', 'sl-y1', 'sl-y2'].forEach(function (id) { if ($(id)) $(id).value = ''; });
      if ($('sl-f')) $('sl-f').value = '';
      applyFilter();
    }
  });

  document.addEventListener('input', function (e) {
    if (e.target.id === 'sl-q' || e.target.id === 'sl-y1' || e.target.id === 'sl-y2') applyFilter();
  });
})();
