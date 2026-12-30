<?php
require __DIR__ . '/../includes/bootstrap.php';
$me = api();
$bio = trim((string)($_POST['bio'] ?? ''));
$college = trim((string)($_POST['college'] ?? ''));
$branch = trim((string)($_POST['branch'] ?? ''));
$level = (string)($_POST['learning_level'] ?? '');
$mode = (string)($_POST['preferred_mode'] ?? '');
if (mb_strlen($bio) > 500) json_fail('Bio can be at most 500 characters.');
if (mb_strlen($college) > 150 || mb_strlen($branch) > 100) json_fail('College or branch is too long.');
if (!in_array($level, ['beginner', 'intermediate', 'advanced'], true)) json_fail('Choose your learning level.');
if (!in_array($mode, ['online', 'offline', 'both'], true)) json_fail('Choose a preferred mode.');

$slots = json_decode((string)($_POST['slots'] ?? '[]'), true);
if (!is_array($slots) || count($slots) > 21) json_fail('Invalid availability data.');
$clean = [];
foreach ($slots as $sl) {
    $d = $sl['day'] ?? null; $st = $sl['start'] ?? ''; $en = $sl['end'] ?? '';
    if (!is_numeric($d) || $d < 0 || $d > 6) json_fail('Invalid day in availability.');
    if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string)$st) || !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string)$en)) json_fail('Use valid times in availability.');
    if ($st >= $en) json_fail('Availability end time must be after the start time.');
    $clean[] = [(int)$d, $st, $en];
}

$s = $pdo->prepare('SELECT profile_image FROM profiles WHERE user_id = ?');
$s->execute([$me['id']]);
$oldAvatar = $s->fetchColumn() ?: null;
$newAvatar = null;

if (!empty($_FILES['avatar']) && is_array($_FILES['avatar']) && ($_FILES['avatar']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
    $f = $_FILES['avatar'];
    if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE) json_fail('Profile photo is too large (limit 3 MB).');
    if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) json_fail('Photo upload failed. Please try again.');
    if ($f['size'] > 3 * 1024 * 1024) json_fail('Profile photo is too large (limit 3 MB).');
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    if (!isset($allowed[$mime]) || !@getimagesize($f['tmp_name'])) json_fail('Use a JPG, PNG, or WebP image.');
    $dir = UPLOAD_DIR . '/avatars';
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) json_fail('Could not store the photo.', 500);
    $newAvatar = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $newAvatar)) json_fail('Could not store the photo.', 500);
} elseif (!empty($_POST['remove_avatar'])) {
    $newAvatar = '';
}
$avatar = $newAvatar !== null ? ($newAvatar === '' ? null : $newAvatar) : $oldAvatar;

$pdo->beginTransaction();
try {
    $pdo->prepare('INSERT INTO profiles (user_id, bio, college, branch, learning_level, preferred_mode, profile_image) VALUES (?,?,?,?,?,?,?)
        ON DUPLICATE KEY UPDATE bio = ?, college = ?, branch = ?, learning_level = ?, preferred_mode = ?, profile_image = ?')
        ->execute([$me['id'], $bio, $college, $branch, $level, $mode, $avatar, $bio, $college, $branch, $level, $mode, $avatar]);
    $pdo->prepare('DELETE FROM availability_slots WHERE user_id = ?')->execute([$me['id']]);
    $ins = $pdo->prepare('INSERT INTO availability_slots (user_id, day_of_week, start_time, end_time, timezone) VALUES (?,?,?,?,?)');
    foreach ($clean as $c) $ins->execute([$me['id'], $c[0], $c[1], $c[2], APP_TIMEZONE]);
    $pdo->commit();
} catch (PDOException $ex) {
    $pdo->rollBack();
    if ($newAvatar) @unlink(UPLOAD_DIR . '/avatars/' . $newAvatar);
    json_fail('Could not save your profile. Please try again.', 500);
}
if ($newAvatar !== null && $oldAvatar && $oldAvatar !== $newAvatar) {
    $oldPath = UPLOAD_DIR . '/avatars/' . basename((string)$oldAvatar);
    if (is_file($oldPath)) @unlink($oldPath);
}
json_ok(['message' => 'Profile saved.', 'redirect' => 'profile.php?saved=1']);
