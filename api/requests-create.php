<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/services.php';
$me = api();
$rid = (int)($_POST['receiver_id'] ?? 0);
$req = (int)($_POST['requested_skill_id'] ?? 0);
$off = (int)($_POST['offered_skill_id'] ?? 0);
$msg = trim((string)($_POST['message'] ?? ''));
if ($rid === (int)$me['id']) json_fail('You cannot send a request to yourself.');
if (mb_strlen($msg) > 500) json_fail('Message can be at most 500 characters.');
if ($req < 1) json_fail('Choose the skill you want to learn.');
$s = $pdo->prepare('SELECT COUNT(*) FROM exchange_requests WHERE sender_id = ? AND created_at > (UTC_TIMESTAMP() - INTERVAL 10 MINUTE)');
$s->execute([$me['id']]);
if ((int)$s->fetchColumn() >= 10) json_fail('You are sending requests too quickly. Please wait a few minutes.', 429);

$s = $pdo->prepare("SELECT id, name FROM users WHERE id = ? AND status = 'active' AND role = 'student'");
$s->execute([$rid]);
$receiver = $s->fetch();
if (!$receiver) json_fail('That member is not available.', 404);

$s = $pdo->prepare("SELECT 1 FROM user_skills WHERE user_id = ? AND skill_id = ? AND skill_type = 'teach'");
$s->execute([$rid, $req]);
if (!$s->fetch()) json_fail('That member does not teach the chosen skill.');
if ($off > 0) {
    $s->execute([$me['id'], $off]);
    if (!$s->fetch()) json_fail('You can only offer a skill that is on your "I can teach" list.');
}

$pdo->beginTransaction();
try {
    $q = $pdo->prepare("SELECT id, status, sender_id FROM exchange_requests
        WHERE ((sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?)) AND status IN ('pending','accepted') FOR UPDATE");
    $q->execute([$me['id'], $rid, $rid, $me['id']]);
    $existing = $q->fetch();
    if ($existing) {
        $pdo->rollBack();
        if ($existing['status'] === 'accepted') json_fail('You already have an active exchange with this member.');
        json_fail((int)$existing['sender_id'] === (int)$me['id']
            ? 'You already have a pending request to this member.'
            : 'This member already sent you a request. Check your Requests page.');
    }
    $pdo->prepare('INSERT INTO exchange_requests (sender_id, receiver_id, message) VALUES (?,?,?)')->execute([$me['id'], $rid, $msg]);
    $reqId = (int)$pdo->lastInsertId();
    $pdo->prepare('INSERT INTO request_skills (request_id, offered_skill_id, requested_skill_id) VALUES (?,?,?)')
        ->execute([$reqId, $off ?: null, $req]);
    notify($rid, 'request', 'New exchange request', $me['name'] . ' sent you an exchange request.', 'requests.php');
    $pdo->commit();
} catch (PDOException $ex) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    json_fail('Could not send the request. Please try again.', 500);
}
json_ok(['message' => 'Request sent to ' . $receiver['name'] . '.', 'redirect' => 'requests.php?tab=sent']);
