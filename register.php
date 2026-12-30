<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/views.php';
if (current_user()) { header('Location: dashboard.php'); exit; }
render_header('Sign up', 'register');
?>
<div class="auth-layout">
  <section class="auth-intro">
    <span class="eyebrow">Your first swap starts here</span>
    <h1>Bring a skill. Leave with another.</h1>
    <p>Create a profile that says what you can teach and what you want to learn. SkillSwap will show you the people where the exchange goes both ways.</p>
    <ul class="auth-points">
      <li>A profile that explains your learning level and availability.</li>
      <li>Discover cards with a visible match reason.</li>
      <li>Learning rooms for objectives, sessions and shared files.</li>
    </ul>
    <div class="auth-quote"><span class="avatar avatar-md avatar-b">B</span><div><strong>No lectures. No fake experts.</strong><small>Just students helping students get unstuck.</small></div></div>
  </section>
  <div class="auth card">
    <span class="eyebrow">Join SkillSwap</span>
    <h2>Create your account</h2>
    <form class="js-form" data-api="api/register.php" novalidate id="reg">
      <label>Full name <input name="name" required minlength="2" maxlength="100" autocomplete="name" placeholder="Your name"></label>
      <label>Email <input type="email" name="email" required autocomplete="email" placeholder="you@college.edu"></label>
      <div class="pw-row"><label>Password (8+ characters) <input type="password" id="pw" name="password" required minlength="8" autocomplete="new-password" placeholder="At least 8 characters"></label>
        <button class="btn btn-sm js-toggle-pw" type="button" data-target="pw">Show</button></div>
      <label>Confirm password <input type="password" id="pw2" name="password_confirm" required minlength="8" autocomplete="new-password" placeholder="Repeat your password"></label>
      <p class="form-error" role="alert"></p>
      <button class="btn btn-primary" type="submit">Sign up</button>
      <p class="muted">Already a member? <a href="login.php">Log in</a></p>
    </form>
  </div>
</div>
<script>
document.getElementById('reg').addEventListener('submit', function (e) {
  var f = e.currentTarget, err = f.querySelector('.form-error');
  if (f.password.value !== f.password_confirm.value) { e.preventDefault(); e.stopImmediatePropagation(); err.textContent = 'The two passwords do not match.'; }
}, true);
</script>
<?php render_footer(); ?>
