(function () {
  'use strict';
  var csrf = (document.querySelector('meta[name=csrf-token]') || {}).content;

  function post(url, data, method) {
    return fetch(url, {
      method: method || 'POST',
      headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      body: JSON.stringify(data || {})
    });
  }
  window.PH = { post: post };

  // ---------- modals ----------
  function setField(form, name, val) {
    var els = form.querySelectorAll('[name="' + name + '"],[name="' + name + '[]"]');
    els.forEach(function (el) {
      if (el.type === 'checkbox') {
        if (el.name.slice(-2) === '[]') { el.checked = Array.isArray(val) && val.map(String).indexOf(el.value) > -1; }
        else { el.checked = !!val && val !== '0'; }
      } else if (el.type === 'radio') {
        el.checked = String(el.value) === String(val);
      } else if (el.multiple) {
        Array.prototype.forEach.call(el.options, function (o) { o.selected = Array.isArray(val) && val.map(String).indexOf(o.value) > -1; });
      } else {
        el.value = val === null || val === undefined ? '' : val;
      }
    });
  }

  document.addEventListener('click', function (e) {
    var opener = e.target.closest('[data-modal]');
    if (opener) {
      e.preventDefault();
      var dlg = document.getElementById(opener.dataset.modal);
      if (!dlg) return;
      var form = dlg.querySelector('form');
      if (form) {
        form.reset();
        var spoof = form.querySelector('input[name=_method]:not([data-delete])');
        if (opener.dataset.action) form.action = opener.dataset.action;
        if (opener.dataset.method && spoof) spoof.value = opener.dataset.method;
        if (opener.dataset.title) {
          var t = dlg.querySelector('.mt-title');
          if (t) t.textContent = opener.dataset.title;
        }
        if (opener.dataset.fill) {
          try {
            var data = JSON.parse(opener.dataset.fill);
            Object.keys(data).forEach(function (k) { setField(form, k, data[k]); });
          } catch (err) { /* ignore */ }
        }
        var del = dlg.querySelector('[data-delete-btn]');
        if (del) {
          if (opener.dataset.delete) { del.style.display = ''; del.dataset.deleteUrl = opener.dataset.delete; }
          else { del.style.display = 'none'; }
        }
      }
      dlg.showModal();
      var first = dlg.querySelector('input:not([type=hidden]):not([type=checkbox]),textarea,select');
      if (first) first.focus();
      return;
    }
    var closer = e.target.closest('[data-close]');
    if (closer) { e.preventDefault(); closer.closest('dialog').close(); return; }
    var delBtn = e.target.closest('[data-delete-btn]');
    if (delBtn) {
      e.preventDefault();
      if (!confirm('Delete this item? This cannot be undone.')) return;
      var f = delBtn.closest('form');
      f.action = delBtn.dataset.deleteUrl;
      f.querySelector('input[name=_method]').value = 'DELETE';
      f.submit();
      return;
    }
    // dropdowns
    var dd = e.target.closest('.dd');
    document.querySelectorAll('.dd.open').forEach(function (d) { if (d !== dd) d.classList.remove('open'); });
    if (dd && e.target.closest('[data-dd]')) { dd.classList.toggle('open'); e.preventDefault(); }
    // confirm
    var cf = e.target.closest('[data-confirm]');
    if (cf && !confirm(cf.dataset.confirm)) { e.preventDefault(); }
    // mobile menu
    if (e.target.closest('.menu-btn')) { document.querySelector('.side').classList.toggle('open'); }
  });

  document.addEventListener('click', function (e) {
    if (e.target.tagName === 'DIALOG') e.target.close();
  });

  // ---------- autosubmit / keep scroll ----------
  document.addEventListener('change', function (e) {
    var el = e.target.closest('[data-autosubmit]');
    if (el) { var f = el.form || el.closest('form'); sessionStorage.setItem('ph-scroll', window.scrollY); f.submit(); }
  });
  document.addEventListener('submit', function (e) {
    if (e.target.matches('[data-keep-scroll]')) sessionStorage.setItem('ph-scroll', window.scrollY);
    if (e.target.matches('[data-confirm-submit]') && !confirm(e.target.dataset.confirmSubmit)) e.preventDefault();
  });
  var sc = sessionStorage.getItem('ph-scroll');
  if (sc) { window.scrollTo(0, parseInt(sc, 10)); sessionStorage.removeItem('ph-scroll'); }

  // ---------- timer clock ----------
  document.querySelectorAll('[data-timer-start]').forEach(function (el) {
    var start = Date.parse(el.dataset.timerStart);
    function tick() {
      var s = Math.max(0, Math.floor((Date.now() - start) / 1000));
      var h = Math.floor(s / 3600), m = Math.floor(s % 3600 / 60), x = s % 60;
      el.textContent = h + ':' + String(m).padStart(2, '0') + ':' + String(x).padStart(2, '0');
    }
    tick(); setInterval(tick, 1000);
  });

  // ---------- bulk select ----------
  var bar = document.getElementById('bulkbar');
  if (bar) {
    var update = function () {
      var n = document.querySelectorAll('.bulk-cb:checked').length;
      bar.classList.toggle('on', n > 0);
      bar.querySelector('.cnt').textContent = n + ' selected';
    };
    document.addEventListener('change', function (e) {
      if (e.target.matches('.bulk-cb')) update();
      if (e.target.matches('.bulk-all')) {
        var box = e.target.closest('.tl-wrap') || document;
        box.querySelectorAll('.bulk-cb').forEach(function (c) { c.checked = e.target.checked; });
        update();
      }
    });
    var form = bar.querySelector('form');
    var actionSel = form.querySelector('[name=action]');
    var valueSels = form.querySelectorAll('[data-for]');
    function showVal() { valueSels.forEach(function (s) { s.style.display = s.dataset.for === actionSel.value ? '' : 'none'; s.disabled = s.dataset.for !== actionSel.value; }); }
    actionSel.addEventListener('change', showVal); showVal();
    form.addEventListener('submit', function (e) {
      if (actionSel.value === 'delete' && !confirm('Delete the selected tasks?')) { e.preventDefault(); return; }
      form.querySelectorAll('input[name="ids[]"]').forEach(function (i) { i.remove(); });
      document.querySelectorAll('.bulk-cb:checked').forEach(function (c) {
        var i = document.createElement('input'); i.type = 'hidden'; i.name = 'ids[]'; i.value = c.value; form.appendChild(i);
      });
    });
  }

  // ---------- kanban drag & drop ----------
  var dragged = null;
  document.addEventListener('dragstart', function (e) {
    var c = e.target.closest && e.target.closest('.kcard');
    if (!c) return;
    dragged = c; c.classList.add('dragging');
    e.dataTransfer.effectAllowed = 'move'; e.dataTransfer.setData('text/plain', c.dataset.id);
  });
  document.addEventListener('dragend', function () {
    if (dragged) dragged.classList.remove('dragging');
    document.querySelectorAll('.lane.over').forEach(function (l) { l.classList.remove('over'); });
    dragged = null;
  });
  document.addEventListener('dragover', function (e) {
    var lane = e.target.closest && e.target.closest('.lane');
    if (lane && dragged) { e.preventDefault(); lane.classList.add('over'); }
  });
  document.addEventListener('dragleave', function (e) {
    var lane = e.target.closest && e.target.closest('.lane');
    if (lane && !lane.contains(e.relatedTarget)) lane.classList.remove('over');
  });
  document.addEventListener('drop', function (e) {
    var lane = e.target.closest && e.target.closest('.lane');
    if (!lane || !dragged) return;
    e.preventDefault();
    lane.classList.remove('over');
    var card = dragged, from = card.parentNode;
    lane.querySelector('.cards').appendChild(card);
    post(card.dataset.move, { status_id: lane.dataset.status }).then(function (r) {
      if (!r.ok) { from.appendChild(card); return r.json().then(function (j) { alert(j.error || 'Could not move task.'); }); }
      location.reload();
    });
  });

  // ---------- sortable (status settings) ----------
  var sortable = document.querySelector('[data-sortable]');
  if (sortable) {
    var drag = null;
    sortable.querySelectorAll('[data-id]').forEach(function (it) {
      it.draggable = true;
      it.addEventListener('dragstart', function () { drag = it; });
      it.addEventListener('dragover', function (e) { e.preventDefault(); });
      it.addEventListener('drop', function (e) {
        e.preventDefault();
        if (!drag || drag === it) return;
        var r = it.getBoundingClientRect();
        sortable.insertBefore(drag, e.clientY < r.top + r.height / 2 ? it : it.nextSibling);
        var order = Array.prototype.map.call(sortable.querySelectorAll('[data-id]'), function (x) { return x.dataset.id; });
        post(sortable.dataset.sortable, { order: order });
      });
    });
  }

  // ---------- gantt drag / resize ----------
  var gb = document.querySelector('.gbody');
  if (gb) {
    var dayW = parseInt(gb.dataset.dayw, 10);
    var gr = document.querySelector('.gantt');
    var today = gb.querySelector('.gtoday');
    if (today) gr.scrollLeft = Math.max(0, today.offsetLeft - gr.clientWidth / 3);
    gb.querySelectorAll('.gbar').forEach(function (bar) {
      var mode = null, startX = 0, left0 = 0, w0 = 0, moved = false;
      bar.addEventListener('pointerdown', function (e) {
        if (bar.dataset.ro) return;
        mode = e.target.classList.contains('rs') ? 'resize' : 'move';
        startX = e.clientX; left0 = parseInt(bar.style.left, 10); w0 = parseInt(bar.style.width, 10); moved = false;
        bar.setPointerCapture(e.pointerId); e.preventDefault();
      });
      bar.addEventListener('pointermove', function (e) {
        if (!mode) return;
        var dx = Math.round((e.clientX - startX) / dayW) * dayW;
        if (dx !== 0) moved = true;
        if (mode === 'move') bar.style.left = Math.max(0, left0 + dx) + 'px';
        else bar.style.width = Math.max(dayW, w0 + dx) + 'px';
      });
      bar.addEventListener('pointerup', function (e) {
        if (!mode) return;
        mode = null;
        if (!moved) { location.href = bar.dataset.href; return; }
        var base = new Date(gb.dataset.min + 'T00:00:00Z');
        var s = new Date(base.getTime() + (parseInt(bar.style.left, 10) / dayW) * 86400000);
        var d = new Date(s.getTime() + (parseInt(bar.style.width, 10) / dayW - 1) * 86400000);
        var iso = function (x) { return x.toISOString().slice(0, 10); };
        post(bar.dataset.update, { start_date: iso(s), due_date: iso(d) }, 'PUT').then(function () { location.reload(); });
      });
    });
  }

  // ---------- quick add (task list header) ----------
  document.querySelectorAll('[data-quickadd]').forEach(function (b) {
    b.addEventListener('click', function () {
      var box = document.getElementById(b.dataset.quickadd);
      box.style.display = box.style.display === 'none' ? 'flex' : 'none';
      var i = box.querySelector('input[name=name]'); if (i) i.focus();
    });
  });

// ---------- PWA ----------
if ('serviceWorker' in navigator && (location.protocol === 'https:' || location.hostname === 'localhost' || location.hostname === '127.0.0.1')) {
  window.addEventListener('load', function () { navigator.serviceWorker.register('/sw.js').catch(function () {}); });
}

// ---------- touch-friendly "move to" select on boards ----------
document.addEventListener('change', function (e) {
  var s = e.target.closest && e.target.closest('.move-sel');
  if (!s) return;
  PH.post(s.dataset.move, { status_id: s.value }).then(function (r) {
    if (!r.ok) { return r.json().then(function (j) { alert(j.error || 'Could not move.'); location.reload(); }); }
    location.reload();
  });
});
})();
