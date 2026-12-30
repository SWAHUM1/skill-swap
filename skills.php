<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/services.php';
require __DIR__ . '/includes/views.php';
$me = require_login();
if ($me['role'] === 'admin') { header('Location: admin.php'); exit; }
$uid = (int)$me['id'];
$sets = skill_sets($pdo, [$uid])[$uid] ?? [];
$catalog = $pdo->query('SELECT id, name, category FROM skills WHERE is_active = 1 ORDER BY name')->fetchAll();
render_header('My skills', 'skills');

function skill_block(string $type, string $title, array $items, array $catalog): void { ?>
<section class="card">
  <h2><?= e($title) ?></h2>
  <?php if (!$items): ?><div class="empty">Nothing here yet. Add your first skill below.</div><?php endif; ?>
  <p>
  <?php foreach ($items as $it): ?>
    <span class="chip <?= $type === 'learn' ? 'learn' : '' ?>"><?= e($it['name']) ?> <small>(<?= e($it['proficiency_level']) ?>)</small>
      <button type="button" class="js-act" aria-label="Remove <?= e($it['name']) ?>" data-api="api/user-skills-save.php"
        data-params='<?= e(json_encode(['action' => 'remove', 'skill_id' => (int)$it['skill_id'], 'skill_type' => $type])) ?>'>&times;</button></span>
  <?php endforeach; ?>
  </p>
  <form class="js-form" data-api="api/user-skills-save.php">
    <input type="hidden" name="skill_type" value="<?= e($type) ?>">
    <label>Search the skill catalogue <input type="search" class="js-skill-search" data-target="sel-<?= e($type) ?>" placeholder="Type e.g. Java"></label>
    <div class="form-inline">
      <label class="grow">Skill <select name="skill_id" id="sel-<?= e($type) ?>" required>
        <?php foreach ($catalog as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['name']) ?> (<?= e($c['category']) ?>)</option><?php endforeach; ?></select></label>
      <label><?= $type === 'teach' ? 'Your level' : 'Your current level' ?> <select name="proficiency_level"><option value="beginner">Beginner</option><option value="intermediate">Intermediate</option><option value="advanced">Advanced</option></select></label>
      <button class="btn btn-primary" type="submit">Add skill</button>
    </div>
    <p class="form-error" role="alert"></p>
  </form>
</section>
<?php } ?>
<h1 style="font-size:2rem">My skills</h1>
<p class="muted">A reciprocal match is strongest when you can teach what the other person wants and they can teach what you want.</p>
<div class="grid g2">
  <?php skill_block('teach', 'I can teach', $sets['teach'] ?? [], $catalog); ?>
  <?php skill_block('learn', 'I want to learn', $sets['learn'] ?? [], $catalog); ?>
</div>
<p><a class="btn btn-primary" href="discover.php">Find partners</a></p>
<?php render_footer(); ?>
