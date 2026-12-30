<?php
require_once __DIR__ . '/../config.php';
date_default_timezone_set('UTC');

if (session_status() === PHP_SESSION_NONE) {
    session_name('skillswap_sid');
    session_set_cookie_params([
        'lifetime' => 0, 'path' => '/', 'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'),
    ]);
    session_start();
}

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER, DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
    $pdo->exec("SET time_zone = '+00:00'");
} catch (PDOException $ex) {
    http_response_code(500);
    exit('Database connection failed. Check config.php, start MySQL, then open install.php once.');
}

// ---------- output / security helpers ----------
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_valid(): bool {
    $t = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    return is_string($t) && $t !== '' && hash_equals($_SESSION['csrf'] ?? '', $t);
}

function json_ok($data = [], int $code = 200) {
    http_response_code($code);
    echo json_encode(['success' => true, 'data' => $data], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
function json_fail(string $msg, int $code = 400) {
    http_response_code($code);
    echo json_encode(['success' => false, 'error' => $msg], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function current_user(): ?array {
    global $pdo;
    static $u = false;
    if ($u !== false) return $u;
    $u = null;
    if (!empty($_SESSION['uid'])) {
        $s = $pdo->prepare("SELECT id, name, email, role, status FROM users WHERE id = ? AND status = 'active'");
        $s->execute([$_SESSION['uid']]);
        $u = $s->fetch() ?: null;
        if (!$u) unset($_SESSION['uid']);
    }
    return $u;
}
function require_login(): array {
    $u = current_user();
    if (!$u) { header('Location: login.php'); exit; }
    return $u;
}
function require_admin(): array {
    $u = require_login();
    if ($u['role'] !== 'admin') { http_response_code(403); exit('403 - Administrators only.'); }
    return $u;
}

/** Start an API endpoint: JSON headers, method check, CSRF check (POST), login check. */
function api(bool $post = true, bool $needLogin = true): ?array {
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if ($post) {
        if ($method !== 'POST') json_fail('POST required.', 405);
        if (!csrf_valid()) json_fail('Your session token expired. Refresh the page and try again.', 419);
    } elseif ($method !== 'GET') {
        json_fail('GET required.', 405);
    }
    $u = current_user();
    if ($needLogin && !$u) json_fail('Please log in first.', 401);
    return $u;
}
function api_admin(): array {
    $u = api();
    if ($u['role'] !== 'admin') json_fail('Administrators only.', 403);
    return $u;
}

// ---------- time helpers (DB = UTC, display = APP_TIMEZONE) ----------
function local_dt(?string $utc, string $fmt = 'D, d M Y, h:i A'): string {
    if (!$utc) return '';
    $d = new DateTime($utc, new DateTimeZone('UTC'));
    $d->setTimezone(new DateTimeZone(APP_TIMEZONE));
    return $d->format($fmt);
}
function local_to_utc(string $local): ?string {
    $d = DateTime::createFromFormat('Y-m-d\TH:i', $local, new DateTimeZone(APP_TIMEZONE));
    if (!$d) return null;
    $d->setTimezone(new DateTimeZone('UTC'));
    return $d->format('Y-m-d H:i:s');
}

// ---------- small domain helpers ----------
function notify(int $uid, string $type, string $title, string $body = '', string $url = ''): void {
    global $pdo;
    $pdo->prepare('INSERT INTO notifications (user_id, type, title, body, related_url) VALUES (?,?,?,?,?)')
        ->execute([$uid, $type, mb_substr($title, 0, 150), mb_substr($body, 0, 500), mb_substr($url, 0, 250)]);
}
function credit_balance(int $uid): int {
    global $pdo;
    $s = $pdo->prepare('SELECT COALESCE(SUM(amount),0) FROM credit_transactions WHERE user_id = ?');
    $s->execute([$uid]);
    return (int)$s->fetchColumn();
}
function unread_notifications(int $uid): int {
    global $pdo;
    $s = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
    $s->execute([$uid]);
    return (int)$s->fetchColumn();
}
function valid_https_url(string $url): bool {
    if (strlen($url) > 500 || !filter_var($url, FILTER_VALIDATE_URL)) return false;
    return strtolower((string)parse_url($url, PHP_URL_SCHEME)) === 'https';
}
