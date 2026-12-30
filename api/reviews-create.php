<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/services.php';
$me = api();
$rating = (int)($_POST['rating'] ?? 0);
$comment = trim((string)($_POST['comment'] ?? ''));
if ($rating < 1 || $rating > 5) json_fail('Choose a rating from 1 to 5.');
if (mb_strlen($comment) > 500) json_fail('Comment can be at most 500 characters.');

$s = $pdo->prepare("SELECT s.id, s.status, er.sender_id, er.receiver_id FROM sessions s
    JOIN learning_rooms lr ON lr.id = s.room_id JOIN exchange_requests er ON er.id = lr.exchange_request_id
    WHERE s.id = ? AND (er.sender_id = ? OR er.receiver_id = ?)");
$s->execute([(int)($_POST['session_id'] ?? 0), $me['id'], $me['id']]);
$sess = $s->fetch();
if (!$sess) json_fail('Session not found.', 404);
if ($sess['status'] !== 'completed') json_fail('You can review a session only after both of you confirm it.');
$reviewee = (int)$sess['sender_id'] === (int)$me['id'] ? (int)$sess['receiver_id'] : (int)$sess['sender_id'];
try {
    $pdo->prepare('INSERT INTO reviews (session_id, reviewer_id, reviewee_id, rating, comment) VALUES (?,?,?,?,?)')
        ->execute([$sess['id'], $me['id'], $reviewee, $rating, $comment]);
} catch (PDOException $ex) {
    json_fail('You already reviewed this session.');
}
notify($reviewee, 'review', 'You received a review', $me['name'] . ' rated you ' . $rating . '/5.', 'member.php?id=' . (int)$me['id']);
json_ok(['message' => 'Review submitted.']);
