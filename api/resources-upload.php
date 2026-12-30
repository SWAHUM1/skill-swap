<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/services.php';
$me = api();
$room = room_access($pdo, (int)($_POST['room_id'] ?? 0), (int)$me['id']);
if (!$room) json_fail('Learning room not found.', 403);
if ($room['status'] !== 'active') json_fail('This learning room is closed.');
if (empty($_FILES['file']) || !is_array($_FILES['file'])) json_fail('Choose a file to upload.');
$f = $_FILES['file'];
if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE) json_fail('File is too large (limit 5 MB).');
if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) json_fail('Upload failed. Please try again.');
if ($f['size'] > MAX_UPLOAD_BYTES) json_fail('File is too large (limit 5 MB).');

$allowed = [
    'pdf'  => ['application/pdf'],
    'png'  => ['image/png'],
    'jpg'  => ['image/jpeg'],
    'jpeg' => ['image/jpeg'],
    'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
    'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation', 'application/zip'],
];
$orig = basename((string)$f['name']);
$ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
if (!isset($allowed[$ext])) json_fail('Allowed file types: PDF, PPTX, DOCX, PNG, JPG.');
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
if (!in_array($mime, $allowed[$ext], true)) json_fail('The file content does not match its extension.');

if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0755, true);
$stored = bin2hex(random_bytes(16)) . '.' . $ext;   // never use the user's filename on disk
if (!move_uploaded_file($f['tmp_name'], UPLOAD_DIR . '/' . $stored)) json_fail('Could not store the file.', 500);

$clean = mb_substr(preg_replace('/[^\w.\- ]+/u', '_', $orig), 0, 200);
$pdo->prepare('INSERT INTO resources (room_id, uploader_id, original_name, stored_name, mime_type, file_size) VALUES (?,?,?,?,?,?)')
    ->execute([$room['id'], $me['id'], $clean, $stored, $mime, (int)$f['size']]);
notify(other_party($room, (int)$me['id']), 'resource', 'New resource', $me['name'] . ' shared "' . $clean . '".', 'room.php?id=' . (int)$room['id']);
json_ok(['message' => 'File uploaded.']);
