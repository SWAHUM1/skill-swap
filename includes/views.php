<?php
// Shared HTML pieces: header, footer, badges, session card.

function initials(string $name): string {
    $parts = preg_split('/\s+/', trim($name));
    $out = '';
    foreach (array_slice($parts, 0, 2) as $part) {
        if ($part !== '') $out .= mb_strtoupper(mb_substr($part, 0, 1));
    }
    return $out ?: '?';
}

function avatar(int $uid, string $name = '', string $class = 'avatar'): string {
    $alt = $name !== '' ? $name . ' profile photo' : 'Profile photo';
    return '<img class="' . e($class) . '" src="api/avatar.php?id=' . $uid . '" alt="' . e($alt) . '" width="48" height="48" loading="lazy">';
}

function svg_icon(string $name, int $size = 20): string {
    $paths = [
        'home' => '<path d="m3 10 9-7 9 7v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M9 21v-8h6v8"/>',
        'dashboard' => '<rect x="3" y="3" width="7" height="7" rx="2"/><rect x="14" y="3" width="7" height="7" rx="2"/><rect x="3" y="14" width="7" height="7" rx="2"/><rect x="14" y="14" width="7" height="7" rx="2"/>',
        'discover' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
        'skills' => '<path d="m12 3 2.1 5.4 5.9 2.1-5.9 2.1L12 18l-2.1-5.4L4 10.5l5.9-2.1z"/>',
        'requests' => '<path d="M5 7h13l-3-3M19 17H6l3 3"/><path d="M5 7v4h13M19 17v-4H6"/>',
        'chat' => '<path d="M21 15a3 3 0 0 1-3 3H9l-5 3 1.4-4.2A4 4 0 0 1 4 15V7a3 3 0 0 1 3-3h11a3 3 0 0 1 3 3z"/>',
        'sessions' => '<rect x="3" y="5" width="18" height="16" rx="3"/><path d="M8 3v4M16 3v4M3 10h18"/>',
        'notifications' => '<path d="M18 8a6 6 0 1 0-12 0c0 7-3 7-3 7h18s-3 0-3-7"/><path d="M10 21h4"/>',
        'profile' => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'admin' => '<path d="M12 3 4 6v5c0 5 3.5 8 8 10 4.5-2 8-5 8-10V6z"/><path d="m9 12 2 2 4-4"/>',
        'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/>',
        'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'meet' => '<rect x="3" y="6" width="12" height="12" rx="3"/><path d="m15 10 6-3v10l-6-3z"/>',
        'copy' => '<rect x="8" y="8" width="12" height="12" rx="2"/><path d="M16 8V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h2"/>',
    ];
    $body = $paths[$name] ?? $paths['discover'];
    return '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $body . '</svg>';
}

function radar_svg(array $axes, string $id = 'radar'): string {
    $n = max(3, count($axes));
    $cx = 150.0; $cy = 150.0; $r = 104.0;
    $point = function (float $value, int $i) use ($cx, $cy, $r, $n): array {
        $angle = -M_PI / 2 + (2 * M_PI * $i / $n);
        $rad = $r * max(0, min(100, $value)) / 100;
        return [round($cx + cos($angle) * $rad, 1), round($cy + sin($angle) * $rad, 1)];
    };
    $labelPoint = function (int $i) use ($cx, $cy, $r, $n): array {
        $angle = -M_PI / 2 + (2 * M_PI * $i / $n);
        $rad = $r + 27;
        return [round($cx + cos($angle) * $rad, 1), round($cy + sin($angle) * $rad, 1), $angle];
    };
    $grid = '';
    foreach ([25, 50, 75, 100] as $ring) {
        $pts = [];
        for ($i = 0; $i < $n; $i++) { [$x, $y] = $point($ring, $i); $pts[] = $x . ',' . $y; }
        $grid .= '<polygon points="' . implode(' ', $pts) . '" class="radar-ring"/>';
    }
    for ($i = 0; $i < $n; $i++) {
        [$x, $y] = $point(100, $i);
        $grid .= '<line x1="' . $cx . '" y1="' . $cy . '" x2="' . $x . '" y2="' . $y . '" class="radar-spoke"/>';
    }
    $pts = [];
    foreach ($axes as $i => $axis) { [$x, $y] = $point((float)$axis['value'], $i); $pts[] = $x . ',' . $y; }
    $labels = '';
    foreach ($axes as $i => $axis) {
        [$x, $y, $angle] = $labelPoint($i);
        $anchor = abs(cos($angle)) < 0.25 ? 'middle' : (cos($angle) > 0 ? 'start' : 'end');
        $dy = sin($angle) > 0.45 ? '0.4em' : (sin($angle) < -0.45 ? '-0.2em' : '0.25em');
        $labels .= '<text x="' . $x . '" y="' . $y . '" text-anchor="' . $anchor . '" dy="' . $dy . '" class="radar-label">' . e($axis['label']) . '</text>';
    }
    $dots = '';
    foreach ($axes as $i => $axis) { [$x, $y] = $point((float)$axis['value'], $i); $dots .= '<circle cx="' . $x . '" cy="' . $y . '" r="3.1" class="radar-dot"/>'; }
    return '<svg viewBox="0 0 300 300" class="radar" role="img" aria-label="Profile strength radar">'
        . '<defs><linearGradient id="' . e($id) . '" x1="0" y1="0" x2="1" y2="1">'
        . '<stop offset="0" stop-color="#d8a461" stop-opacity=".48"/><stop offset="1" stop-color="#8a5a2b" stop-opacity=".18"/>'
        . '</linearGradient></defs>'
        . $grid
        . '<polygon points="' . implode(' ', $pts) . '" fill="url(#' . e($id) . ')" class="radar-data"/>'
        . $dots . $labels . '</svg>';
}

function render_header(string $title, string $active = '', array $opts = []): void {
    $u = current_user();
    $unread = $u ? unread_notifications((int)$u['id']) : 0;
    $nav = [];
    if ($u && $u['role'] === 'admin') {
        $nav = ['admin' => ['admin.php', 'Admin']];
    } elseif ($u) {
        $nav = [
            'dashboard' => ['dashboard.php', 'Dashboard'], 'discover' => ['discover.php', 'Discover'],
            'skills' => ['skills.php', 'Skills'], 'requests' => ['requests.php', 'Requests'],
            'chat' => ['chat.php', 'Chat'], 'sessions' => ['sessions.php', 'Sessions'],
        ];
    }
    $body = trim(($u ? 'app' : 'guest') . ' ' . ($opts['body'] ?? ''));
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf" content="<?= e(csrf_token()) ?>">
<meta name="theme-color" content="#0e0d0b">
<title><?= e($title) ?> | SkillSwap</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="<?= e($body) ?>">
<a class="skip" href="#main">Skip to content</a>
<?php if ($u): ?>
<header class="site-header">
  <div class="rail">
    <a class="brand" href="<?= $u['role']==='admin' ? 'admin.php' : 'dashboard.php' ?>" aria-label="SkillSwap home">
      <span class="brand-mark" aria-hidden="true">&#8644;</span><span class="brand-copy">SkillSwap<small>Peer exchange</small></span>
    </a>
    <button class="nav-toggle" type="button" aria-label="Toggle menu" aria-expanded="false"><?= svg_icon('menu', 18) ?><span>Menu</span></button>
    <nav class="main-nav rail-nav" aria-label="Main">
      <?php foreach ($nav as $key => [$href, $label]): ?>
        <a href="<?= e($href) ?>" class="rail-link <?= $active === $key ? 'on' : '' ?>" title="<?= e($label) ?>"><?= svg_icon($key) ?><span><?= e($label) ?></span></a>
      <?php endforeach; ?>
      <?php if ($u['role'] !== 'admin'): ?>
        <a href="notifications.php" class="rail-link <?= $active === 'notifications' ? 'on' : '' ?>" title="Alerts"><?= svg_icon('notifications') ?><span>Alerts</span><?php if ($unread): ?><b class="badge-dot"><?= (int)$unread ?></b><?php endif; ?></a>
        <a href="profile.php" class="rail-link <?= $active === 'profile' ? 'on' : '' ?>" title="Profile"><?= svg_icon('profile') ?><span>Profile</span></a>
      <?php endif; ?>
    </nav>
    <div class="rail-bottom">
      <?php if ($u['role'] !== 'admin'): ?><a class="rail-user" href="profile.php"><?= avatar((int)$u['id'], $u['name'], 'avatar avatar-nav') ?><span class="rail-user-copy"><strong><?= e($u['name']) ?></strong><small><?= e(ucfirst($u['role'])) ?></small></span></a><?php endif; ?>
      <form method="post" action="logout.php" class="rail-logout"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><button class="rail-icon" type="submit" title="Log out" aria-label="Log out"><?= svg_icon('logout', 18) ?><span>Log out</span></button></form>
    </div>
  </div>
</header>
<?php else: ?>
<header class="site-header guest-header">
  <div class="wrap guest-bar">
    <a class="brand" href="index.php"><span class="brand-mark" aria-hidden="true">&#8644;</span><span class="brand-copy">SkillSwap<small>Peer exchange</small></span></a>
    <button class="nav-toggle" type="button" aria-label="Toggle menu" aria-expanded="false"><?= svg_icon('menu', 18) ?><span>Menu</span></button>
    <nav class="main-nav guest-nav" aria-label="Main">
      <a href="index.php" class="<?= $active === 'home' ? 'on' : '' ?>">Home</a>
      <a href="login.php" class="<?= $active === 'login' ? 'on' : '' ?>">Log in</a>
      <a href="register.php" class="btn btn-primary btn-sm">Create account</a>
    </nav>
  </div>
</header>
<?php endif; ?>
<div id="toast" role="status" aria-live="polite"></div>
<main id="main" class="wrap">
<?php
}

function render_footer(array $scripts = []): void { ?>
</main>
<footer class="site-footer"><div class="wrap"><span>SkillSwap &mdash; teach what you know, learn what you don't.</span><span><a href="privacy.php">Privacy notice</a> &middot; Video sessions use external links; SkillSwap does not host calls.</span></div></footer>
<script src="assets/js/app.js"></script>
<?php foreach ($scripts as $s): ?><script src="<?= e($s) ?>"></script><?php endforeach; ?>
</body>
</html>
<?php
}

function badge(string $status): string {
    return '<span class="status s-' . e($status) . '">' . e(ucfirst($status)) . '</span>';
}

function chips(array $names, string $cls = ''): string {
    if (!$names) return '<span class="muted">None yet</span>';
    $h = '';
    foreach ($names as $n) $h .= '<span class="chip ' . e($cls) . '">' . e($n) . '</span>';
    return $h;
}

function stars(float $avg, int $count): string {
    if ($count === 0) return '<span class="muted">No reviews yet</span>';
    return '<strong>' . e(number_format($avg, 1)) . '</strong> / 5 <span class="muted">(' . $count . ' review' . ($count === 1 ? '' : 's') . ')</span>';
}

/** One session card with the actions the signed-in user is allowed to take. */
function render_session_card(array $s, int $uid): void {
    $isScheduled = $s['status'] === 'scheduled';
    $modeLabel = ['online' => 'Online', 'offline' => 'In person', 'async' => 'Asynchronous'][$s['mode']] ?? $s['mode'];
    ?>
<article class="card session">
  <div class="row between">
    <h3><?= e($s['topic']) ?></h3>
    <?= badge($s['status']) ?>
  </div>
  <p class="muted"><?= e($modeLabel) ?> &middot; <?= e(local_dt($s['starts_at'])) ?> &middot; <?= (int)$s['duration_minutes'] ?> min &middot; with <?= e($s['partner_name']) ?>
    <?php if (!empty($s['room_title'])): ?>&middot; <a href="room.php?id=<?= (int)$s['room_id'] ?>"><?= e($s['room_title']) ?></a><?php endif; ?></p>
  <p>Teacher: <strong><?= (int)$s['teacher_id'] === $uid ? 'You' : e($s['partner_name']) ?></strong></p>
  <?php if ($s['mode'] === 'online' && $s['meeting_url']): ?>
    <?php
      $meetHost = strtolower((string)parse_url($s['meeting_url'], PHP_URL_HOST));
      $isGoogleMeet = $meetHost === 'meet.google.com' || str_ends_with($meetHost, '.meet.google.com');
      $isJitsi = $meetHost === 'meet.jit.si' || str_ends_with($meetHost, '.jitsi.si');
      $joinLabel = $isGoogleMeet ? 'Join Google Meet' : ($isJitsi ? 'Join Jitsi video room' : 'Open meeting link');
      $providerLabel = $isGoogleMeet ? 'Google Meet' : ($isJitsi ? 'Jitsi Meet' : 'Video link');
    ?>
    <div class="meet-actions">
      <a class="btn btn-sm btn-primary" href="<?= e($s['meeting_url']) ?>" target="_blank" rel="noopener noreferrer"><?= svg_icon('meet', 16) ?> <?= e($joinLabel) ?></a>
      <button class="btn btn-sm js-copy" type="button" data-copy="<?= e($s['meeting_url']) ?>" data-copy-label="Meeting link copied."><?= svg_icon('copy', 15) ?> Copy link</button>
      <span class="meet-badge"><?= e($providerLabel) ?></span>
    </div>
  <?php elseif ($s['mode'] === 'offline' && $s['location_text']): ?>
    <p>Meeting place: <?= e($s['location_text']) ?></p>
  <?php endif; ?>

  <?php if ($isScheduled): ?>
    <p class="muted"><?= (int)$s['conf_count'] ?> of 2 completion confirmations.</p>
    <div class="row gap">
      <?php if (empty($s['my_conf'])): ?>
        <button class="btn btn-primary btn-sm js-act" data-api="api/sessions-confirm.php" data-params='<?= e(json_encode(['session_id' => (int)$s['id'], 'action' => 'confirm'])) ?>'>Confirm session completed</button>
      <?php else: ?>
        <span class="muted">You confirmed. Waiting for your partner.</span>
      <?php endif; ?>
      <button class="btn btn-sm js-act" data-confirm="Report that this session did not take place as claimed? An admin will review it." data-api="api/sessions-confirm.php" data-params='<?= e(json_encode(['session_id' => (int)$s['id'], 'action' => 'dispute'])) ?>'>Dispute</button>
      <button class="btn btn-sm btn-danger js-act" data-confirm="Cancel this session?" data-api="api/sessions-update.php" data-params='<?= e(json_encode(['session_id' => (int)$s['id'], 'action' => 'cancel'])) ?>'>Cancel</button>
    </div>
    <details class="mt">
      <summary>Reschedule</summary>
      <form class="js-form form-inline" data-api="api/sessions-update.php">
        <input type="hidden" name="session_id" value="<?= (int)$s['id'] ?>">
        <input type="hidden" name="action" value="reschedule">
        <label>New date and time <input type="datetime-local" name="starts_at" required value="<?= e(local_dt($s['starts_at'], 'Y-m-d\TH:i')) ?>"></label>
        <button class="btn btn-sm" type="submit">Save new time</button>
        <p class="form-error" role="alert"></p>
      </form>
    </details>
  <?php elseif ($s['status'] === 'disputed'): ?>
    <p class="muted">An administrator is reviewing this session.</p>
  <?php elseif ($s['status'] === 'completed'): ?>
    <?php if (empty($s['reviewed'])): ?>
      <form class="js-form mt" data-api="api/reviews-create.php">
        <input type="hidden" name="session_id" value="<?= (int)$s['id'] ?>">
        <div class="row gap">
          <label>Rate <?= e($s['partner_name']) ?>
            <select name="rating" required><option value="">Choose</option><?php for ($i = 5; $i >= 1; $i--): ?><option value="<?= $i ?>"><?= $i ?> star<?= $i > 1 ? 's' : '' ?></option><?php endfor; ?></select>
          </label>
          <label class="grow">Comment (optional)<input type="text" name="comment" maxlength="500"></label>
          <button class="btn btn-primary btn-sm" type="submit">Submit review</button>
        </div>
        <p class="form-error" role="alert"></p>
      </form>
    <?php else: ?>
      <p class="muted">You reviewed this session. Thank you.</p>
    <?php endif; ?>
  <?php endif; ?>
</article>
<?php
}
