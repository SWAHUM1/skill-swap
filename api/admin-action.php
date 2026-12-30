<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/services.php';
$me = api_admin();
$act = (string)($_POST['action'] ?? '');

switch ($act) {
    case 'suspend_user':
    case 'activate_user':
        $id = (int)($_POST['id'] ?? 0);
        if ($id === (int)$me['id']) json_fail('You cannot change your own account.');
        $s = $pdo->prepare("SELECT role FROM users WHERE id = ?");
        $s->execute([$id]);
        $role = $s->fetchColumn();
        if (!$role) json_fail('User not found.', 404);
        if ($role === 'admin') json_fail('Administrator accounts cannot be suspended here.');
        $pdo->prepare('UPDATE users SET status = ? WHERE id = ?')->execute([$act === 'suspend_user' ? 'suspended' : 'active', $id]);
        json_ok(['message' => 'Account updated.']);
    case 'add_skill':
        $name = trim((string)($_POST['name'] ?? ''));
        $cat = trim((string)($_POST['category'] ?? 'General'));
        if ($name === '' || mb_strlen($name) > 80 || mb_strlen($cat) > 60) json_fail('Enter a skill name (up to 80 characters) and category.');
        try {
            $pdo->prepare('INSERT INTO skills (name, category, description) VALUES (?,?,?)')->execute([$name, $cat ?: 'General', mb_substr(trim((string)($_POST['description'] ?? '')), 0, 255)]);
        } catch (PDOException $ex) { json_fail('A skill with that name already exists.'); }
        json_ok(['message' => 'Skill added.']);
    case 'toggle_skill':
        $pdo->prepare('UPDATE skills SET is_active = 1 - is_active WHERE id = ?')->execute([(int)($_POST['id'] ?? 0)]);
        json_ok(['message' => 'Skill updated.']);
    case 'edit_skill':
        $name = trim((string)($_POST['name'] ?? ''));
        $cat = trim((string)($_POST['category'] ?? ''));
        if ($name === '' || $cat === '') json_fail('Name and category are required.');
        try {
            $pdo->prepare('UPDATE skills SET name = ?, category = ? WHERE id = ?')->execute([mb_substr($name, 0, 80), mb_substr($cat, 0, 60), (int)($_POST['id'] ?? 0)]);
        } catch (PDOException $ex) { json_fail('A skill with that name already exists.'); }
        json_ok(['message' => 'Skill updated.']);
    case 'resolve_report':
        $status = (string)($_POST['status'] ?? '');
        if (!in_array($status, ['reviewed', 'dismissed', 'action_taken'], true)) json_fail('Choose an outcome.');
        $pdo->prepare('UPDATE reports SET status = ?, admin_notes = ? WHERE id = ?')
            ->execute([$status, mb_substr(trim((string)($_POST['notes'] ?? '')), 0, 1000), (int)($_POST['id'] ?? 0)]);
        json_ok(['message' => 'Report updated.']);
    case 'resolve_session':
        $outcome = (string)($_POST['outcome'] ?? '');
        $sid = (int)($_POST['id'] ?? 0);
        $s = $pdo->prepare("SELECT id FROM sessions WHERE id = ? AND status = 'disputed'");
        $s->execute([$sid]);
        if (!$s->fetch()) json_fail('Disputed session not found.', 404);
        $pdo->beginTransaction();
        if ($outcome === 'complete') {
            $pdo->prepare("UPDATE sessions SET status = 'scheduled' WHERE id = ?")->execute([$sid]); // finalize_session ignores already-completed only
            finalize_session($pdo, $sid);
        } elseif ($outcome === 'cancel') {
            $pdo->prepare("UPDATE sessions SET status = 'cancelled' WHERE id = ?")->execute([$sid]);
        } else { $pdo->rollBack(); json_fail('Choose an outcome.'); }
        $pdo->commit();
        json_ok(['message' => 'Dispute resolved.']);
    default:
        json_fail('Unknown action.');
}
