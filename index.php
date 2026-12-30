<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/views.php';
try {
    $skills = $pdo->query("SELECT name FROM skills WHERE is_active = 1 ORDER BY name LIMIT 18")->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $ex) { header('Location: install.php'); exit; }
$u = current_user();
render_header('Teach what you know. Learn what you don\'t.', 'home');
?>
<section class="hero">
  <div class="hero-copy">
    <span class="eyebrow">Peer learning, made human</span>
    <h1>Teach what you know. <em>Learn what you don't.</em></h1>
    <p class="lead">SkillSwap pairs students who can teach each other. List your skills, see who fits, and start with a reason to talk — not a random follow request.</p>
    <div class="hero-actions">
      <?php if ($u): ?><a class="btn btn-primary" href="<?= $u['role']==='admin' ? 'admin.php' : 'dashboard.php' ?>">Go to your dashboard</a><a class="btn btn-ghost" href="discover.php">Find a partner</a>
      <?php else: ?><a class="btn btn-primary" href="register.php">Create a free account</a><a class="btn btn-ghost" href="login.php">Log in</a><?php endif; ?>
    </div>
    <div class="hero-proof"><span><strong>Explainable</strong> matches</span><span><strong>Two-way</strong> confirmation</span><span><strong>Student</strong> safety first</span></div>
  </div>
  <div class="hero-demo" aria-label="Example reciprocal match">
    <div class="demo-top"><span class="eyebrow">Example match</span><span class="match-tag reciprocal">Reciprocal fit</span></div>
    <div class="demo-people">
      <div class="demo-person"><span class="avatar avatar-md avatar-a">Y</span><div><strong>You</strong><small>teach Java</small></div></div>
      <span class="demo-arrow" aria-hidden="true">&#8644;</span>
      <div class="demo-person"><span class="avatar avatar-md avatar-b">B</span><div><strong>Bhavna</strong><small>teaches Python</small></div></div>
    </div>
    <ul class="reasons">
      <li>Bhavna teaches Python, which you want to learn.</li>
      <li>She wants Java — the skill you can teach.</li>
      <li>You are both free on Monday evening.</li>
    </ul>
    <div class="demo-foot"><span class="chip">Why this match</span><span class="muted">No mystery scores.</span></div>
  </div>
</section>

<section class="landing-section">
  <div class="section-head"><div><span class="eyebrow">The rhythm</span><h2>How a swap works</h2></div><p class="muted section-note">Small steps, clear expectations, both people in the loop.</p></div>
  <ol class="steps">
    <li><span class="step-number">01</span><strong>Build your profile</strong><p>Add the skills you can teach and the ones you want to learn.</p></li>
    <li><span class="step-number">02</span><strong>Find a partner</strong><p>Search or browse matches that explain the fit.</p></li>
    <li><span class="step-number">03</span><strong>Send a request</strong><p>Chat opens only after they accept.</p></li>
    <li><span class="step-number">04</span><strong>Learn together</strong><p>Schedule sessions, share files, track objectives.</p></li>
    <li><span class="step-number">05</span><strong>Confirm and review</strong><p>Both confirm, then leave honest feedback.</p></li>
  </ol>
</section>

<section class="landing-section skills-strip">
  <div class="section-head"><div><span class="eyebrow">Already moving</span><h2>Skills members are swapping</h2></div></div>
  <div class="chip-cloud"><?= chips($skills) ?></div>
</section>

<section class="cta-band">
  <div><span class="eyebrow">Start with what you have</span><h2>Your next study partner is one honest profile away.</h2><p>No lectures, no fake experts. Just students helping students get unstuck.</p></div>
  <div class="hero-actions"><?php if ($u): ?><a class="btn btn-primary" href="dashboard.php">Open dashboard</a><?php else: ?><a class="btn btn-primary" href="register.php">Join SkillSwap</a><a class="btn btn-ghost" href="login.php">I have an account</a><?php endif; ?></div>
</section>
<?php render_footer(); ?>
