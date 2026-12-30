<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/views.php';
$me = require_login();
$s = $pdo->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT 50');
$s->execute([$me['id']]);
$rows = $s->fetchAll();
render_header('Notifications', 'notifications');
?>
<div class="row between"><h1 style="font-size:2rem">Notifications</h1>
  <button class="btn btn-sm js-act" data-api="api/notifications-read.php" data-params="{}">Mark all as read</button></div>
<?php if (!$rows): ?><div class="empty">You are all caught up.</div><?php endif; ?>
<?php foreach ($rows as $n): ?>
<article class="card <?= $n['is_read'] ? '' : 'is-unread' ?>">
  <div class="row between"><strong><?= e($n['title']) ?></strong><span class="muted"><?= e(local_dt($n['created_at'], 'd M, h:i A')) ?></span></div>
  <p><?= e($n['body']) ?></p>
  <div class="row gap">
    <?php if ($n['related_url']): ?><a class="btn btn-sm" href="<?= e($n['related_url']) ?>">Open</a><?php endif; ?>
    <?php if (!$n['is_read']): ?><button class="btn btn-sm js-act" data-api="api/notifications-read.php" data-params='<?= e(json_encode(['id' => (int)$n['id']])) ?>'>Mark read</button><?php endif; ?>
  </div>
</article>
<?php endforeach; ?>
<?php render_footer(); ?>
