<?php
require __DIR__ . '/../includes/bootstrap.php';
api(false);
$q = mb_substr(trim((string)($_GET['q'] ?? '')), 0, 50);
$like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $q) . '%';
$s = $pdo->prepare('SELECT id, name, category FROM skills WHERE is_active = 1 AND (name LIKE ? OR category LIKE ?) ORDER BY name LIMIT 30');
$s->execute([$like, $like]);
json_ok(['skills' => $s->fetchAll()]);
