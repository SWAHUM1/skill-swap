<?php
require __DIR__ . '/../includes/bootstrap.php';
api(true, false);
$email = strtolower(trim((string)($_POST['email'] ?? '')));
$pw = (string)($_POST['password'] ?? '');
$ip = substr($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0', 0, 45);
if ($email === '' || $pw === '') json_fail('Enter your email and password.');

// Rate limit: 5 failed attempts per email+IP in 10 minutes
$s = $pdo->prepare('SELECT COUNT(*) FROM login_attempts WHERE email = ? AND ip = ? AND created_at > (UTC_TIMESTAMP() - INTERVAL 10 MINUTE)');
$s->execute([$email, $ip]);
if ((int)$s->fetchColumn() >= 5) json_fail('Too many failed attempts. Please wait 10 minutes and try again.', 429);

$s = $pdo->prepare('SELECT id, password_hash, role, status FROM users WHERE email = ?');
$s->execute([$email]);
$u = $s->fetch();
if (!$u || !password_verify($pw, $u['password_hash'])) {
    $pdo->prepare('INSERT INTO login_attempts (email, ip) VALUES (?,?)')->execute([$email, $ip]);
    json_fail('Incorrect email or password.', 401);
}
if ($u['status'] !== 'active') json_fail('This account is not active. Contact an administrator.', 403);

$pdo->prepare('DELETE FROM login_attempts WHERE email = ?')->execute([$email]);
session_regenerate_id(true);
$_SESSION['uid'] = (int)$u['id'];
json_ok(['redirect' => $u['role'] === 'admin' ? 'admin.php' : 'dashboard.php']);
