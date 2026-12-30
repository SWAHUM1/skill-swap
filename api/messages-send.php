<?php
require __DIR__ . '/../includes/bootstrap.php';
$me = api();
$cid = (int)($_POST['conversation_id'] ?? 0);
$body = trim((string)($_POST['body'] ?? ''));
if ($body === '') json_fail('Type a message first.');
if (mb_strlen($body) > 2000) json_fail('Messages can be at most 2000 characters.');

$s = $pdo->prepare("SELECT er.sender_id, er.receiver_id FROM conversations c
    JOIN conversation_members cm ON cm.conversation_id = c.id AND cm.user_id = ?
    JOIN exchange_requests er ON er.id = c.exchange_request_id
    WHERE c.id = ? AND er.status = 'accepted'");
$s->execute([$me['id'], $cid]);
$c = $s->fetch();
if (!$c) json_fail('You cannot send messages in this conversation.', 403);

// Simple rate limit: at most 20 messages per minute per user
$s = $pdo->prepare('SELECT COUNT(*) FROM messages WHERE sender_id = ? AND created_at > (UTC_TIMESTAMP() - INTERVAL 1 MINUTE)');
$s->execute([$me['id']]);
if ((int)$s->fetchColumn() >= 20) json_fail('You are sending messages too quickly. Wait a moment.', 429);

$pdo->prepare('INSERT INTO messages (conversation_id, sender_id, body) VALUES (?,?,?)')->execute([$cid, $me['id'], $body]);
$id = (int)$pdo->lastInsertId();
$other = (int)$c['sender_id'] === (int)$me['id'] ? (int)$c['receiver_id'] : (int)$c['sender_id'];
$url = 'chat.php?c=' . $cid;
$s = $pdo->prepare("SELECT 1 FROM notifications WHERE user_id = ? AND type = 'message' AND related_url = ? AND is_read = 0");
$s->execute([$other, $url]);
if (!$s->fetch()) notify($other, 'message', 'New message', $me['name'] . ' sent you a message.', $url);
json_ok(['id' => $id]);
