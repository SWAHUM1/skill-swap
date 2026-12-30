<?php
require __DIR__ . '/../includes/bootstrap.php';

$me = current_user();
if (!$me) { http_response_code(401); exit('Please log in.'); }

$id = (int)($_GET['id'] ?? 0);
if ($id < 1) { http_response_code(404); exit('Not found.'); }

$s = $pdo->prepare("SELECT u.name, p.profile_image FROM users u LEFT JOIN profiles p ON p.user_id = u.id
    WHERE u.id = ? AND u.status = 'active'");
$s->execute([$id]);
$row = $s->fetch();
if (!$row) { http_response_code(404); exit('Not found.'); }

$file = basename((string)($row['profile_image'] ?? ''));
$path = UPLOAD_DIR . '/avatars/' . $file;
$mimes = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
$ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));

if ($file !== '' && isset($mimes[$ext]) && is_file($path)) {
    header('Content-Type: ' . $mimes[$ext]);
    header('Content-Length: ' . filesize($path));
    header('Cache-Control: private, max-age=3600');
    header('X-Content-Type-Options: nosniff');
    readfile($path);
    exit;
}

$parts = preg_split('/\s+/', trim((string)$row['name']));
$initials = '';
foreach (array_slice($parts, 0, 2) as $part) {
    if ($part !== '') $initials .= mb_strtoupper(mb_substr($part, 0, 1));
}
if ($initials === '') $initials = '?';

$palette = [
    ['#176950', '#0f4d3a'], ['#e86b4b', '#b94b32'], ['#c4892f', '#8e5e14'],
    ['#2d6f8e', '#1e4f66'], ['#6b5b95', '#4d4070'], ['#9a5b74', '#713f54'],
];
$pair = $palette[$id % count($palette)];
$svg = '<svg xmlns="http://www.w3.org/2000/svg" width="160" height="160" viewBox="0 0 160 160">'
    . '<defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1">'
    . '<stop offset="0" stop-color="' . $pair[0] . '"/><stop offset="1" stop-color="' . $pair[1] . '"/>'
    . '</linearGradient></defs><rect width="160" height="160" rx="80" fill="url(#g)"/>'
    . '<text x="80" y="97" text-anchor="middle" font-family="Arial, sans-serif" font-size="58" font-weight="700" fill="#fffdf8">'
    . htmlspecialchars($initials, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</text></svg>';

header('Content-Type: image/svg+xml');
header('Cache-Control: private, max-age=300');
header('X-Content-Type-Options: nosniff');
echo $svg;
