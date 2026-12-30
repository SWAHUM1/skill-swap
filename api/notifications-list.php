<?php
require __DIR__ . '/../includes/bootstrap.php';
$me = api(false);
$s = $pdo->prepare('SELECT id, type, title, body, related_url, is_read, created_at FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT 30');
$s->execute([$me['id']]);
$rows = $s->fetchAll();
foreach ($rows as &$r) { $r['time'] = local_dt($r['created_at'], 'd M, h:i A'); unset($r['created_at']); }
unset($r);
json_ok(['notifications' => $rows, 'unread' => unread_notifications((int)$me['id'])]);
