(function () {
  'use strict';
  var box = document.getElementById('chat');
  if (!box) return;
  var cid = box.dataset.conv, msgs = document.getElementById('chat-msgs');
  var form = document.getElementById('chat-form'), input = document.getElementById('chat-input');
  var lastId = 0;
  var polling = false;

  function add(m) {
    var d = document.createElement('div');
    d.className = 'msg' + (m.mine ? ' mine' : '');
    d.textContent = m.body;                 // textContent = never renders HTML
    var s = document.createElement('small');
    s.textContent = (m.mine ? 'You' : m.name) + ' - ' + m.time;
    d.appendChild(s);
    msgs.appendChild(d);
    lastId = Math.max(lastId, m.id);
  }

  async function poll() {
    if (document.hidden || polling) return;
    polling = true;
    try {
      var res = await SS.api('api/messages-list.php?conversation_id=' + cid + '&after_id=' + lastId, null, 'GET');
      if (!res.success) return;
      var atBottom = msgs.scrollTop + msgs.clientHeight >= msgs.scrollHeight - 40;
      var first = lastId === 0;
      res.data.messages.forEach(add);
      var empty = document.getElementById('chat-empty');
      if (empty && lastId > 0) empty.remove();
      if (first || (atBottom && res.data.messages.length)) msgs.scrollTop = msgs.scrollHeight;
    } finally {
      polling = false;
    }
  }

  if (form) form.addEventListener('submit', async function (e) {
    e.preventDefault();
    var text = input.value.trim();
    if (!text) return;
    var btn = form.querySelector('button'); btn.disabled = true;
    try {
      var res = await SS.api('api/messages-send.php', { conversation_id: cid, body: text });
      if (res.success) { input.value = ''; await poll(); msgs.scrollTop = msgs.scrollHeight; }
      else SS.toast(res.error, 'error');
    } finally { btn.disabled = false; }
  });

  poll();
  setInterval(poll, 3000);   // AJAX polling every 3 seconds while the chat is open
  document.addEventListener('visibilitychange', function () { if (!document.hidden) poll(); });
})();
