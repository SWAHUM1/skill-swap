<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/services.php';
$me = api();
$room = room_access($pdo, (int)($_POST['room_id'] ?? 0), (int)$me['id']);
if (!$room) json_fail('Learning room not found.', 403);
if ($room['status'] !== 'active' || $room['req_status'] !== 'accepted') json_fail('This exchange is closed.');

$topic = trim((string)($_POST['topic'] ?? ''));
$mode = (string)($_POST['mode'] ?? '');
$dur = (int)($_POST['duration_minutes'] ?? 0);
$teacher = (int)($_POST['teacher_id'] ?? 0);
$url = trim((string)($_POST['meeting_url'] ?? ''));
$loc = trim((string)($_POST['location_text'] ?? ''));
$when = local_to_utc((string)($_POST['starts_at'] ?? ''));

if ($topic === '' || mb_strlen($topic) > 200) json_fail('Enter a session topic (up to 200 characters).');
if (!in_array($mode, ['online', 'offline', 'async'], true)) json_fail('Choose a session mode.');
if ($dur < 15 || $dur > 240) json_fail('Duration must be between 15 and 240 minutes.');
if (!$when) json_fail('Choose a valid date and time.');
if (strtotime($when . ' UTC') < time()) json_fail('Choose a time in the future.');
if (!in_array($teacher, [(int)$room['sender_id'], (int)$room['receiver_id']], true)) json_fail('Choose who is teaching.');
if ($mode === 'online' && $url !== '' && !valid_https_url($url)) json_fail('The meeting link must be a valid https:// URL.');
if ($mode === 'offline' && $loc === '') json_fail('Add an agreed public meeting place for an in-person session.');
if ($mode === 'offline' && mb_strlen($loc) > 200) json_fail('Meeting place is too long.');

$pdo->prepare('INSERT INTO sessions (room_id, organizer_id, teacher_id, topic, starts_at, duration_minutes, mode, meeting_url, location_text) VALUES (?,?,?,?,?,?,?,?,?)')
    ->execute([$room['id'], $me['id'], $teacher, $topic, $when, $dur, $mode,
        ($mode === 'online' && $url !== '') ? $url : null, ($mode === 'offline' && $loc !== '') ? $loc : null]);
notify(other_party($room, (int)$me['id']), 'session', 'New session scheduled', $me['name'] . ' scheduled "' . $topic . '".', 'sessions.php');
json_ok(['message' => 'Session scheduled.']);
