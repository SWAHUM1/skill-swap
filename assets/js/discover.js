(function () {
  'use strict';
  var form = document.getElementById('filters');
  var results = document.getElementById('results');
  var more = document.getElementById('load-more');
  var count = document.getElementById('result-count');
  var offset = 0;

  function el(tag, cls, text) { var n = document.createElement(tag); if (cls) n.className = cls; if (text !== undefined) n.textContent = text; return n; }
  function chipList(names, cls) {
    var wrap = el('div', 'chip-row');
    if (!names.length) wrap.appendChild(el('span', 'muted', 'None listed'));
    names.forEach(function (n) { wrap.appendChild(el('span', 'chip ' + (cls || ''), n)); });
    return wrap;
  }

  function card(m) {
    var c = el('article', 'match-card');
    var top = el('div', 'match-card-top');
    var img = el('img', 'avatar avatar-lg');
    img.src = 'api/avatar.php?id=' + encodeURIComponent(m.user_id);
    img.alt = m.name + ' profile photo'; img.width = 64; img.height = 64; img.loading = 'lazy';
    top.appendChild(img);
    var left = el('div', 'match-card-name');
    var h = el('h3'); var a = el('a', '', m.name); a.href = 'member.php?id=' + m.user_id; h.appendChild(a); left.appendChild(h);
    left.appendChild(el('span', 'match-tag ' + m.type, m.label));
    top.appendChild(left);
    var sc = el('div', 'score', String(m.score)); sc.appendChild(el('small', '', '% match')); top.appendChild(sc);
    c.appendChild(top);
    var meta = [m.college, m.branch].filter(Boolean).join(' · ');
    if (meta) c.appendChild(el('p', 'muted match-meta', meta));
    if (m.bio) c.appendChild(el('p', 'match-bio', m.bio));
    var teach = el('div', 'skill-mini'); teach.appendChild(el('strong', '', 'Teaches')); teach.appendChild(chipList(m.teaches)); c.appendChild(teach);
    var learn = el('div', 'skill-mini'); learn.appendChild(el('strong', '', 'Wants to learn')); learn.appendChild(chipList(m.learns, 'learn')); c.appendChild(learn);
    var ul = el('ul', 'reasons'); m.reasons.forEach(function (r) { ul.appendChild(el('li', '', r)); }); c.appendChild(ul);
    var foot = el('div', 'match-card-foot');
    foot.appendChild(el('span', 'muted', m.review_count ? ('★ ' + m.avg_rating + ' · ' + m.review_count + ' review' + (m.review_count === 1 ? '' : 's')) : 'No reviews yet'));
    var btn = el('a', 'btn btn-primary btn-sm', 'View profile'); btn.href = 'member.php?id=' + m.user_id; foot.appendChild(btn);
    c.appendChild(foot);
    return c;
  }

  async function load(reset) {
    if (reset) { offset = 0; results.innerHTML = ''; count.textContent = 'Finding partners…'; }
    var loading = el('div', 'empty', reset ? 'Finding partners…' : 'Loading more…'); results.appendChild(loading);
    var qs = new URLSearchParams(new FormData(form)); qs.set('offset', offset);
    var res = await SS.api('api/matches.php?' + qs.toString(), null, 'GET');
    loading.remove();
    if (!res.success) { results.appendChild(el('p', 'form-error', res.error)); count.textContent = ''; return; }
    var d = res.data;
    if (reset && !d.matches.length) {
      var e = el('div', 'empty');
      e.appendChild(el('p', '', d.has_skills === false
        ? 'Add skills you can teach and want to learn to see matches.'
        : 'No members match yet. Try a different skill or clear the filters.'));
      var l = el('a', 'btn btn-sm', 'Edit my skills'); l.href = 'skills.php'; e.appendChild(l);
      results.appendChild(e);
      count.textContent = 'No partners found';
    } else {
      d.matches.forEach(function (m) { results.appendChild(card(m)); });
      count.textContent = d.total + ' partner' + (d.total === 1 ? '' : 's') + ' found';
    }
    offset += d.matches.length;
    more.hidden = offset >= d.total;
  }

  form.addEventListener('submit', function (e) { e.preventDefault(); load(true); });
  form.addEventListener('reset', function () { setTimeout(function () { load(true); }, 0); });
  more.addEventListener('click', function () { load(false); });
  load(true);
})();
