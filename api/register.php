<?php
require __DIR__ . '/../includes/bootstrap.php';
api(true, false);
$name = trim((string)($_POST['name'] ?? ''));
$email = strtolower(trim((string)($_POST['email'] ?? '')));
$pw = (string)($_POST['password'] ?? '');
$pw2 = (string)($_POST['password_confirm'] ?? '');

if (mb_strlen($name) < 2 || mb_strlen($name) > 100) json_fail('Enter your full name (2-100 characters).');
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) json_fail('Enter a valid email address.');
if (strlen($pw) < 8) json_fail('Use a password with at least 8 characters.');
if ($pw !== $pw2) json_fail('The two passwords do not match.');

$s = $pdo->prepare('SELECT id FROM users WHERE email = ?');
$s->execute([$email]);
if ($s->fetch()) json_fail('That email is already registered. Try logging in.');

$pdo->beginTransaction();
try {
    $pdo->prepare('INSERT INTO users (name, email, password_hash) VALUES (?,?,?)')
        ->execute([$name, $email, password_hash($pw, PASSWORD_DEFAULT)]);
    $id = (int)$pdo->lastInsertId();
    $pdo->prepare('INSERT INTO profiles (user_id) VALUES (?)')->execute([$id]);
    $pdo->commit();
} catch (PDOException $ex) {
    $pdo->rollBack();
    json_fail('Could not create the account. The email may already be in use.');
}
session_regenerate_id(true);
$_SESSION['uid'] = $id;
json_ok(['redirect' => 'profile.php?welcome=1']);
