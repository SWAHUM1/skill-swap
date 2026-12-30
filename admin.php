<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/views.php';
$me = require_admin();
$count = fn(string $sql) => (int)$pdo->query($sql)->fetchColumn();
$stats = [
    'Members' => $count("SELECT COUNT(*) FROM users WHERE role = 'student'"),
    'Active exchanges' => $count("SELECT COUNT(*) FROM exchange_requests WHERE status = 'accepted'"),
    'Sessions completed' => $count("SELECT COUNT(*) FROM sessions WHERE status = 'completed'"),
    'Open reports' => $count("SELECT COUNT(*) FROM reports WHERE status = 'open'"),
];
$pop = $pdo->query("SELECT sk.name, COUNT(*) AS n FROM user_skills us JOIN skills sk ON sk.id = us.skill_id GROUP BY sk.id, sk.name ORDER BY n DESC, sk.name LIMIT 8")->fetchAll();
$reports = $pdo->query("SELECT r.*, a.name AS reporter, b.name AS reported, b.status AS reported_status FROM reports r
    JOIN users a ON a.id = r.reporter_id JOIN users b ON b.id = r.reported_user_id ORDER BY (r.status = 'open') DESC, r.id DESC LIMIT 30")->fetchAll();
$disputes = $pdo->query("SELECT s.id, s.topic, s.starts_at, lr.title FROM sessions s JOIN learning_rooms lr ON lr.id = s.room_id WHERE s.status = 'disputed'")->fetchAll();
$users = $pdo->query("SELECT id, name, email, status, role, created_at FROM users ORDER BY id")->fetchAll();
$skills = $pdo->query("SELECT * FROM skills ORDER BY category, name")->fetchAll();
render_header('Admin dashboard', 'admin');
?>
<h1 style="font-size:2rem">Admin dashboard</h1>
<div class="grid g3 mb"><?php foreach ($stats as $l => $v): ?><div class="card"><div class="muted"><?= e($l) ?></div><div class="stat"><?= $v ?></div></div><?php endforeach; ?></div>

<section class="card"><h2>Most popular skills</h2>
  <?php if (!$pop): ?><p class="muted">No skills selected by members yet.</p><?php else: ?>
  <div class="admin-chart"><canvas id="popChart" height="140" aria-label="Popular skills chart" role="img"></canvas></div>
  <div class="table-wrap"><table><tr><th>Skill</th><th>Members</th></tr><?php foreach ($pop as $p): ?><tr><td><?= e($p['name']) ?></td><td><?= (int)$p['n'] ?></td></tr><?php endforeach; ?></table></div>
  <?php endif; ?></section>

<section class="card"><h2>Disputed sessions</h2>
  <?php if (!$disputes) echo '<p class="muted">No disputed sessions.</p>'; ?>
  <?php foreach ($disputes as $d): ?><div class="row between"><span><strong><?= e($d['topic']) ?></strong> <span class="muted">in <?= e($d['title']) ?>, <?= e(local_dt($d['starts_at'], 'd M Y')) ?></span></span>
    <span class="row gap">
      <button class="btn btn-sm btn-primary js-act" data-confirm="Mark as completed and award credits?" data-api="api/admin-action.php" data-params='<?= e(json_encode(['action' => 'resolve_session', 'id' => (int)$d['id'], 'outcome' => 'complete'])) ?>'>Mark completed</button>
      <button class="btn btn-sm btn-danger js-act" data-api="api/admin-action.php" data-params='<?= e(json_encode(['action' => 'resolve_session', 'id' => (int)$d['id'], 'outcome' => 'cancel'])) ?>'>Cancel session</button></span></div><?php endforeach; ?></section>

<section class="card"><h2>Reports</h2>
  <?php if (!$reports) echo '<p class="muted">No reports.</p>'; ?>
  <?php foreach ($reports as $r): ?>
  <div class="card admin-report-card">
    <div class="row between"><strong><?= e($r['reason']) ?></strong><?= badge($r['status']) ?></div>
    <p class="muted"><?= e($r['reporter']) ?> reported <?= e($r['reported']) ?> (<?= e($r['reported_status']) ?>) on <?= e(local_dt($r['created_at'], 'd M Y')) ?></p>
    <p><?= e($r['details']) ?></p>
    <?php if ($r['admin_notes']): ?><p class="muted">Admin notes: <?= e($r['admin_notes']) ?></p><?php endif; ?>
    <form class="js-form form-inline" data-api="api/admin-action.php">
      <input type="hidden" name="action" value="resolve_report"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
      <label>Outcome <select name="status"><option value="reviewed">Reviewed</option><option value="dismissed">Dismissed</option><option value="action_taken">Action taken</option></select></label>
      <label class="grow">Notes <input name="notes" maxlength="1000"></label>
      <button class="btn btn-sm" type="submit">Save</button><p class="form-error" role="alert"></p></form>
  </div>
  <?php endforeach; ?></section>

<section class="card"><h2>Members</h2><div class="table-wrap"><table>
  <tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Action</th></tr>
  <?php foreach ($users as $u): ?><tr><td><?= e($u['name']) ?></td><td><?= e($u['email']) ?></td><td><?= e($u['role']) ?></td><td><?= badge($u['status']) ?></td>
    <td><?php if ($u['role'] !== 'admin'): ?>
      <?php if ($u['status'] === 'active'): ?><button class="btn btn-sm btn-danger js-act" data-confirm="Suspend this account and hide the profile?" data-api="api/admin-action.php" data-params='<?= e(json_encode(['action' => 'suspend_user', 'id' => (int)$u['id']])) ?>'>Suspend</button>
      <?php else: ?><button class="btn btn-sm js-act" data-api="api/admin-action.php" data-params='<?= e(json_encode(['action' => 'activate_user', 'id' => (int)$u['id']])) ?>'>Reactivate</button><?php endif; ?>
    <?php endif; ?></td></tr><?php endforeach; ?></table></div></section>

<section class="card"><h2>Skill catalogue</h2>
  <form class="js-form form-inline mb" data-api="api/admin-action.php">
    <input type="hidden" name="action" value="add_skill">
    <label>Name <input name="name" required maxlength="80"></label><label>Category <input name="category" required maxlength="60" value="General"></label>
    <label class="grow">Description <input name="description" maxlength="255"></label><button class="btn btn-primary btn-sm" type="submit">Add skill</button><p class="form-error" role="alert"></p></form>
  <div class="table-wrap"><table><tr><th>Skill</th><th>Category</th><th>Status</th><th>Actions</th></tr>
  <?php foreach ($skills as $s): ?><tr>
    <td colspan="2"><form class="js-form form-inline" data-api="api/admin-action.php"><input type="hidden" name="action" value="edit_skill"><input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
      <input name="name" value="<?= e($s['name']) ?>" maxlength="80" required aria-label="Skill name"><input name="category" value="<?= e($s['category']) ?>" maxlength="60" required aria-label="Category"><button class="btn btn-sm" type="submit">Save</button></form></td>
    <td><?= badge($s['is_active'] ? 'active' : 'suspended') ?></td>
    <td><button class="btn btn-sm js-act" data-api="api/admin-action.php" data-params='<?= e(json_encode(['action' => 'toggle_skill', 'id' => (int)$s['id']])) ?>'><?= $s['is_active'] ? 'Deactivate' : 'Activate' ?></button></td></tr><?php endforeach; ?></table></div></section>

<?php if ($pop): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
<script>
if (window.Chart) new Chart(document.getElementById('popChart'), {
  type: 'bar',
  data: { labels: <?= json_encode(array_column($pop, 'name')) ?>, datasets: [{ label: 'Members listing this skill', data: <?= json_encode(array_map('intval', array_column($pop, 'n'))) ?>, backgroundColor: '#c78f53', borderRadius: 6, maxBarThickness: 44 }] },
  options: {
    maintainAspectRatio: true,
    plugins: { legend: { display: false } },
    scales: {
      x: { ticks: { color: '#938a7e' }, grid: { color: '#2b2621' } },
      y: { beginAtZero: true, ticks: { precision: 0, color: '#938a7e' }, grid: { color: '#2b2621' } }
    }
  }
});
</script>
<?php endif; ?>
<?php render_footer(); ?>
