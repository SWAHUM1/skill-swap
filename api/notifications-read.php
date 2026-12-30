<?php
require __DIR__ . '/../includes/bootstrap.php';
$me = api();
$id = (int)($_POST['id'] ?? 0);
if ($id > 0) $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?')->execute([$id, $me['id']]);
else $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?')->execute([$me['id']]);
json_ok(['message' => 'Marked as read.']);
