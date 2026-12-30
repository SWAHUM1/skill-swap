<?php
// One-time installer. Open http://localhost/skillswap/install.php once, then DELETE this file.
require __DIR__ . '/config.php';
$lock = __DIR__ . '/storage/installed.lock';
$msg = ''; $ok = false;

if (file_exists($lock)) {
    $msg = 'SkillSwap is already installed. For safety, delete install.php (and storage/installed.lock only if you want to reinstall).';
} elseif (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    try {
        $pdo = new PDO('mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';charset=utf8mb4', DB_USER, DB_PASS,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => true]);
        $schema = file_get_contents(__DIR__ . '/database/schema.sql');
        $schema = str_replace(['CREATE DATABASE IF NOT EXISTS skillswap', 'USE skillswap;'], ['CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '`', 'USE `' . DB_NAME . '`;'], $schema);
        $pdo->exec('DROP DATABASE IF EXISTS `' . DB_NAME . '`');
        $pdo->exec($schema);
        if (!empty($_POST['demo'])) {
            $seed = file_get_contents(__DIR__ . '/database/seed.sql');
            $seed = str_replace('USE skillswap;', 'USE `' . DB_NAME . '`;', $seed);
            $seed = str_replace('{{HASH}}', password_hash('Password@123', PASSWORD_DEFAULT), $seed);
            $pdo->exec($seed);
        } else {
            $pdo->exec('USE `' . DB_NAME . '`');
            $pw = (string)($_POST['admin_password'] ?? '');
            if (strlen($pw) < 8) throw new Exception('Choose an admin password with at least 8 characters.');
            $pdo->prepare("INSERT INTO users (name, email, password_hash, role) VALUES ('Site Admin','admin@skillswap.test',?, 'admin')")->execute([password_hash($pw, PASSWORD_DEFAULT)]);
        }
        if (!is_dir(__DIR__ . '/storage/uploads')) mkdir(__DIR__ . '/storage/uploads', 0755, true);
        file_put_contents($lock, date('c'));
        $ok = true;
        $msg = 'Installed successfully.';
    } catch (Throwable $ex) {
        $msg = 'Install failed: ' . $ex->getMessage() . ' (check DB_* values in config.php and that MySQL is running)';
    }
}
?><!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Install SkillSwap</title><link rel="stylesheet" href="assets/css/style.css"></head><body>
<main class="wrap"><div class="auth card">
<h1 style="font-size:1.8rem">Install SkillSwap</h1>
<?php if ($msg): ?><p class="<?= $ok ? '' : 'form-error' ?>"><strong><?= htmlspecialchars($msg) ?></strong></p><?php endif; ?>
<?php if ($ok): ?>
  <p>Demo logins (password <code>Password@123</code>): admin@skillswap.test plus 12 matched students: aarav, bhavna, chitra, dev, esha, farhan, ishaan, meera, rohan, sana, kabir and tara <code>@skillswap.test</code>.</p>
  <p><a class="btn btn-primary" href="index.php">Open SkillSwap</a></p>
  <p class="muted">Now delete <code>install.php</code> from the project folder.</p>
<?php elseif (!file_exists($lock)): ?>
  <p>This creates the <code><?= htmlspecialchars(DB_NAME) ?></code> database and all tables. Any existing database with that name is replaced.</p>
  <form method="post">
    <label><input type="checkbox" name="demo" value="1" checked style="display:inline;width:auto"> Load demo data (12 students, 15 skills, 6 active exchanges, chats and Google Meet sessions)</label>
    <label>Admin password (only used if demo data is unchecked) <input type="password" name="admin_password" minlength="8"></label>
    <button class="btn btn-primary" type="submit">Create database</button>
  </form>
<?php endif; ?>
</div></main></body></html>
