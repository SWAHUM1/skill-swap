<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/views.php';
render_header('Privacy notice');
?>
<div class="card">
  <h1 style="font-size:1.8rem">Privacy notice</h1>
  <h3>What other members can see</h3>
  <p>Your name, bio, college, branch, learning level, preferred mode, the skills you list, your average rating, review comments and completed-session count are visible to other signed-in members.</p>
  <h3>What stays private</h3>
  <p>Your email address, chat messages, shared files, meeting links, meeting places and availability times are visible only to you and (where relevant) your exchange partner. Administrators can view reports and account status to keep the community safe.</p>
  <h3>Credits and reputation</h3>
  <p>Credits are internal points with no cash value. Ratings and badges are peer feedback, not verified qualifications.</p>
  <h3>Your control</h3>
  <p>You can edit your profile and skills at any time and report members or content from their profile page.</p>
</div>
<?php render_footer(); ?>
