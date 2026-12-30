<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/services.php';
require __DIR__ . '/includes/views.php';
$me = require_login();
if ($me['role'] === 'admin') { header('Location: admin.php'); exit; }
$uid = (int)$me['id'];

$p = $pdo->prepare('SELECT * FROM profiles WHERE user_id = ?'); $p->execute([$uid]); $prof = $p->fetch() ?: [];
$sets = skill_sets($pdo, [$uid])[$uid] ?? [];
$c = $pdo->prepare('SELECT COUNT(*) FROM availability_slots WHERE user_id = ?'); $c->execute([$uid]);
$checks = [
    'Write a short bio' => !empty($prof['bio']),
    'Add your college' => !empty($prof['college']),
    'Choose your learning level and mode' => !empty($prof['learning_level']) && !empty($prof['preferred_mode']),
    'Add weekly availability' => (int)$c->fetchColumn() > 0,
    'List a skill you can teach' => !empty($sets['teach']),
    'List a skill you want to learn' => !empty($sets['learn']),
];
$pct = (int)round(100 * count(array_filter($checks)) / count($checks));
$rep = reputation($pdo, $uid);

$m = find_matches($pdo, $uid, [], 3, 0);
$pend = $pdo->prepare("SELECT er.id, er.message, u.id AS sender_id, u.name FROM exchange_requests er JOIN users u ON u.id = er.sender_id WHERE er.receiver_id = ? AND er.status = 'pending' ORDER BY er.id DESC LIMIT 4");
$pend->execute([$uid]); $pending = $pend->fetchAll();
$upcoming = array_values(array_filter(sessions_for_user($pdo, $uid), fn($s) => $s['status'] === 'scheduled' && strtotime($s['starts_at'] . ' UTC') > time() - 3600));
$un = $pdo->prepare("SELECT COUNT(*) FROM messages m JOIN conversation_members cm ON cm.conversation_id = m.conversation_id AND cm.user_id = ?
    WHERE m.sender_id <> ? AND (cm.last_read_at IS NULL OR m.created_at > cm.last_read_at)");
$un->execute([$uid, $uid]); $unreadMsgs = (int)$un->fetchColumn();
$first = explode(' ', trim((string)$me['name']))[0];

render_header('Dashboard', 'dashboard');
?>
<section class="dash-hero">
  <div class="dash-hero-copy">
    <span class="eyebrow">Your exchange hub</span>
    <h1>Good to see you, <span><?= e($first) ?></span>.</h1>
    <p>One good swap can change how a subject feels. Pick up where you left off, or find someone new to learn with.</p>
    <div class="hero-actions">
      <a class="btn btn-primary" href="discover.php">Find a partner</a>
      <a class="btn btn-ghost" href="requests.php">Review requests</a>
    </div>
  </div>
  <div class="dash-hero-card">
    <div class="completion-ring" style="--pct:<?= $pct ?>"><span><?= $pct ?>%</span></div>
    <div>
      <span class="eyebrow">Profile strength</span>
      <strong><?= $pct === 100 ? 'Ready to swap' : 'Almost there' ?></strong>
      <p class="muted"><?= $pct === 100 ? 'Your profile gives matches enough to work with.' : 'A complete profile makes your matches more useful.' ?></p>
      <a class="text-link" href="profile.php"><?= $pct === 100 ? 'Review profile' : 'Finish profile' ?> &rarr;</a>
    </div>
  </div>
</section>

<div class="stat-grid">
  <a class="stat-card" href="chat.php"><span>Unread messages</span><strong><?= $unreadMsgs ?></strong><small>Open your conversations</small></a>
  <a class="stat-card" href="requests.php"><span>Requests waiting</span><strong><?= count($pending) ?></strong><small>People hoping to swap</small></a>
  <a class="stat-card" href="sessions.php"><span>Upcoming sessions</span><strong><?= count($upcoming) ?></strong><small>Keep the momentum going</small></a>
  <a class="stat-card" href="profile.php"><span>SkillSwap credits</span><strong><?= credit_balance($uid) ?></strong><small>Earned by teaching</small></a>
</div>

<section class="section-block">
  <div class="section-head">
    <div><span class="eyebrow">Curated for you</span><h2>Recommended partners</h2></div>
    <a class="text-link" href="discover.php">See all matches &rarr;</a>
  </div>
  <?php if (!$m['matches']): ?>
    <div class="empty"><p>No matches yet. Add what you can teach and want to learn, then check Discover.</p><a class="btn btn-sm" href="skills.php">Add skills</a></div>
  <?php else: ?>
    <div class="match-grid">
    <?php foreach ($m['matches'] as $x): ?>
      <article class="match-card">
        <div class="match-card-top">
          <?= avatar((int)$x['user_id'], $x['name'], 'avatar avatar-lg') ?>
          <div class="match-card-name"><h3><a href="member.php?id=<?= (int)$x['user_id'] ?>"><?= e($x['name']) ?></a></h3><span class="match-tag <?= e($x['type']) ?>"><?= e($x['label']) ?></span></div>
          <span class="score"><?= (int)$x['score'] ?><small>% match</small></span>
        </div>
        <ul class="reasons"><?php foreach (array_slice($x['reasons'], 0, 3) as $r): ?><li><?= e($r) ?></li><?php endforeach; ?></ul>
        <a class="btn btn-sm btn-ghost" href="member.php?id=<?= (int)$x['user_id'] ?>">View profile</a>
      </article>
    <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<div class="split-grid section-block">
  <section>
    <div class="section-head"><div><span class="eyebrow">Inbox</span><h2>Requests waiting</h2></div><a class="text-link" href="requests.php">All requests &rarr;</a></div>
    <?php if (!$pending): ?><div class="empty">No pending requests right now.</div><?php endif; ?>
    <?php foreach ($pending as $r): ?>
      <div class="list-card">
        <?= avatar((int)$r['sender_id'], $r['name'], 'avatar avatar-md') ?>
        <div class="list-card-copy"><strong><?= e($r['name']) ?></strong><p><?= e($r['message'] ?: 'No message — open the request to see the details.') ?></p></div>
        <a class="btn btn-sm" href="requests.php">Review</a>
      </div>
    <?php endforeach; ?>
  </section>
  <section>
    <div class="section-head"><div><span class="eyebrow">Calendar</span><h2>Upcoming sessions</h2></div><a class="text-link" href="sessions.php">All sessions &rarr;</a></div>
    <?php if (!$upcoming): ?><div class="empty">No sessions scheduled. Open a learning room to plan one.</div><?php endif; ?>
    <?php foreach (array_slice($upcoming, 0, 3) as $s): ?>
      <div class="list-card">
        <div class="date-badge"><strong><?= e(local_dt($s['starts_at'], 'd')) ?></strong><span><?= e(local_dt($s['starts_at'], 'M')) ?></span></div>
        <div class="list-card-copy"><strong><?= e($s['topic']) ?></strong><p><?= e(local_dt($s['starts_at'], 'D, h:i A')) ?> with <?= e($s['partner_name']) ?></p></div>
        <a class="btn btn-sm" href="sessions.php">Manage</a>
      </div>
    <?php endforeach; ?>
  </section>
</div>

<section class="section-block">
  <div class="section-head"><div><span class="eyebrow">Finish strong</span><h2>Profile checklist</h2></div></div>
  <div class="card checklist-card">
    <div class="progress progress-lg"><span style="width:<?= $pct ?>%"></span></div>
    <div class="checklist-grid">
      <?php foreach ($checks as $label => $ok): ?>
        <div class="<?= $ok ? 'check-item is-done' : 'check-item' ?>"><span class="check-icon"><?= $ok ? '&#10003;' : '' ?></span><span><?= e($label) ?></span></div>
      <?php endforeach; ?>
    </div>
    <?php if ($pct < 100): ?><div class="hero-actions"><a class="btn btn-primary btn-sm" href="profile.php">Finish profile</a><a class="btn btn-sm" href="skills.php">Edit skills</a></div><?php endif; ?>
  </div>
</section>
<?php render_footer(); ?>
