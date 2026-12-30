<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/views.php';
$me = require_login();
if ($me['role'] === 'admin') { header('Location: admin.php'); exit; }
$uid = (int)$me['id'];
$st = $pdo->prepare("SELECT c.id, er.status, lr.id AS room_id, u.name AS partner,
    (SELECT m.body FROM messages m WHERE m.conversation_id = c.id AND m.is_deleted = 0 ORDER BY m.id DESC LIMIT 1) AS last_body,
    (SELECT COUNT(*) FROM messages m WHERE m.conversation_id = c.id AND m.sender_id <> ? AND (cm.last_read_at IS NULL OR m.created_at > cm.last_read_at)) AS unread
    FROM conversations c
    JOIN conversation_members cm ON cm.conversation_id = c.id AND cm.user_id = ?
    JOIN exchange_requests er ON er.id = c.exchange_request_id
    JOIN learning_rooms lr ON lr.exchange_request_id = er.id
    JOIN users u ON u.id = IF(er.sender_id = ?, er.receiver_id, er.sender_id)
    WHERE er.status IN ('accepted','completed') ORDER BY c.id DESC");
$st->execute([$uid, $uid, $uid]);
$convs = $st->fetchAll();
$requested = (int)($_GET['c'] ?? 0);
$sel = null;
foreach ($convs as $c) if ((int)$c['id'] === $requested) $sel = $c;
if ($requested && !$sel) {
    http_response_code(403);
    render_header('Chat');
    echo '<div class="empty">You do not have access to this conversation.</div>';
    render_footer();
    exit;
}
if (!$sel && $convs) $sel = $convs[0];
render_header('Chat', 'chat');
?>
<h1 style="font-size:2rem">Chat</h1>
<?php if (!$convs): ?>
  <div class="empty"><p>Chat opens after an exchange request is accepted.</p><a class="btn btn-sm" href="discover.php">Find partners</a></div>
<?php else: ?>
<div class="chat-layout">
  <nav class="conv-list" aria-label="Conversations">
    <?php foreach ($convs as $c): ?>
      <a href="?c=<?= (int)$c['id'] ?>" class="<?= (int)$c['id'] === (int)$sel['id'] ? 'on' : '' ?>">
        <strong><?= e($c['partner']) ?></strong> <?php if ((int)$c['unread'] > 0): ?><span class="badge-dot"><?= (int)$c['unread'] ?></span><?php endif; ?>
        <div class="muted"><?= e(mb_substr((string)$c['last_body'], 0, 40) ?: 'No messages yet') ?></div></a>
    <?php endforeach; ?>
  </nav>
  <section class="card chat-box" id="chat" data-conv="<?= (int)$sel['id'] ?>">
    <div class="row between" style="padding:.7rem 1rem;border-bottom:1px solid var(--line)">
      <strong><?= e($sel['partner']) ?></strong><a class="btn btn-sm" href="room.php?id=<?= (int)$sel['room_id'] ?>">Learning room</a></div>
    <div class="chat-msgs" id="chat-msgs" aria-live="polite"><p class="muted" id="chat-empty">No messages yet. Say hello!</p></div>
    <?php if ($sel['status'] === 'accepted'): ?>
    <form id="chat-form" class="chat-form"><input id="chat-input" maxlength="2000" placeholder="Write a message" aria-label="Message" autocomplete="off"><button class="btn btn-primary" type="submit">Send</button></form>
    <?php else: ?><p class="muted" style="padding:.8rem">This exchange is completed. The conversation is read-only.</p><?php endif; ?>
  </section>
</div>
<?php endif; ?>
<?php render_footer(['assets/js/chat.js']); ?>
