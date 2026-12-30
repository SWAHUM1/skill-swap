<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/services.php';
require __DIR__ . '/includes/views.php';
$me = require_login();
if ($me['role'] === 'admin') { header('Location: admin.php'); exit; }
$uid = (int)$me['id'];
$s = $pdo->prepare('SELECT * FROM profiles WHERE user_id = ?'); $s->execute([$uid]); $p = $s->fetch() ?: [];
$s = $pdo->prepare('SELECT day_of_week, TIME_FORMAT(start_time, "%H:%i") AS st, TIME_FORMAT(end_time, "%H:%i") AS en FROM availability_slots WHERE user_id = ? ORDER BY day_of_week, start_time');
$s->execute([$uid]); $slots = $s->fetchAll();
$rep = reputation($pdo, $uid);
$sets = skill_sets($pdo, [$uid])[$uid] ?? [];
$rv = $pdo->prepare('SELECT r.rating, r.comment, u.id AS reviewer_id, u.name FROM reviews r JOIN users u ON u.id = r.reviewer_id WHERE r.reviewee_id = ? ORDER BY r.id DESC LIMIT 6');
$rv->execute([$uid]); $reviews = $rv->fetchAll();
$given = $pdo->prepare('SELECT COUNT(*) FROM reviews WHERE reviewer_id = ?'); $given->execute([$uid]); $givenReviews = (int)$given->fetchColumn();
$checks = [
    'Short bio' => !empty($p['bio']),
    'College' => !empty($p['college']),
    'Learning level and mode' => !empty($p['learning_level']) && !empty($p['preferred_mode']),
    'Availability' => !empty($slots),
    'Skill to teach' => !empty($sets['teach']),
    'Skill to learn' => !empty($sets['learn']),
];
$pct = (int)round(100 * count(array_filter($checks)) / count($checks));
$modeLabels = ['online' => 'Online', 'offline' => 'In person', 'both' => 'Either'];
$level = $p['learning_level'] ?? '';
$mode = $modeLabels[$p['preferred_mode'] ?? ''] ?? 'Mode not set';
$teaching = array_map(fn($r) => $r['name'], $sets['teach'] ?? []);
$learning = array_map(fn($r) => $r['name'], $sets['learn'] ?? []);
$credits = credit_balance($uid);
$sessionCount = (int)$rep['sessions']; $reviewCount = (int)$rep['reviews'];
$achievementCount = 0;
$achievements = [
    ['First swap', 'Completed a session', $sessionCount > 0, 'sessions'],
    ['Skill giver', 'Listed a teachable skill', count($teaching) > 0, 'skills'],
    ['Curious mind', 'Listed a learning goal', count($learning) > 0, 'discover'],
    ['Planner', 'Added availability', count($slots) > 0, 'sessions'],
    ['Trusted', 'Received a review', $reviewCount > 0, 'profile'],
    ['Feedback', 'Reviewed a partner', $givenReviews > 0, 'chat'],
    ['Credited', 'Earned swap credits', $credits > 0, 'admin'],
    ['Ready to swap', 'Profile at least 90% complete', $pct >= 90, 'notifications'],
];
foreach ($achievements as $a) if ($a[2]) $achievementCount++;
$radar = [
    ['label' => 'Teaching', 'value' => count($teaching) ? min(100, 35 + count($teaching) * 22) : 0],
    ['label' => 'Learning', 'value' => count($learning) ? min(100, 35 + count($learning) * 22) : 0],
    ['label' => 'Practice', 'value' => min(100, $sessionCount * 28)],
    ['label' => 'Trust', 'value' => $reviewCount ? (int)round(($rep['avg'] / 5) * 100) : 0],
    ['label' => 'Availability', 'value' => min(100, count($slots) * 24)],
    ['label' => 'Profile', 'value' => $pct],
];
$tagline = $p['bio'] ? mb_substr($p['bio'], 0, 92) . (mb_strlen($p['bio']) > 92 ? '…' : '') : 'Exploring what I can learn and share next.';
$days = ['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];
$availabilitySummary = $slots ? implode(', ', array_map(fn($x) => $days[(int)$x['day_of_week']] . ' ' . $x['st'] . '–' . $x['en'], array_slice($slots, 0, 3))) . (count($slots) > 3 ? ' +' . (count($slots) - 3) : '') : 'No availability added';
render_header('My profile', 'profile');
?>
<?php if (isset($_GET['welcome'])): ?><div class="notice"><strong>Welcome to SkillSwap.</strong> Complete your profile, then <a href="skills.php">add the skills you teach and want to learn</a>.</div><?php endif; ?>
<?php if (isset($_GET['saved'])): ?><div class="notice notice-success"><strong>Profile saved.</strong> Your profile is up to date.</div><?php endif; ?>

<section class="profile-hero">
  <div class="profile-hero-glow" aria-hidden="true"></div>
  <div class="profile-hero-main">
    <?= avatar($uid, $me['name'], 'avatar avatar-xl') ?>
    <div class="profile-identity">
      <span class="eyebrow">Student profile</span>
      <h1><?= e($me['name']) ?></h1>
      <p><?= e($tagline) ?></p>
    </div>
    <div class="profile-hero-actions">
      <a class="icon-btn" href="notifications.php" aria-label="Open notifications"><?= svg_icon('notifications', 18) ?></a>
      <a class="btn btn-primary" href="#edit-profile">Edit profile</a>
      <a class="btn btn-ghost" href="member.php?id=<?= $uid ?>">Public view</a>
    </div>
  </div>
</section>

<div class="profile-grid">
  <aside class="profile-left">
    <section class="panel contact-panel">
      <div class="panel-head"><h2>Contact information</h2><span class="panel-caret"><?= svg_icon('profile', 17) ?></span></div>
      <div class="contact-row"><span class="contact-icon"><?= svg_icon('home', 18) ?></span><div><small>School &amp; grade level</small><strong><?= e($p['college'] ?: 'College not added') ?></strong><span><?= e($p['branch'] ?: 'Course not added') ?></span></div></div>
      <div class="contact-row"><span class="contact-icon"><?= svg_icon('skills', 18) ?></span><div><small>Learning mode</small><strong><?= e($mode) ?></strong><span>Level: <?= $level ? e(ucfirst($level)) : 'not set' ?></span></div></div>
      <div class="contact-row"><span class="contact-icon"><?= svg_icon('sessions', 18) ?></span><div><small>Weekly availability</small><strong><?= count($slots) ?> time block<?= count($slots) === 1 ? '' : 's' ?></strong><span><?= e($availabilitySummary) ?></span></div></div>
      <div class="contact-row"><span class="contact-icon"><?= svg_icon('discover', 18) ?></span><div><small>Member since</small><strong><?= e(local_dt($p['created_at'] ?? null, 'F Y') ?: 'Recently joined') ?></strong><span>SkillSwap student</span></div></div>
    </section>

    <section class="panel achievements-panel">
      <div class="panel-head"><h2>Achievements <span>(<?= $achievementCount ?>)</span></h2><span class="panel-caret"><?= svg_icon('skills', 17) ?></span></div>
      <div class="achievement-grid">
        <?php foreach ($achievements as $a): ?>
          <div class="achievement <?= $a[2] ? 'is-earned' : 'is-locked' ?>" title="<?= e($a[1]) ?>">
            <span class="achievement-mark"><?= svg_icon($a[3], 22) ?></span>
            <strong><?= e($a[0]) ?></strong>
            <small><?= $a[2] ? 'Earned' : 'Locked' ?></small>
          </div>
        <?php endforeach; ?>
      </div>
    </section>
  </aside>

  <div class="profile-content">
    <div class="profile-tabs" role="tablist" aria-label="Profile sections">
      <button class="profile-tab on" type="button" role="tab" aria-selected="true" data-tab="overview">Overview</button>
      <button class="profile-tab" type="button" role="tab" aria-selected="false" data-tab="skills">Skills &amp; goals</button>
      <button class="profile-tab" type="button" role="tab" aria-selected="false" data-tab="activity">Activity</button>
    </div>

    <section class="tab-pane" id="tab-overview">
      <div class="panel progress-panel">
        <div class="panel-head"><h2>My progress</h2><span class="subtle-pill">All time</span></div>
        <div class="progress-grid">
          <div class="progress-stat"><strong><?= count($teaching) + count($learning) ?></strong><span>Skills listed</span><small class="up">+<?= count($teaching) ?> teachable</small></div>
          <div class="progress-stat"><strong><?= $sessionCount ?></strong><span>Lessons completed</span><small class="up">Human-confirmed</small></div>
          <div class="progress-stat"><strong><?= $reviewCount ?></strong><span>Reviews received</span><small><?= $reviewCount ? e(number_format((float)$rep['avg'], 1)) . ' / 5 average' : 'No reviews yet' ?></small></div>
          <div class="progress-stat"><strong><?= $pct ?><em>%</em></strong><span>Profile strength</span><small><?= $pct >= 90 ? 'Ready to swap' : 'Keep building' ?></small></div>
        </div>
      </div>

      <div class="panel top-skills-panel">
        <div class="panel-head"><h2>My top skills</h2><a class="text-link" href="skills.php">Manage skills &rarr;</a></div>
        <div class="chip-cloud"><?= chips($teaching) ?><?= chips(array_map(fn($n) => $n, $learning), 'learn') ?></div>
      </div>

      <div class="panel about-panel">
        <div class="panel-head"><h2>About me</h2><span class="subtle-pill"><?= e(ucfirst($level ?: 'Learner')) ?></span></div>
        <div class="about-grid">
          <div class="about-copy">
            <p class="about-quote"><?= e($p['bio'] ?: 'I have not written a bio yet. Add a short note about what you love learning and how you like to teach.') ?></p>
            <div class="about-block"><h3>Learning identity</h3><div class="chip-cloud"><span class="chip"><?= $level ? e(ucfirst($level)) : 'Level not set' ?></span><span class="chip chip-soft"><?= e($mode) ?></span><span class="chip chip-ghost-dark"><?= count($slots) ?> availability block<?= count($slots) === 1 ? '' : 's' ?></span></div></div>
            <div class="about-block"><h3>Learning strengths</h3><ul class="about-list">
              <li>Can offer <?= count($teaching) ? e(implode(', ', array_slice($teaching, 0, 3))) : 'skills once added' ?> to a swap.</li>
              <li>Wants to grow in <?= count($learning) ? e(implode(', ', array_slice($learning, 0, 3))) : 'a new skill' ?>.</li>
              <li><?= $sessionCount ? 'Has completed ' . $sessionCount . ' human-confirmed session' . ($sessionCount === 1 ? '' : 's') . '.' : 'Has not completed a session yet — the first one is ahead.' ?></li>
            </ul></div>
            <div class="about-block"><h3>Best learning conditions</h3><ul class="about-list">
              <li><?= $mode === 'Online' ? 'Prefers online sessions with a shared meeting link.' : ($mode === 'In person' ? 'Prefers in-person sessions in a public campus place.' : 'Open to online, in-person, or a mix.') ?></li>
              <li><?= $slots ? 'Free on ' . e($availabilitySummary) . '.' : 'Add weekly availability so partners can plan.' ?></li>
              <li>Every session is confirmed by both people before it counts.</li>
            </ul></div>
          </div>
          <div class="radar-panel">
            <div class="radar-head"><div><h3>Strength finder</h3><p>Signals from your profile, not a verified assessment.</p></div></div>
            <?= radar_svg($radar, 'profile-radar') ?>
            <div class="radar-legend"><span>Profile signals</span><span><?= $pct ?>% complete</span></div>
          </div>
        </div>
      </div>
    </section>

    <section class="tab-pane" id="tab-skills" hidden>
      <div class="panel">
        <div class="panel-head"><h2>Skills &amp; goals</h2><a class="text-link" href="skills.php">Edit skills &rarr;</a></div>
        <div class="skill-columns">
          <div class="skill-panel skill-teach"><div class="skill-panel-head"><span>I can teach</span><strong><?= count($teaching) ?></strong></div><?= chips($teaching) ?></div>
          <div class="skill-panel skill-learn"><div class="skill-panel-head"><span>I want to learn</span><strong><?= count($learning) ?></strong></div><?= chips($learning, 'learn') ?></div>
        </div>
      </div>
      <div class="panel">
        <div class="panel-head"><h2>Weekly availability</h2><span class="subtle-pill"><?= e(APP_TIMEZONE) ?></span></div>
        <?php if (!$slots): ?><div class="empty">No availability added yet. Use the edit form below to add a slot.</div><?php endif; ?>
        <?php foreach ($slots as $slot): ?><div class="availability-row"><span><?= e($days[(int)$slot['day_of_week']]) ?></span><strong><?= e($slot['st']) ?> – <?= e($slot['en']) ?></strong></div><?php endforeach; ?>
      </div>
    </section>

    <section class="tab-pane" id="tab-activity" hidden>
      <div class="panel">
        <div class="panel-head"><h2>Reviews</h2><?= stars($rep['avg'], $rep['reviews']) ?></div>
        <?php if (!$reviews): ?><div class="empty">No reviews yet. Complete a session and your partner can leave feedback.</div><?php endif; ?>
        <?php foreach ($reviews as $r): ?>
          <div class="review-row"><?= avatar((int)$r['reviewer_id'], $r['name'], 'avatar avatar-sm') ?><div><div class="review-meta"><strong><?= e($r['name']) ?></strong><span class="star-row"><?= str_repeat('★', (int)$r['rating']) . str_repeat('☆', 5 - (int)$r['rating']) ?></span></div><p><?= e($r['comment'] ?: 'No written comment.') ?></p></div></div>
        <?php endforeach; ?>
      </div>
      <div class="panel">
        <div class="panel-head"><h2>Swap credits</h2><span class="credit-pill"><?= $credits ?></span></div>
        <p class="muted">Teaching a completed session earns credits. They are a light nudge toward a fair exchange, not cash.</p>
        <?php $t = $pdo->prepare('SELECT amount, created_at, transaction_type FROM credit_transactions WHERE user_id = ? ORDER BY id DESC LIMIT 6'); $t->execute([$uid]); $tx = $t->fetchAll(); ?>
        <?php foreach ($tx as $x): ?><div class="tx-row"><span><?= (int)$x['amount'] > 0 ? '+' : '' ?><?= (int)$x['amount'] ?> credits</span><small><?= e(local_dt($x['created_at'], 'd M Y')) ?></small></div><?php endforeach; ?>
        <?php if (!$tx): ?><p class="muted">No credit activity yet.</p><?php endif; ?>
      </div>
    </section>

    <section class="panel edit-panel" id="edit-profile">
      <div class="panel-head"><div><span class="eyebrow">Edit details</span><h2>Update your profile</h2></div><span class="subtle-pill"><?= $pct ?>% complete</span></div>
      <form class="js-form" data-api="api/profile-save.php" id="pform" enctype="multipart/form-data">
        <div class="avatar-upload">
          <?= avatar($uid, $me['name'], 'avatar avatar-xl') ?>
          <div class="avatar-upload-copy">
            <strong>Profile photo</strong>
            <p class="muted">JPG, PNG, or WebP · up to 3 MB. Initials are used until you add one.</p>
            <div class="avatar-upload-actions"><label class="file-btn">Choose photo<input type="file" name="avatar" accept="image/jpeg,image/png,image/webp"></label><?php if (!empty($p['profile_image'])): ?><label class="check-inline"><input type="checkbox" name="remove_avatar" value="1"> Remove current photo</label><?php endif; ?></div>
          </div>
        </div>
        <div class="form-grid">
          <label class="field-full">Short bio <span class="field-hint"><?= mb_strlen((string)($p['bio'] ?? '')) ?>/500</span><textarea name="bio" maxlength="500" placeholder="What do you love learning? What makes your teaching style useful to someone else?"><?= e($p['bio'] ?? '') ?></textarea></label>
          <label>College <input name="college" maxlength="150" value="<?= e($p['college'] ?? '') ?>" placeholder="e.g. City Engineering College"></label>
          <label>Branch / course <input name="branch" maxlength="100" value="<?= e($p['branch'] ?? '') ?>" placeholder="e.g. Computer Science"></label>
          <label>Learning level<select name="learning_level" required><option value="">Choose</option><?php foreach (['beginner', 'intermediate', 'advanced'] as $l): ?><option value="<?= $l ?>" <?= ($p['learning_level'] ?? '') === $l ? 'selected' : '' ?>><?= ucfirst($l) ?></option><?php endforeach; ?></select></label>
          <label>Preferred mode<select name="preferred_mode" required><option value="">Choose</option><?php foreach (['online' => 'Online', 'offline' => 'In person', 'both' => 'Either'] as $k => $l): ?><option value="<?= $k ?>" <?= ($p['preferred_mode'] ?? '') === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></label>
        </div>
        <div class="form-section">
          <div class="form-section-head"><div><h3>Weekly availability</h3><p class="muted">Times are shown in <?= e(APP_TIMEZONE) ?>.</p></div><button class="btn btn-sm btn-ghost" type="button" id="add-slot">Add a time slot</button></div>
          <div id="slots"></div>
          <input type="hidden" name="slots" id="slots-json" value="[]">
        </div>
        <p class="form-error" role="alert"></p>
        <div class="form-actions"><button class="btn btn-primary" type="submit">Save profile</button><a class="btn btn-ghost" href="skills.php">Edit skills</a></div>
      </form>
    </section>
  </div>
</div>
<script>
(function () {
  var tabs = document.querySelectorAll('.profile-tab');
  tabs.forEach(function (tab) {
    tab.addEventListener('click', function () {
      tabs.forEach(function (t) { t.classList.toggle('on', t === tab); t.setAttribute('aria-selected', t === tab ? 'true' : 'false'); });
      document.querySelectorAll('.tab-pane').forEach(function (pane) { pane.hidden = pane.id !== 'tab-' + tab.dataset.tab; });
    });
  });
  var days = ['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];
  var box = document.getElementById('slots');
  function row(d, s, e) {
    var r = document.createElement('div'); r.className = 'slot-row';
    var sel = '<label>Day<select class="d">' + days.map(function (n, i) { return '<option value="' + i + '"' + (i == d ? ' selected' : '') + '>' + n + '</option>'; }).join('') + '</select></label>';
    r.innerHTML = sel + '<label>From<input type="time" class="s" required value="' + (s || '18:00') + '"></label><label>To<input type="time" class="e" required value="' + (e || '19:00') + '"></label>';
    var b = document.createElement('button'); b.type = 'button'; b.className = 'btn btn-sm btn-danger'; b.textContent = 'Remove';
    b.onclick = function () { r.remove(); }; r.appendChild(b); box.appendChild(r);
  }
  <?= json_encode(array_map(fn($x) => [(int)$x['day_of_week'], $x['st'], $x['en']], $slots)) ?>.forEach(function (x) { row(x[0], x[1], x[2]); });
  document.getElementById('add-slot').onclick = function () { row(1); };
  document.getElementById('pform').addEventListener('submit', function () {
    var out = [];
    box.querySelectorAll('.slot-row').forEach(function (r) { out.push({ day: +r.querySelector('.d').value, start: r.querySelector('.s').value, end: r.querySelector('.e').value }); });
    document.getElementById('slots-json').value = JSON.stringify(out);
  });
})();
</script>
<?php render_footer(); ?>
