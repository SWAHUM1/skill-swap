<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/services.php';
require __DIR__ . '/includes/views.php';
$me = require_login();
if ($me['role'] === 'admin') { header('Location: admin.php'); exit; }
$all = sessions_for_user($pdo, (int)$me['id']);
$upcoming = array_reverse(array_values(array_filter($all, fn($s) => $s['status'] === 'scheduled' || $s['status'] === 'disputed')));
$past = array_values(array_filter($all, fn($s) => $s['status'] === 'completed' || $s['status'] === 'cancelled'));
render_header('Sessions', 'sessions');
?>
<h1 style="font-size:2rem">Sessions</h1>
<p class="muted">Both of you confirm a session to complete it. After that you can review each other. Schedule new sessions inside a <a href="requests.php?tab=accepted">learning room</a>.</p>
<h2>Upcoming and in progress</h2>
<?php if (!$upcoming): ?><div class="empty">No upcoming sessions.</div><?php endif; ?>
<?php foreach ($upcoming as $s) render_session_card($s, (int)$me['id']); ?>
<h2 class="mt">Past sessions</h2>
<?php if (!$past): ?><div class="empty">Completed and cancelled sessions appear here.</div><?php endif; ?>
<?php foreach ($past as $s) render_session_card($s, (int)$me['id']); ?>
<?php render_footer(); ?>
