<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/services.php';
$me = api();
$act = (string)($_POST['action'] ?? 'confirm');
if (!in_array($act, ['confirm', 'dispute'], true)) json_fail('Unknown action.');

$pdo->beginTransaction();
try {
    $s = $pdo->prepare("SELECT s.*, er.sender_id, er.receiver_id FROM sessions s
        JOIN learning_rooms lr ON lr.id = s.room_id JOIN exchange_requests er ON er.id = lr.exchange_request_id
        WHERE s.id = ? AND (er.sender_id = ? OR er.receiver_id = ?) AND er.status IN ('accepted','completed') FOR UPDATE");
    $s->execute([(int)($_POST['session_id'] ?? 0), $me['id'], $me['id']]);
    $sess = $s->fetch();
    if (!$sess) { $pdo->rollBack(); json_fail('Session not found.', 404); }
    if ($sess['status'] !== 'scheduled') { $pdo->rollBack(); json_fail('This session is not awaiting confirmation.'); }
    $other = (int)$sess['sender_id'] === (int)$me['id'] ? (int)$sess['receiver_id'] : (int)$sess['sender_id'];

    if ($act === 'dispute') {
        $pdo->prepare("UPDATE sessions SET status = 'disputed' WHERE id = ?")->execute([$sess['id']]);
        $pdo->prepare('INSERT INTO reports (reporter_id, reported_user_id, reason, details) VALUES (?,?,?,?)')
            ->execute([$me['id'], $other, 'Session dispute', 'Disputed session #' . $sess['id'] . ': ' . $sess['topic']]);
        notify($other, 'session', 'Session disputed', $me['name'] . ' disputed "' . $sess['topic'] . '". An admin will review it.', 'sessions.php');
        $pdo->commit();
        json_ok(['message' => 'Dispute sent to an administrator.']);
    }
    if (REQUIRE_SESSION_STARTED_FOR_CONFIRM && strtotime($sess['starts_at'] . ' UTC') > time()) {
        $pdo->rollBack();
        json_fail('You can confirm after the session start time.');
    }
    $pdo->prepare('INSERT INTO session_confirmations (session_id, user_id, completed, confirmed_at) VALUES (?,?,1,UTC_TIMESTAMP())
        ON DUPLICATE KEY UPDATE completed = 1, confirmed_at = UTC_TIMESTAMP()')->execute([$sess['id'], $me['id']]);
    $c = $pdo->prepare('SELECT COUNT(*) FROM session_confirmations WHERE session_id = ? AND completed = 1');
    $c->execute([$sess['id']]);
    $done = (int)$c->fetchColumn() >= 2;
    if ($done) finalize_session($pdo, (int)$sess['id']);
    else notify($other, 'session', 'Please confirm your session', $me['name'] . ' confirmed "' . $sess['topic'] . '". Confirm yours too.', 'sessions.php');
    $pdo->commit();
} catch (PDOException $ex) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    json_fail('Could not record your confirmation.', 500);
}
json_ok(['message' => $done ? 'Session completed. You can now leave a review.' : 'Confirmation recorded.']);
