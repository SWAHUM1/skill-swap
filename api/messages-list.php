<?php
require __DIR__ . '/../includes/bootstrap.php';
$me = api(false);
$cid = (int)($_GET['conversation_id'] ?? 0);
$after = max(0, (int)($_GET['after_id'] ?? 0));

$s = $pdo->prepare("SELECT c.id FROM conversations c
    JOIN conversation_members cm ON cm.conversation_id = c.id AND cm.user_id = ?
    JOIN exchange_requests er ON er.id = c.exchange_request_id
    WHERE c.id = ? AND er.status IN ('accepted','completed')");
$s->execute([$me['id'], $cid]);
if (!$s->fetch()) json_fail('Conversation not found.', 403);

if ($after > 0) {
    $q = $pdo->prepare('SELECT m.id, m.sender_id, u.name, m.body, m.created_at FROM messages m JOIN users u ON u.id = m.sender_id
        WHERE m.conversation_id = ? AND m.id > ? AND m.is_deleted = 0 ORDER BY m.id ASC LIMIT 100');
    $q->execute([$cid, $after]);
    $rows = $q->fetchAll();
} else {
    $q = $pdo->prepare('SELECT m.id, m.sender_id, u.name, m.body, m.created_at FROM messages m JOIN users u ON u.id = m.sender_id
        WHERE m.conversation_id = ? AND m.is_deleted = 0 ORDER BY m.id DESC LIMIT 100');
    $q->execute([$cid]);
    $rows = array_reverse($q->fetchAll());
}
foreach ($rows as &$r) {
    $r['id'] = (int)$r['id'];
    $r['mine'] = (int)$r['sender_id'] === (int)$me['id'];
    $r['time'] = local_dt($r['created_at'], 'd M, h:i A');
    unset($r['created_at'], $r['sender_id']);
}
unset($r);
$pdo->prepare('UPDATE conversation_members SET last_read_at = UTC_TIMESTAMP() WHERE conversation_id = ? AND user_id = ?')->execute([$cid, $me['id']]);
json_ok(['messages' => $rows]);
