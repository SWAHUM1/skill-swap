<?php
require __DIR__ . '/../includes/bootstrap.php';
$me = api();
$target = (int)($_POST['reported_user_id'] ?? 0);
$reason = trim((string)($_POST['reason'] ?? ''));
$details = trim((string)($_POST['details'] ?? ''));
$reasons = ['Spam or fake profile', 'Harassment or abuse', 'Inappropriate content', 'Dishonest review', 'Other'];
if ($target === (int)$me['id']) json_fail('You cannot report yourself.');
if (!in_array($reason, $reasons, true)) json_fail('Choose a reason.');
if (mb_strlen($details) > 1000) json_fail('Details can be at most 1000 characters.');
$s = $pdo->prepare('SELECT id FROM users WHERE id = ?');
$s->execute([$target]);
if (!$s->fetch()) json_fail('Member not found.', 404);
$pdo->prepare('INSERT INTO reports (reporter_id, reported_user_id, reason, details) VALUES (?,?,?,?)')->execute([$me['id'], $target, $reason, $details]);
json_ok(['message' => 'Thank you. An administrator will review your report.']);
