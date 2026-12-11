/* FreshCycle front-end: sidebar, bell dropdown, modals, live "remaining" calculation, new fruit type */
(function () {
  var body = document.body;
  var token = (document.querySelector('meta[name="csrf-token"]') || {}).content;
  var mq = window.matchMedia('(max-width:820px)');

  // ----- Sidebar (hamburger toggles icon-only mode)
  if (mq.matches || localStorage.getItem('fc_sb') === '1') body.classList.add('sb-collapsed');
  var toggle = document.getElementById('menuToggle');
  if (toggle) toggle.addEventListener('click', function () {
    body.classList.toggle('sb-collapsed');
    if (!mq.matches) localStorage.setItem('fc_sb', body.classList.contains('sb-collapsed') ? '1' : '0');
  });

  // ----- Bell dropdown
  var bell = document.getElementById('bellBtn'), menu = document.getElementById('bellMenu');
  if (bell && menu) {
    bell.addEventListener('click', function (e) { e.stopPropagation(); menu.classList.toggle('open'); });
    document.addEventListener('click', function (e) { if (!menu.contains(e.target)) menu.classList.remove('open'); });
  }

  // ----- Modals
  function lowerFirst(s) { return s.charAt(0).toLowerCase() + s.slice(1); }
  function openModal(id, trigger) {
    var m = document.getElementById(id);
    if (!m) return;
    if (trigger) {
      var form = m.querySelector('form[data-dyn]') || m.querySelector('form');
      if (trigger.dataset.action && form) form.action = trigger.dataset.action;
      Object.keys(trigger.dataset).forEach(function (k) {
        if (k.indexOf('slot') === 0 && k.length > 4) {
          m.querySelectorAll('[data-slot="' + lowerFirst(k.slice(4)) + '"]').forEach(function (el) { el.textContent = trigger.dataset[k]; });
        } else if (k.indexOf('input') === 0 && k.length > 5) {
          var inp = m.querySelector('[name="' + lowerFirst(k.slice(5)) + '"]');
          if (inp) inp.value = trigger.dataset[k];
        }
      });
    }
    m.classList.add('open');
    var first = m.querySelector('input:not([type=hidden]):not([readonly]), select, textarea');
    if (first && !trigger) { try { first.focus(); } catch (e) {} }
  }
  function closeModal(m) { if (m) m.classList.remove('open'); }
  window.fcOpen = openModal;

  function refreshFruitTypes() {
    var sel = document.getElementById('batchFruit');
    if (!sel || !sel.dataset.url) return;
    fetch(sel.dataset.url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (list) {
        if (!list) return;
        var keep = sel.value, newOpt = sel.querySelector('option[value="__new__"]');
        Array.prototype.slice.call(sel.options).forEach(function (op) { if (op.value !== '__new__') sel.remove(op.index); });
        list.forEach(function (t) {
          var op = new Option(t.name, t.id); op.dataset.shelf = t.shelf; op.dataset.unit = t.unit; sel.add(op, newOpt);
        });
        if (keep && keep !== '__new__' && sel.querySelector('option[value="' + keep + '"]')) { sel.value = keep; }
        else { sel.selectedIndex = 0; sel.dispatchEvent(new Event('change')); }
      })
      .catch(function () {});
  }

  document.addEventListener('click', function (e) {
    var o = e.target.closest('[data-open]');
    if (o && o.dataset.open === 'addBatchModal') refreshFruitTypes();
    if (o) { e.preventDefault(); var par = o.closest('.modal-overlay'); if (par) closeModal(par); openModal(o.dataset.open, o); return; }
    var b = e.target.closest('[data-back]');
    if (b) {
      e.preventDefault(); closeModal(b.closest('.modal-overlay'));
      var sel = document.getElementById('batchFruit');
      if (sel && sel.value === '__new__') sel.selectedIndex = 0;
      openModal(b.dataset.back); return;
    }
    var c = e.target.closest('[data-close]');
    if (c) { e.preventDefault(); closeModal(c.closest('.modal-overlay')); return; }
    if (e.target.classList && e.target.classList.contains('modal-overlay')) closeModal(e.target);
    var f = e.target.closest('.flash');
    if (f) f.remove();
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') document.querySelectorAll('.modal-overlay.open').forEach(closeModal);
  });
  if (body.dataset.openModal) openModal(body.dataset.openModal);

  // ----- Batch details pop-up (loaded from the server when a row is clicked)
  document.querySelectorAll('.js-batch-row').forEach(function (row) {
    row.addEventListener('click', function (e) {
      if (e.target.closest('a,button')) return;
      var target = document.getElementById('batchDetailBody');
      target.innerHTML = '<p class="muted center">Loading…</p>';
      openModal('batchModal');
      fetch(row.dataset.url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
        .then(function (r) { return r.text(); })
        .then(function (html) { target.innerHTML = html; })
        .catch(function () { target.innerHTML = '<p class="alert-error">Could not load this batch. Please try again.</p>'; });
    });
  });

  // ----- "Remaining (auto)" in the Record sale / Log waste pop-ups
  function fmt(n) { return String(Math.round(n * 100) / 100); }
  document.querySelectorAll('[data-calc]').forEach(function (f) {
    var s = f.querySelector('.js-batch'), q = f.querySelector('.js-qty'), r = f.querySelector('.js-rem'), lab = f.querySelector('.js-unit');
    if (!s || !q || !r) return;
    function upd() {
      var opt = s.selectedOptions[0];
      var rem = parseFloat((opt && opt.dataset.remaining) || 0);
      var qty = parseFloat(q.value || 0);
      if (isNaN(qty)) qty = 0;
      var left = Math.max(rem - qty, 0);
      var word = opt ? (left === 1 ? opt.dataset.us : opt.dataset.up) : '';
      if (opt) { q.step = opt.dataset.step || '0.01'; q.min = q.step; if (lab) lab.textContent = opt.dataset.up || ''; }
      r.value = fmt(left) + ' ' + (word || '');
      r.style.color = qty > rem ? '#b3261e' : '';
    }
    s.addEventListener('change', upd); q.addEventListener('input', upd); upd();
  });

  // ----- Add batch: shelf-life prefill and "+ Add new fruit type"
  var fruitSel = document.getElementById('batchFruit'), shelf = document.getElementById('batchShelf');
  if (fruitSel && shelf) {
    var unitSel = document.getElementById('batchUnit'), qtyIn = document.getElementById('qty');
    function applyStep() { if (unitSel && qtyIn) { var u = unitSel.selectedOptions[0]; if (u) { qtyIn.step = u.dataset.step || '0.01'; qtyIn.min = qtyIn.step; } } }
    if (unitSel) { unitSel.addEventListener('change', function () { unitSel.dataset.touched = '1'; applyStep(); }); applyStep(); }
    shelf.addEventListener('input', function () { shelf.dataset.touched = '1'; });
    fruitSel.addEventListener('change', function () {
      if (fruitSel.value === '__new__') {
        closeModal(document.getElementById('addBatchModal')); openModal('newFruitModal'); return;
      }
      var o = fruitSel.selectedOptions[0];
      if (o && o.dataset.shelf && !shelf.dataset.touched) shelf.value = o.dataset.shelf;
      if (o && o.dataset.unit && unitSel) { unitSel.value = o.dataset.unit; delete unitSel.dataset.touched; applyStep(); }
    });
  }
  var nf = document.getElementById('newFruitForm');
  if (nf) nf.addEventListener('submit', function (e) {
    e.preventDefault();
    var err = document.getElementById('newFruitError'); err.style.display = 'none';
    fetch(nf.action, { method: 'POST', headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json' }, body: new FormData(nf) })
      .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
      .then(function (res) {
        if (!res.ok) {
          var msg = res.j.errors ? Object.values(res.j.errors)[0][0] : (res.j.message || 'Could not save this fruit.');
          err.textContent = msg; err.style.display = 'block'; return;
        }
        var opt = new Option(res.j.name, res.j.id); opt.dataset.shelf = res.j.shelf; opt.dataset.unit = res.j.unit;
        fruitSel.add(opt, fruitSel.options[fruitSel.options.length - 1]);
        fruitSel.value = res.j.id; shelf.value = res.j.shelf; delete shelf.dataset.touched;
        var us = document.getElementById('batchUnit'); if (us && res.j.unit) { us.value = res.j.unit; us.dispatchEvent(new Event('change')); }
        nf.reset(); closeModal(document.getElementById('newFruitModal')); openModal('addBatchModal');
      })
      .catch(function () { err.textContent = 'Network problem. Please try again.'; err.style.display = 'block'; });
  });

  // ----- Show / hide password
  document.querySelectorAll('.pw-wrap button').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var inp = btn.parentNode.querySelector('input'); var show = inp.type === 'password';
      inp.type = show ? 'text' : 'password';
      btn.innerHTML = '<i class="bi ' + (show ? 'bi-eye' : 'bi-eye-slash') + '"></i>';
    });
  });

  // ----- Stop double submits
  document.addEventListener('submit', function (e) {
    if (e.target.id === 'newFruitForm') return;
    var b = e.target.querySelector('button[type=submit]');
    if (b) setTimeout(function () { b.disabled = true; }, 0);
  });
  window.addEventListener('pageshow', function () {
    document.querySelectorAll('button[type=submit]:disabled').forEach(function (b) { b.disabled = false; });
  });

  // ----- Live updates: marked regions refresh by themselves (support chat) without reloading the page
  if (document.querySelector('[data-live]')) {
    var liveBusy = false;
    setInterval(function () {
      if (document.hidden || liveBusy) return;
      liveBusy = true;
      fetch(location.href, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
        .then(function (r) { return r.ok ? r.text() : null; })
        .then(function (html) {
          if (!html) return;
          var doc = new DOMParser().parseFromString(html, 'text/html');
          document.querySelectorAll('[data-live]').forEach(function (el) {
            var fresh = doc.querySelector('[data-live="' + el.dataset.live + '"]');
            if (fresh && fresh.innerHTML !== el.innerHTML) el.innerHTML = fresh.innerHTML;
          });
        })
        .catch(function () {})
        .then(function () { liveBusy = false; });
    }, 4000);
  }

  // ----- Bell icon: new notifications show up without reloading
  var bellWrap = document.querySelector('.bell-wrap[data-poll]');
  if (bellWrap) {
    setInterval(function () {
      if (document.hidden) return;
      fetch(bellWrap.dataset.poll, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
        .then(function (r) {
          if (r.redirected || (r.headers.get('content-type') || '').indexOf('json') === -1) { window.location.href = r.url; return null; }
          return r.ok ? r.json() : null;
        })
        .then(function (j) {
          if (!j) return;
          var b = bellWrap.querySelector('[data-bell-badge]');
          if (b) { b.textContent = j.label; b.style.display = j.unread > 0 ? '' : 'none'; }
          var items = bellWrap.querySelector('[data-bell-items]');
          if (items && items.innerHTML.trim() !== j.html.trim()) items.innerHTML = j.html;
        })
        .catch(function () {});
    }, 6000);
  }

  // ----- Profile picture preview
  document.querySelectorAll('.avatar-edit input[type=file]').forEach(function (inp) {
    inp.addEventListener('change', function () {
      var file = inp.files && inp.files[0];
      if (!file) return;
      var box = inp.closest('.avatar-edit'), old = box.querySelector('.avatar');
      var img = document.createElement('img');
      img.className = 'avatar lg'; img.alt = 'Preview';
      img.src = URL.createObjectURL(file);
      if (old) old.replaceWith(img);
    });
  });
})();



/* Copy button (temporary password) */
document.addEventListener('click', function (e) {
  var b = e.target.closest('[data-copy]');
  if (!b) return;
  var el = document.querySelector(b.dataset.copy);
  if (!el) return;
  var text = el.textContent.trim();
  var done = function () {
    var old = b.innerHTML;
    b.innerHTML = '<i class="bi bi-check2"></i> Copied!';
    setTimeout(function () { b.innerHTML = old; }, 1800);
  };
  if (navigator.clipboard && window.isSecureContext) {
    navigator.clipboard.writeText(text).then(done);
  } else {
    var ta = document.createElement('textarea');
    ta.value = text; document.body.appendChild(ta); ta.select();
    try { document.execCommand('copy'); done(); } catch (err) {}
    document.body.removeChild(ta);
  }
});