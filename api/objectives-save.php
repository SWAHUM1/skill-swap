<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/services.php';
$me = api();
$act = (string)($_POST['action'] ?? '');

if ($act === 'add') {
    $room = room_access($pdo, (int)($_POST['room_id'] ?? 0), (int)$me['id']);
    $title = trim((string)($_POST['title'] ?? ''));
    if (!$room) json_fail('Learning room not found.', 403);
    if ($room['status'] !== 'active') json_fail('This learning room is closed.');
    if ($title === '' || mb_strlen($title) > 200) json_fail('Enter an objective (up to 200 characters).');
    $pdo->prepare('INSERT INTO learning_objectives (room_id, created_by, title) VALUES (?,?,?)')->execute([$room['id'], $me['id'], $title]);
    json_ok(['message' => 'Objective added.']);
}
if ($act === 'toggle' || $act === 'delete') {
    $s = $pdo->prepare('SELECT id, room_id, is_completed FROM learning_objectives WHERE id = ?');
    $s->execute([(int)($_POST['id'] ?? 0)]);
    $o = $s->fetch();
    if (!$o || !room_access($pdo, (int)$o['room_id'], (int)$me['id'])) json_fail('Objective not found.', 403);
    if ($act === 'delete') {
        $pdo->prepare('DELETE FROM learning_objectives WHERE id = ?')->execute([$o['id']]);
    } else {
        $pdo->prepare('UPDATE learning_objectives SET is_completed = ?, completed_at = ? WHERE id = ?')
            ->execute([$o['is_completed'] ? 0 : 1, $o['is_completed'] ? null : gmdate('Y-m-d H:i:s'), $o['id']]);
    }
    json_ok(['message' => 'Updated.']);
}
json_fail('Unknown action.');
