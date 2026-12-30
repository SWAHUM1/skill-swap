<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/views.php';
$me = require_login();
if ($me['role'] === 'admin') { header('Location: admin.php'); exit; }
$catalog = $pdo->query('SELECT id, name FROM skills WHERE is_active = 1 ORDER BY name')->fetchAll();
$cats = $pdo->query('SELECT DISTINCT category FROM skills WHERE is_active = 1 ORDER BY category')->fetchAll(PDO::FETCH_COLUMN);
render_header('Discover', 'discover');
?>
<section class="page-head">
  <div><span class="eyebrow">Find your people</span><h1>Find a learning partner</h1><p>With no filters you see people whose skills fit yours. Pick a skill to search for anyone who teaches it.</p></div>
  <a class="btn btn-ghost" href="skills.php">Tune my skills</a>
</section>
<form id="filters" class="card filter-card">
  <div class="filter-head"><span class="eyebrow">Filters</span><button class="text-link" type="reset">Clear all</button></div>
  <div class="filter-grid">
    <label>Skill <select name="skill_id"><option value="">Any skill</option><?php foreach ($catalog as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?></select></label>
    <label>Category <select name="category"><option value="">Any category</option><?php foreach ($cats as $c): ?><option><?= e($c) ?></option><?php endforeach; ?></select></label>
    <label>Teacher level <select name="level"><option value="">Any level</option><option value="beginner">Beginner</option><option value="intermediate">Intermediate</option><option value="advanced">Advanced</option></select></label>
    <button class="btn btn-primary" type="submit">Find partners</button>
  </div>
</form>
<div class="results-head"><span class="eyebrow">People who fit</span><span class="muted" id="result-count">Finding partners…</span></div>
<div id="results" class="match-grid" aria-live="polite"></div>
<p class="load-more-row"><button class="btn btn-ghost" id="load-more" hidden>Load more partners</button></p>
<?php render_footer(['assets/js/discover.js']); ?>
