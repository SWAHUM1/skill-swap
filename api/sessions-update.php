<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/services.php';
$me = api();
$act = (string)($_POST['action'] ?? '');
$s = $pdo->prepare("SELECT s.*, er.sender_id, er.receiver_id FROM sessions s
    JOIN learning_rooms lr ON lr.id = s.room_id JOIN exchange_requests er ON er.id = lr.exchange_request_id
    WHERE s.id = ? AND (er.sender_id = ? OR er.receiver_id = ?) AND er.status = 'accepted'");
$s->execute([(int)($_POST['session_id'] ?? 0), $me['id'], $me['id']]);
$sess = $s->fetch();
if (!$sess) json_fail('Session not found.', 404);
if ($sess['status'] !== 'scheduled') json_fail('Only scheduled sessions can be changed.');
$other = (int)$sess['sender_id'] === (int)$me['id'] ? (int)$sess['receiver_id'] : (int)$sess['sender_id'];

if ($act === 'cancel') {
    $pdo->prepare("UPDATE sessions SET status = 'cancelled' WHERE id = ?")->execute([$sess['id']]);
    notify($other, 'session', 'Session cancelled', $me['name'] . ' cancelled "' . $sess['topic'] . '".', 'sessions.php');
    json_ok(['message' => 'Session cancelled.']);
}
if ($act === 'reschedule') {
    $when = local_to_utc((string)($_POST['starts_at'] ?? ''));
    if (!$when || strtotime($when . ' UTC') < time()) json_fail('Choose a valid time in the future.');
    $pdo->beginTransaction();
    $pdo->prepare('UPDATE sessions SET starts_at = ? WHERE id = ?')->execute([$when, $sess['id']]);
    $pdo->prepare('DELETE FROM session_confirmations WHERE session_id = ?')->execute([$sess['id']]);
    notify($other, 'session', 'Session rescheduled', $me['name'] . ' moved "' . $sess['topic'] . '" to ' . local_dt($when) . '.', 'sessions.php');
    $pdo->commit();
    json_ok(['message' => 'Session rescheduled.']);
}
json_fail('Unknown action.');
