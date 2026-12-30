<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/services.php';
require __DIR__ . '/includes/views.php';
$me = require_login();
$id = (int)($_GET['id'] ?? 0);
if ($id === (int)$me['id']) { header('Location: profile.php'); exit; }
$s = $pdo->prepare("SELECT u.id, u.name, p.bio, p.college, p.branch, p.learning_level, p.preferred_mode, p.created_at FROM users u LEFT JOIN profiles p ON p.user_id = u.id
    WHERE u.id = ? AND u.status = 'active' AND u.role = 'student'");
$s->execute([$id]); $m = $s->fetch();
if (!$m) { http_response_code(404); render_header('Not found'); echo '<div class="empty">This member is not available.</div>'; render_footer(); exit; }
$sets = skill_sets($pdo, [$id, (int)$me['id']]);
$theyTeach = $sets[$id]['teach'] ?? []; $theyLearn = $sets[$id]['learn'] ?? [];
$myTeach = $sets[(int)$me['id']]['teach'] ?? [];
$rep = reputation($pdo, $id);
$rv = $pdo->prepare('SELECT r.rating, r.comment, u.id AS reviewer_id, u.name FROM reviews r JOIN users u ON u.id = r.reviewer_id WHERE r.reviewee_id = ? ORDER BY r.id DESC LIMIT 6');
$rv->execute([$id]); $reviews = $rv->fetchAll();
$ex = $pdo->prepare("SELECT id, status, sender_id FROM exchange_requests WHERE ((sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?)) AND status IN ('pending','accepted') LIMIT 1");
$ex->execute([$me['id'], $id, $id, $me['id']]); $existing = $ex->fetch();
$modeLabels = ['online' => 'Online', 'offline' => 'In person', 'both' => 'Either'];
$level = $m['learning_level'] ? ucfirst($m['learning_level']) : 'Level not set';
render_header($m['name'], 'discover');
?>
<div class="back-row"><a class="text-link" href="discover.php">&larr; Back to discover</a></div>
<section class="profile-hero member-hero">
  <div class="profile-hero-art" aria-hidden="true"></div>
  <div class="profile-hero-top">
    <?= avatar((int)$m['id'], $m['name'], 'avatar avatar-xl') ?>
    <div class="profile-identity">
      <span class="eyebrow">Potential swap partner</span>
      <h1><?= e($m['name']) ?></h1>
      <p><?= e(trim(($m['college'] ?? '') . ($m['branch'] ? ' · ' . $m['branch'] : '')) ?: 'College and course not added yet.') ?></p>
      <div class="profile-meta">
        <span class="chip"><?= e($level) ?></span>
        <span class="chip chip-soft"><?= e($modeLabels[$m['preferred_mode'] ?? ''] ?? 'Mode not set') ?></span>
        <span class="chip chip-ghost">Member since <?= e(local_dt($m['created_at'] ?? null, 'M Y')) ?></span>
      </div>
    </div>
  </div>
  <div class="profile-stats">
    <div class="profile-stat"><strong><?= $rep['reviews'] ? e(number_format((float)$rep['avg'], 1)) : '—' ?></strong><span>Rating</span></div>
    <div class="profile-stat"><strong><?= (int)$rep['sessions'] ?></strong><span>Completed sessions</span></div>
    <div class="profile-stat"><strong><?= count($theyTeach) ?></strong><span>Skills to teach</span></div>
    <div class="profile-stat"><strong><?= count($theyLearn) ?></strong><span>Skills to learn</span></div>
  </div>
</section>

<div class="profile-layout">
  <div class="profile-main">
    <section class="card">
      <span class="eyebrow">About</span><h2>A little context</h2>
      <p class="bio-text"><?= e($m['bio'] ?: 'This member has not written a bio yet. Ask what they enjoy learning when you send a request.') ?></p>
      <div class="skill-columns">
        <div class="skill-panel skill-teach"><div class="skill-panel-head"><span>Can teach</span><strong><?= count($theyTeach) ?></strong></div><?= chips(array_map(fn($r) => $r['name'] . ' (' . $r['proficiency_level'] . ')', $theyTeach)) ?></div>
        <div class="skill-panel skill-learn"><div class="skill-panel-head"><span>Wants to learn</span><strong><?= count($theyLearn) ?></strong></div><?= chips(array_map(fn($r) => $r['name'], $theyLearn), 'learn') ?></div>
      </div>
    </section>

    <section class="card">
      <div class="section-head"><div><span class="eyebrow">Trust</span><h2>Reviews</h2></div><?= stars($rep['avg'], $rep['reviews']) ?></div>
      <?php if (!$reviews): ?><div class="empty">No reviews yet.</div><?php endif; ?>
      <?php foreach ($reviews as $r): ?>
        <div class="review-row">
          <?= avatar((int)$r['reviewer_id'], $r['name'], 'avatar avatar-sm') ?>
          <div><div class="review-meta"><strong><?= e($r['name']) ?></strong><span><?= str_repeat('★', (int)$r['rating']) . str_repeat('☆', 5 - (int)$r['rating']) ?></span></div><p><?= e($r['comment'] ?: 'No written comment.') ?></p></div>
        </div>
      <?php endforeach; ?>
    </section>
  </div>

  <aside class="profile-aside">
    <section class="card request-card">
      <span class="eyebrow">Make the swap</span><h2>Request an exchange</h2>
      <?php if ($existing): ?>
        <p class="muted"><?= $existing['status'] === 'accepted' ? 'You already have an active exchange with this member.' : 'A request between you is pending.' ?></p>
        <a class="btn btn-primary" href="requests.php">View requests</a>
      <?php elseif (!$theyTeach): ?>
        <p class="muted">This member has not listed a skill to teach yet.</p>
      <?php else: ?>
        <form class="js-form" data-api="api/requests-create.php">
          <input type="hidden" name="receiver_id" value="<?= $id ?>">
          <label>Skill you want to learn <select name="requested_skill_id" required><?php foreach ($theyTeach as $r): ?><option value="<?= (int)$r['skill_id'] ?>"><?= e($r['name']) ?> (<?= e($r['proficiency_level']) ?>)</option><?php endforeach; ?></select></label>
          <label>Skill you offer in return <select name="offered_skill_id"><option value="">Nothing specific</option><?php foreach ($myTeach as $r): ?><option value="<?= (int)$r['skill_id'] ?>"><?= e($r['name']) ?></option><?php endforeach; ?></select></label>
          <label>Message <span class="field-hint">optional</span><textarea name="message" maxlength="500" placeholder="Say hello and suggest what you would like to practise."></textarea></label>
          <p class="form-error" role="alert"></p>
          <button class="btn btn-primary" type="submit">Send request</button>
        </form>
      <?php endif; ?>
    </section>

    <section class="card safety-card">
      <span class="eyebrow">Safe swaps</span><h3>Plan with care</h3>
      <p>Keep first sessions in public places or on a video link. Chat opens only after a request is accepted.</p>
      <details class="report-details"><summary>Report this member</summary>
        <form class="js-form mt" data-api="api/report-create.php">
          <input type="hidden" name="reported_user_id" value="<?= $id ?>">
          <label>Reason <select name="reason" required><option value="">Choose</option><option>Spam or fake profile</option><option>Harassment or abuse</option><option>Inappropriate content</option><option>Dishonest review</option><option>Other</option></select></label>
          <label>Details <textarea name="details" maxlength="1000"></textarea></label>
          <p class="form-error" role="alert"></p><button class="btn btn-sm btn-danger" type="submit">Send report</button>
        </form>
      </details>
    </section>
  </aside>
</div>
<?php render_footer(); ?>
