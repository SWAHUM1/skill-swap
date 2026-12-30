<?php
require __DIR__ . '/../includes/bootstrap.php';
$me = api();
$act = (string)($_POST['action'] ?? 'add');
$skillId = (int)($_POST['skill_id'] ?? 0);
$type = (string)($_POST['skill_type'] ?? '');
if (!in_array($type, ['teach', 'learn'], true)) json_fail('Choose whether you teach or want to learn this skill.');
if ($skillId < 1) json_fail('Choose a skill from the list.');

if ($act === 'remove') {
    $pdo->prepare('DELETE FROM user_skills WHERE user_id = ? AND skill_id = ? AND skill_type = ?')->execute([$me['id'], $skillId, $type]);
    json_ok(['message' => 'Skill removed.']);
}
$prof = (string)($_POST['proficiency_level'] ?? 'beginner');
if (!in_array($prof, ['beginner', 'intermediate', 'advanced'], true)) json_fail('Choose a level.');
$s = $pdo->prepare('SELECT id FROM skills WHERE id = ? AND is_active = 1');
$s->execute([$skillId]);
if (!$s->fetch()) json_fail('That skill is not in the catalogue.');
$pdo->prepare('INSERT INTO user_skills (user_id, skill_id, skill_type, proficiency_level) VALUES (?,?,?,?)
    ON DUPLICATE KEY UPDATE proficiency_level = ?')->execute([$me['id'], $skillId, $type, $prof, $prof]);
json_ok(['message' => 'Skill saved.']);
