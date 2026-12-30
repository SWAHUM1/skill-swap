<?php
// Lightweight health check endpoint used by Render (and uptime monitors).
// Returns 200 "ok" when PHP can reach MySQL and the schema is loaded.
require __DIR__ . '/config.php';
header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store');

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 5]
    );
    $pdo->query('SELECT 1 FROM users LIMIT 1');
    echo "ok\n";
} catch (Throwable $ex) {
    http_response_code(503);
    echo "database unavailable\n";
}
