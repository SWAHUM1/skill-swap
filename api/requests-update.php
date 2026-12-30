<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/services.php';
$me = api();
$id = (int)($_POST['id'] ?? 0);
$act = (string)($_POST['action'] ?? '');
if (!in_array($act, ['accept', 'reject', 'cancel', 'complete'], true)) json_fail('Unknown action.');

$pdo->beginTransaction();
try {
    $s = $pdo->prepare('SELECT * FROM exchange_requests WHERE id = ? AND (sender_id = ? OR receiver_id = ?) FOR UPDATE');
    $s->execute([$id, $me['id'], $me['id']]);
    $r = $s->fetch();
    if (!$r) { $pdo->rollBack(); json_fail('Request not found.', 404); }
    $isSender = (int)$r['sender_id'] === (int)$me['id'];
    $other = $isSender ? (int)$r['receiver_id'] : (int)$r['sender_id'];
    $url = 'requests.php';

    if ($act === 'accept' || $act === 'reject') {
        if ($isSender) { $pdo->rollBack(); json_fail('Only the receiver can respond to a request.', 403); }
        if ($r['status'] !== 'pending') { $pdo->rollBack(); json_fail('This request is no longer pending.'); }
        $new = $act === 'accept' ? 'accepted' : 'rejected';
        $pdo->prepare('UPDATE exchange_requests SET status = ?, responded_at = UTC_TIMESTAMP() WHERE id = ?')->execute([$new, $id]);
        if ($new === 'accepted') {
            $q = $pdo->prepare('SELECT os.name AS offered, rs.name AS requested FROM request_skills x
                LEFT JOIN skills os ON os.id = x.offered_skill_id LEFT JOIN skills rs ON rs.id = x.requested_skill_id WHERE x.request_id = ?');
            $q->execute([$id]);
            $sk = $q->fetch() ?: ['offered' => null, 'requested' => null];
            $title = 'Exchange: ' . ($sk['requested'] ?: 'Skill sharing') . ($sk['offered'] ? ' <-> ' . $sk['offered'] : '');
            $pdo->prepare('INSERT INTO conversations (exchange_request_id) VALUES (?)')->execute([$id]);
            $cid = (int)$pdo->lastInsertId();
            $pdo->prepare('INSERT INTO conversation_members (conversation_id, user_id) VALUES (?,?),(?,?)')
                ->execute([$cid, $r['sender_id'], $cid, $r['receiver_id']]);
            $pdo->prepare('INSERT INTO learning_rooms (exchange_request_id, title) VALUES (?,?)')->execute([$id, $title]);
            $url = 'room.php?id=' . (int)$pdo->lastInsertId();
            notify($other, 'request', 'Request accepted', $me['name'] . ' accepted your exchange request. Your learning room is ready.', $url);
        } else {
            notify($other, 'request', 'Request declined', $me['name'] . ' declined your exchange request.', 'requests.php?tab=sent');
        }
    } elseif ($act === 'cancel') {
        $okPending = $r['status'] === 'pending' && $isSender;
        $okAccepted = $r['status'] === 'accepted';
        if (!$okPending && !$okAccepted) { $pdo->rollBack(); json_fail('This request cannot be cancelled by you right now.', 403); }
        $pdo->prepare("UPDATE exchange_requests SET status = 'cancelled', responded_at = UTC_TIMESTAMP() WHERE id = ?")->execute([$id]);
        $pdo->prepare("UPDATE learning_rooms SET status = 'closed' WHERE exchange_request_id = ?")->execute([$id]);
        notify($other, 'request', 'Exchange cancelled', $me['name'] . ' cancelled the exchange.', 'requests.php?tab=cancelled');
    } else { // complete
        if ($r['status'] !== 'accepted') { $pdo->rollBack(); json_fail('Only an accepted exchange can be completed.'); }
        $q = $pdo->prepare("SELECT COUNT(*) FROM sessions s JOIN learning_rooms lr ON lr.id = s.room_id
            WHERE lr.exchange_request_id = ? AND s.status = 'completed'");
        $q->execute([$id]);
        if ((int)$q->fetchColumn() < 1) { $pdo->rollBack(); json_fail('Complete at least one session before closing the exchange.'); }
        $pdo->prepare("UPDATE exchange_requests SET status = 'completed' WHERE id = ?")->execute([$id]);
        $pdo->prepare("UPDATE learning_rooms SET status = 'closed' WHERE exchange_request_id = ?")->execute([$id]);
        notify($other, 'request', 'Exchange completed', $me['name'] . ' marked your exchange as completed.', 'requests.php?tab=completed');
    }
    $pdo->commit();
} catch (PDOException $ex) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    json_fail('Could not update the request. Please try again.', 500);
}
json_ok(['message' => 'Request updated.', 'redirect' => $act === 'accept' ? $url : null]);
