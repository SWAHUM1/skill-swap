<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/services.php';
$me = current_user();
if (!$me) { http_response_code(401); exit('Please log in.'); }
$s = $pdo->prepare('SELECT * FROM resources WHERE id = ?');
$s->execute([(int)($_GET['id'] ?? 0)]);
$r = $s->fetch();
if (!$r || !room_access($pdo, (int)$r['room_id'], (int)$me['id'])) { http_response_code(403); exit('Not allowed.'); }
$path = UPLOAD_DIR . '/' . basename($r['stored_name']);
if (!is_file($path)) { http_response_code(404); exit('File missing.'); }
header('Content-Type: ' . $r['mime_type']);
header('Content-Length: ' . filesize($path));
header('Content-Disposition: attachment; filename="' . str_replace('"', '', $r['original_name']) . '"');
header('X-Content-Type-Options: nosniff');
readfile($path);
