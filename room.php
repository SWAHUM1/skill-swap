<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/services.php';
require __DIR__ . '/includes/views.php';
$me = require_login();
$uid = (int)$me['id'];
$room = room_access($pdo, (int)($_GET['id'] ?? 0), $uid);
if (!$room) { http_response_code(403); render_header('Learning room'); echo '<div class="empty">You do not have access to this learning room.</div>'; render_footer(); exit; }
$partnerId = other_party($room, $uid);
$partner = user_name($pdo, $partnerId);
$s = $pdo->prepare('SELECT id FROM conversations WHERE exchange_request_id = ?'); $s->execute([$room['exchange_request_id']]); $convId = (int)$s->fetchColumn();
$s = $pdo->prepare('SELECT o.*, u.name AS by_name FROM learning_objectives o JOIN users u ON u.id = o.created_by WHERE o.room_id = ? ORDER BY o.id'); $s->execute([$room['id']]); $objs = $s->fetchAll();
$done = count(array_filter($objs, fn($o) => $o['is_completed'])); $pct = $objs ? (int)round(100 * $done / count($objs)) : 0;
$s = $pdo->prepare('SELECT r.*, u.name AS up_name FROM resources r JOIN users u ON u.id = r.uploader_id WHERE r.room_id = ? ORDER BY r.id DESC'); $s->execute([$room['id']]); $files = $s->fetchAll();
$sessions = sessions_for_user($pdo, $uid, (int)$room['id']);
$active = $room['status'] === 'active' && $room['req_status'] === 'accepted';
render_header($room['title'], 'chat');
?>
<div class="row between"><h1 style="font-size:2rem"><?= e($room['title']) ?></h1><?= badge($room['req_status']) ?></div>
<p class="muted">Participants: you and <a href="member.php?id=<?= $partnerId ?>"><?= e($partner) ?></a>
  <?php if ($convId): ?>&middot; <a href="chat.php?c=<?= $convId ?>">Open chat</a><?php endif; ?></p>
<div class="grid g2">
<section class="card"><h2>Learning objectives</h2>
  <div class="progress" aria-label="Progress"><span style="width:<?= $pct ?>%"></span></div>
  <p class="muted"><?= $done ?> of <?= count($objs) ?> done. This checklist tracks effort; it does not certify mastery.</p>
  <?php if (!$objs): ?><div class="empty">No objectives yet. Add the first one below.</div><?php endif; ?>
  <?php foreach ($objs as $o): ?>
    <div class="check-row <?= $o['is_completed'] ? 'done' : '' ?>">
      <button class="btn btn-sm js-act" data-api="api/objectives-save.php" data-params='<?= e(json_encode(['action' => 'toggle', 'id' => (int)$o['id']])) ?>' aria-label="Toggle objective"><?= $o['is_completed'] ? '&#10003;' : '&#9744;' ?></button>
      <span class="grow"><?= e($o['title']) ?> <small class="muted">by <?= e($o['by_name']) ?></small></span>
      <button class="btn btn-sm btn-danger js-act" data-api="api/objectives-save.php" data-params='<?= e(json_encode(['action' => 'delete', 'id' => (int)$o['id']])) ?>' data-confirm="Delete this objective?">Delete</button>
    </div>
  <?php endforeach; ?>
  <?php if ($active): ?>
  <form class="js-form form-inline mt" data-api="api/objectives-save.php">
    <input type="hidden" name="action" value="add"><input type="hidden" name="room_id" value="<?= (int)$room['id'] ?>">
    <label class="grow">New objective <input name="title" maxlength="200" required placeholder="e.g. Understand ArrayList"></label>
    <button class="btn btn-primary btn-sm" type="submit">Add</button><p class="form-error" role="alert"></p></form>
  <?php endif; ?>
</section>
<section class="card"><h2>Shared resources</h2>
  <?php if (!$files): ?><div class="empty">No files shared yet.</div><?php endif; ?>
  <?php foreach ($files as $f): ?>
    <p><a href="api/resource-download.php?id=<?= (int)$f['id'] ?>"><?= e($f['original_name']) ?></a>
      <span class="muted">(<?= e(number_format($f['file_size'] / 1024, 0)) ?> KB, <?= e($f['up_name']) ?>, <?= e(local_dt($f['created_at'], 'd M')) ?>)</span></p>
  <?php endforeach; ?>
  <?php if ($active): ?>
  <form class="js-form mt" data-api="api/resources-upload.php" enctype="multipart/form-data">
    <input type="hidden" name="room_id" value="<?= (int)$room['id'] ?>">
    <label>Upload a file (PDF, PPTX, DOCX, PNG, JPG - max 5 MB) <input type="file" name="file" required accept=".pdf,.pptx,.docx,.png,.jpg,.jpeg"></label>
    <p class="form-error" role="alert"></p><button class="btn btn-primary btn-sm" type="submit">Upload</button></form>
  <?php endif; ?>
</section>
</div>

<h2 class="mt">Sessions</h2>
<?php if ($active): ?>
<details class="card"><summary><strong>Schedule a session</strong></summary>
  <form class="js-form mt" data-api="api/sessions-create.php" id="sform">
    <input type="hidden" name="room_id" value="<?= (int)$room['id'] ?>">
    <div class="grid g2">
      <label>Topic <input name="topic" required maxlength="200" placeholder="e.g. Java classes and objects"></label>
      <label>Who teaches? <select name="teacher_id"><option value="<?= $uid ?>">Me</option><option value="<?= $partnerId ?>"><?= e($partner) ?></option></select></label>
      <label>Date and time (<?= e(APP_TIMEZONE) ?>) <input type="datetime-local" name="starts_at" required></label>
      <label>Duration (minutes) <input type="number" name="duration_minutes" min="15" max="240" step="5" value="60" required></label>
      <label>Mode <select name="mode" id="mode"><option value="online">Online (Jitsi / Google Meet / video link)</option><option value="offline">In person</option><option value="async">Asynchronous (notes and files)</option></select></label>
      <div id="url-box">
        <label>Google Meet or video link <span class="field-hint">optional</span> <input type="url" name="meeting_url" id="meeting-url" placeholder="https://meet.jit.si/... or https://meet.google.com/abc-defg-hij"></label>
        <div class="meet-helper">
          <a class="btn btn-sm btn-ghost" href="https://meet.google.com/new" target="_blank" rel="noopener noreferrer"><?= svg_icon('meet', 16) ?> Create Google Meet</a>
          <button class="btn btn-sm btn-ghost" type="button" id="create-jitsi"><?= svg_icon('meet', 16) ?> Create Jitsi guest room</button>
          <span>Jitsi guest rooms open for both of you without a Google account; anyone with the link can join, so share it only with your partner. Google Meet needs a Google account.</span>
        </div>
      </div>
      <label id="loc-box" hidden>Agreed public meeting place <input name="location_text" maxlength="200" placeholder="e.g. Library entrance"></label>
    </div>
    <p class="form-error" role="alert"></p><button class="btn btn-primary" type="submit">Schedule session</button>
  </form>
</details>
<script>
(function () {
  var mode = document.getElementById('mode');
  var urlBox = document.getElementById('url-box');
  var urlInput = document.getElementById('meeting-url');
  var locBox = document.getElementById('loc-box');
  var locInput = locBox.querySelector('input[name=location_text]');
  function syncMode() {
    var online = mode.value === 'online';
    var offline = mode.value === 'offline';
    urlBox.hidden = !online;
    locBox.hidden = !offline;
    urlInput.required = false;
    locInput.required = offline;
    if (!online) urlInput.value = '';
    if (!offline) locInput.value = '';
  }
  var jitsi = document.getElementById('create-jitsi');
  if (jitsi) jitsi.addEventListener('click', function () {
    var code = 'SkillSwap-' + Math.random().toString(36).slice(2, 8) + '-' + Math.random().toString(36).slice(2, 8);
    urlInput.value = 'https://meet.jit.si/' + code;
    urlInput.focus();
  });
  mode.addEventListener('change', syncMode);
  syncMode();
})();
</script>
<?php endif; ?>
<?php if (!$sessions): ?><div class="empty">No sessions scheduled yet.</div><?php endif; ?>
<?php foreach ($sessions as $x) render_session_card($x, $uid); ?>
<?php render_footer(); ?>
