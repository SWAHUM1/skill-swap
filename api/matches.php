<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/services.php';
$me = api(false);
$offset = max(0, (int)($_GET['offset'] ?? 0));
$res = find_matches($pdo, (int)$me['id'], [
    'skill_id' => (int)($_GET['skill_id'] ?? 0),
    'category' => (string)($_GET['category'] ?? ''),
    'level' => (string)($_GET['level'] ?? ''),
], 9, $offset);
json_ok($res);
