<?php
declare(strict_types=1);

// Boot-time database bootstrap for container deployments (Docker on Render).
// Runs from the CLI only: creates the application database and user, then loads
// database/schema.sql + database/seed.sql the first time the database is empty.

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Forbidden\n");
}

require __DIR__ . '/../config.php';

function init_out(string $msg): void
{
    echo '[init-db] ' . $msg . PHP_EOL;
}

$socket = getenv('MYSQL_SOCKET') ?: '/run/mysqld/mysqld.sock';

try {
    // The entrypoint runs as root, so MariaDB's unix_socket auth lets us in.
    $root = new PDO('mysql:unix_socket=' . $socket . ';charset=utf8mb4', 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => true,
    ]);
} catch (Throwable $e) {
    fwrite(STDERR, '[init-db] Cannot connect to MariaDB as root: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

$dbName = str_replace('`', '', DB_NAME);
$dbUser = DB_USER;
$dbPass = DB_PASS;

try {
    $root->exec('CREATE DATABASE IF NOT EXISTS `' . $dbName . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');

    // Application user for the PHP app (connects over TCP to 127.0.0.1).
    foreach (['127.0.0.1', 'localhost'] as $host) {
        $root->exec(
            'CREATE USER IF NOT EXISTS ' . $root->quote($dbUser) . '@' . $root->quote($host) .
            ' IDENTIFIED BY ' . $root->quote($dbPass)
        );
        $root->exec(
            'GRANT ALL PRIVILEGES ON `' . $dbName . '`.* TO ' . $root->quote($dbUser) . '@' . $root->quote($host)
        );
    }
    $root->exec('FLUSH PRIVILEGES');

    $root->exec('USE `' . $dbName . '`');
    $tableCount = (int)$root->query(
        'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = ' . $root->quote($dbName)
    )->fetchColumn();

    if ($tableCount === 0) {
        init_out('Empty database detected - loading schema and demo data');

        $schema = file_get_contents(__DIR__ . '/../database/schema.sql');
        $schema = str_replace(
            ['CREATE DATABASE IF NOT EXISTS skillswap', 'USE skillswap;'],
            ['CREATE DATABASE IF NOT EXISTS `' . $dbName . '`', 'USE `' . $dbName . '`;'],
            $schema
        );
        $root->exec($schema);

        $seed = file_get_contents(__DIR__ . '/../database/seed.sql');
        $seed = str_replace('USE skillswap;', 'USE `' . $dbName . '`;', $seed);
        $seed = str_replace('{{HASH}}', password_hash('Password@123', PASSWORD_DEFAULT), $seed);
        $root->exec($seed);

        init_out('Demo data loaded (12 demo students + admin, password Password@123)');
    } else {
        init_out('Existing database found (' . $tableCount . ' tables) - keeping current data');
    }

    $lock = __DIR__ . '/../storage/installed.lock';
    if (!file_exists($lock)) {
        @file_put_contents($lock, date('c'));
    }
} catch (Throwable $e) {
    fwrite(STDERR, '[init-db] Database bootstrap failed: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

init_out('Database ready: ' . $dbName . ' on ' . DB_HOST . ':' . DB_PORT);
