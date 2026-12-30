<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/services.php';
require __DIR__ . '/includes/views.php';
$me = require_login();
$uid = (int)$me['id'];
$tabs = ['received' => 'Received', 'sent' => 'Sent', 'accepted' => 'Accepted', 'rejected' => 'Rejected', 'cancelled' => 'Cancelled', 'completed' => 'Completed'];
$tab = $_GET['tab'] ?? 'received';
if (!isset($tabs[$tab])) $tab = 'received';

$base = "SELECT er.*, su.name AS sender_name, ru.name AS receiver_name, os.name AS offered, rs.name AS requested,
    (SELECT lr.id FROM learning_rooms lr WHERE lr.exchange_request_id = er.id) AS room_id
    FROM exchange_requests er JOIN users su ON su.id = er.sender_id JOIN users ru ON ru.id = er.receiver_id
    LEFT JOIN request_skills x ON x.request_id = er.id LEFT JOIN skills os ON os.id = x.offered_skill_id LEFT JOIN skills rs ON rs.id = x.requested_skill_id ";
if ($tab === 'received') { $q = $base . "WHERE er.receiver_id = ? AND er.status = 'pending' ORDER BY er.id DESC"; }
elseif ($tab === 'sent') { $q = $base . "WHERE er.sender_id = ? AND er.status = 'pending' ORDER BY er.id DESC"; }
else { $q = $base . "WHERE (er.sender_id = ? OR er.receiver_id = ?) AND er.status = '" . $tab . "' ORDER BY er.id DESC"; }
$st = $pdo->prepare($q);
$st->execute(in_array($tab, ['received', 'sent'], true) ? [$uid] : [$uid, $uid]);
$rows = $st->fetchAll();
render_header('Requests', 'requests');
?>
<h1 style="font-size:2rem">Exchange requests</h1>
<nav class="tabs" aria-label="Request status"><?php foreach ($tabs as $k => $l): ?><a class="<?= $tab === $k ? 'on' : '' ?>" href="?tab=<?= e($k) ?>"><?= e($l) ?></a><?php endforeach; ?></nav>
<?php if (!$rows): ?><div class="empty"><p>No <?= e(strtolower($tabs[$tab])) ?> requests.</p><a class="btn btn-sm" href="discover.php">Find partners</a></div><?php endif; ?>
<?php foreach ($rows as $r):
    $isSender = (int)$r['sender_id'] === $uid;
    $partner = $isSender ? $r['receiver_name'] : $r['sender_name'];
    $act = fn($a) => e(json_encode(['id' => (int)$r['id'], 'action' => $a])); ?>
<article class="card">
  <div class="row between"><h3><?= $isSender ? 'To ' : 'From ' ?><a href="member.php?id=<?= $isSender ? (int)$r['receiver_id'] : (int)$r['sender_id'] ?>"><?= e($partner) ?></a></h3><?= badge($r['status']) ?></div>
  <div class="swap"><div class="side"><?= e($r['requested'] ?: 'A skill') ?><small>wanted by <?= $isSender ? 'you' : e($r['sender_name']) ?></small></div>
    <span class="arrow" aria-hidden="true">&#8644;</span>
    <div class="side"><?= e($r['offered'] ?: 'No specific skill') ?><small>offered in return</small></div></div>
  <?php if ($r['message']): ?><p>&ldquo;<?= e($r['message']) ?>&rdquo;</p><?php endif; ?>
  <p class="muted">Sent <?= e(local_dt($r['created_at'], 'd M Y, h:i A')) ?></p>
  <div class="row gap">
    <?php if ($r['status'] === 'pending' && !$isSender): ?>
      <button class="btn btn-primary btn-sm js-act" data-api="api/requests-update.php" data-params='<?= $act('accept') ?>'>Accept</button>
      <button class="btn btn-sm js-act" data-api="api/requests-update.php" data-params='<?= $act('reject') ?>'>Decline</button>
    <?php elseif ($r['status'] === 'pending' && $isSender): ?>
      <button class="btn btn-sm btn-danger js-act" data-confirm="Cancel this request?" data-api="api/requests-update.php" data-params='<?= $act('cancel') ?>'>Cancel request</button>
    <?php elseif ($r['status'] === 'accepted'): ?>
      <a class="btn btn-primary btn-sm" href="room.php?id=<?= (int)$r['room_id'] ?>">Open learning room</a>
      <button class="btn btn-sm js-act" data-api="api/requests-update.php" data-params='<?= $act('complete') ?>' data-confirm="Mark this exchange as completed? This closes the learning room.">Mark exchange completed</button>
      <button class="btn btn-sm btn-danger js-act" data-confirm="Cancel this exchange?" data-api="api/requests-update.php" data-params='<?= $act('cancel') ?>'>Cancel exchange</button>
    <?php endif; ?>
  </div>
</article>
<?php endforeach; ?>
<?php render_footer(); ?>
