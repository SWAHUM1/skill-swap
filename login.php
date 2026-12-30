<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/views.php';
if (current_user()) { header('Location: dashboard.php'); exit; }
render_header('Log in', 'login');
?>
<div class="auth-layout">
  <section class="auth-intro">
    <span class="eyebrow">Peer learning, made human</span>
    <h1>Pick up a swap, or start a new one.</h1>
    <p>Sign in to see who fits your skills, continue a learning room, or reply to a request that is waiting for you.</p>
    <ul class="auth-points">
      <li>Matches come with reasons, not mystery scores.</li>
      <li>Chat opens only after both people agree.</li>
      <li>Every session is confirmed by both learners.</li>
    </ul>
    <div class="auth-quote"><span class="avatar avatar-md avatar-a">S</span><div><strong>Teach what you know.</strong><small>Learn what you don't.</small></div></div>
  </section>
  <div class="auth card">
    <span class="eyebrow">Welcome back</span>
    <h2>Log in to SkillSwap</h2>
    <form class="js-form" data-api="api/login.php">
      <label>Email <input type="email" name="email" required autocomplete="email" placeholder="you@college.edu"></label>
      <div class="pw-row"><label>Password <input type="password" id="pw" name="password" required autocomplete="current-password" placeholder="Your password"></label>
        <button class="btn btn-sm js-toggle-pw" type="button" data-target="pw">Show</button></div>
      <p class="form-error" role="alert"></p>
      <button class="btn btn-primary" type="submit">Log in</button>
      <p class="muted">New here? <a href="register.php">Create an account</a></p>
    </form>
    <div class="demo-note"><strong>Demo accounts</strong><span>aarav@skillswap.test or bhavna@skillswap.test &middot; password <code>Password@123</code></span></div>
  </div>
</div>
<?php render_footer(); ?>
