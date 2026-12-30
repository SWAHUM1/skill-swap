<?php
// ---- SkillSwap configuration. Edit these values to match your MySQL setup. ----
// Environment variables (DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS) override the
// defaults below, so the same code runs locally and in containers (see Dockerfile).
// XAMPP default: user "root" with an EMPTY password. MAMP default: user "root", password "root".
define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('DB_PORT') ?: '3307');          // local Homebrew MySQL used by the demo
define('DB_NAME', getenv('DB_NAME') ?: 'skillswap');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') === false ? '' : (string)getenv('DB_PASS'));

define('APP_NAME', 'SkillSwap');
define('APP_TIMEZONE', 'Asia/Kolkata');          // timezone used to DISPLAY times (database stores UTC)
define('CREDITS_PER_SESSION', 10);               // credits awarded to the teacher when both confirm
define('REQUIRE_SESSION_STARTED_FOR_CONFIRM', false); // true = can only confirm after the start time
define('UPLOAD_DIR', __DIR__ . '/storage/uploads');
define('MAX_UPLOAD_BYTES', 5 * 1024 * 1024);     // 5 MB per file
