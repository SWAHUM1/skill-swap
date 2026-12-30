(function () {
  'use strict';
  var meta = document.querySelector('meta[name=csrf]');
  var CSRF = meta ? meta.content : '';

  function toast(msg, type) {
    var box = document.getElementById('toast');
    if (!box) return;
    var t = document.createElement('div');
    t.className = 'toast-item' + (type === 'error' ? ' error' : '');
    t.textContent = msg;
    box.appendChild(t);
    setTimeout(function () { t.remove(); }, 4500);
  }

  // POST (FormData or plain object) or GET; always resolves to {success, data|error}
  async function api(url, data, method) {
    method = method || 'POST';
    var opt = { method: method, headers: { 'X-CSRF-Token': CSRF }, credentials: 'same-origin' };
    if (method === 'POST') {
      var fd;
      if (data instanceof FormData) fd = data;
      else { fd = new FormData(); Object.keys(data || {}).forEach(function (k) { fd.append(k, data[k]); }); }
      fd.set('csrf', CSRF);
      opt.body = fd;
    }
    try {
      var r = await fetch(url, opt);
      return await r.json();
    } catch (err) {
      return { success: false, error: 'Network or server error. Please try again.' };
    }
  }
  window.SS = { api: api, toast: toast, csrf: CSRF };

  function after(res, el) {
    var redirect = (res.data && res.data.redirect) || (el && el.dataset.redirect);
    if (redirect) location.href = redirect; else location.reload();
  }

  // Generic buttons: <button class="js-act" data-api="x.php" data-params='{"id":1}' data-confirm="Sure?">
  document.addEventListener('click', async function (e) {
    var b = e.target.closest('.js-act');
    if (!b) return;
    e.preventDefault();
    if (b.dataset.confirm && !window.confirm(b.dataset.confirm)) return;
    b.disabled = true;
    var res = await api(b.dataset.api, JSON.parse(b.dataset.params || '{}'));
    if (res.success) { if (res.data && res.data.message) toast(res.data.message); after(res, b); }
    else { toast(res.error, 'error'); b.disabled = false; }
  });

  // Generic forms: <form class="js-form" data-api="x.php" data-redirect="y.php">
  document.addEventListener('submit', async function (e) {
    var f = e.target.closest('form.js-form');
    if (!f) return;
    e.preventDefault();
    var err = f.querySelector('.form-error');
    if (err) err.textContent = '';
    if (!f.checkValidity()) { f.reportValidity(); return; }
    var btn = f.querySelector('[type=submit]');
    if (btn) btn.disabled = true;
    var res = await api(f.dataset.api, new FormData(f));
    if (res.success) { if (res.data && res.data.message) toast(res.data.message); after(res, f); }
    else { if (err) err.textContent = res.error; else toast(res.error, 'error'); if (btn) btn.disabled = false; }
  });

  // Password visibility toggle
  document.addEventListener('click', function (e) {
    var t = e.target.closest('.js-toggle-pw');
    if (!t) return;
    var inp = document.getElementById(t.dataset.target);
    if (inp) { inp.type = inp.type === 'password' ? 'text' : 'password'; t.textContent = inp.type === 'password' ? 'Show' : 'Hide'; }
  });

  // Copy buttons: <button class="js-copy" data-copy="https://...">
  document.addEventListener('click', async function (e) {
    var b = e.target.closest('.js-copy');
    if (!b) return;
    var text = b.dataset.copy || '';
    if (!text) return;
    try {
      await navigator.clipboard.writeText(text);
    } catch (err) {
      var t = document.createElement('textarea');
      t.value = text; t.setAttribute('readonly', ''); t.style.position = 'fixed'; t.style.opacity = '0';
      document.body.appendChild(t); t.select();
      try { document.execCommand('copy'); } catch (e2) {}
      t.remove();
    }
    toast(b.dataset.copyLabel || 'Copied.');
  });

  // Mobile menu
  var nt = document.querySelector('.nav-toggle');
  if (nt) nt.addEventListener('click', function () {
    var nav = document.querySelector('.main-nav');
    var open = nav.classList.toggle('open');
    nt.setAttribute('aria-expanded', open ? 'true' : 'false');
  });

  // Skill picker: <input class="js-skill-search" data-target="selectId">
  var timer;
  document.addEventListener('input', function (e) {
    var inp = e.target.closest('.js-skill-search');
    if (!inp) return;
    clearTimeout(timer);
    timer = setTimeout(async function () {
      var sel = document.getElementById(inp.dataset.target);
      var res = await api('api/skills-search.php?q=' + encodeURIComponent(inp.value), null, 'GET');
      if (!res.success || !sel) return;
      sel.innerHTML = '';
      if (!res.data.skills.length) { var o = document.createElement('option'); o.value = ''; o.textContent = 'No skills match'; sel.appendChild(o); return; }
      res.data.skills.forEach(function (s) {
        var o = document.createElement('option'); o.value = s.id; o.textContent = s.name + ' (' + s.category + ')'; sel.appendChild(o);
      });
    }, 250);
  });

  // Notification badge polling (paused while the tab is hidden)
  var badge = document.getElementById('notif-badge');
  if (badge) setInterval(async function () {
    if (document.hidden) return;
    var res = await api('api/notifications-list.php', null, 'GET');
    if (res.success) { badge.textContent = res.data.unread; badge.hidden = !res.data.unread; }
  }, 30000);
})();
