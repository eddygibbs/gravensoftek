<?php
/**
 * Container start-up: wait for MySQL, create the schema on an empty
 * database, apply pending migrations and, in production, lock any
 * seeded account that still has its published default password.
 *
 * Runs from the entrypoint on every start; each step is idempotent.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit(1);
}

const APP = '/var/www/html';
require APP . '/includes/config.php';
require_once APP . '/includes/academy/migrations.php';
require_once APP . '/tools/lockdown_seeded_accounts.php';

function init_say(string $line): void
{
    fwrite(STDOUT, "[init] {$line}\n");
}

// ---------------------------------------------------------------- wait
$dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);
$deadline = time() + (int) (env_value('DB_WAIT_SECONDS') ?? '120');
while (true) {
    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        break;
    } catch (PDOException $e) {
        if (time() >= $deadline) {
            fwrite(STDERR, '[init] database not reachable: ' . $e->getMessage() . "\n");
            exit(1);
        }
        sleep(2);
    }
}
init_say('database ' . DB_NAME . ' reachable');

// ---------------------------------------------------------------- schema
$hasSchema = (bool) $pdo->query("SHOW TABLES LIKE 'users'")->fetchColumn();
if (!$hasSchema) {
    init_say('empty database: creating the schema from database.sql');
    $sql = (string) file_get_contents(APP . '/database.sql');
    // The file creates and selects its own database; here the connection
    // is already on the right one and the app user cannot create others.
    $sql = (string) preg_replace('/CREATE DATABASE IF NOT EXISTS `gravensoft`[^;]*;/', '', $sql, 1);
    $sql = str_replace('USE `gravensoft`;', '', $sql);
    $pdo->exec($sql);
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    if (!(int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn()) {
        fwrite(STDERR, "[init] schema import did not create the admin account\n");
        exit(1);
    }
}

// ---------------------------------------------------------------- migrate
$result = migrations_run($pdo, 'init_say');
if ($result['error']) {
    fwrite(STDERR, '[init] migration failed: ' . $result['error'] . "\n");
    exit(1);
}
init_say($result['applied'] ? count($result['applied']) . ' migration(s) applied' : 'migrations up to date');

// ---------------------------------------------------------------- lock down
if ((env_value('APP_ENV') ?? 'production') === 'production') {
    lockdown_seeded_accounts($pdo, 'init_say');
}

init_say('ready');
