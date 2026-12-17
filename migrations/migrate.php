<?php
/**
 * Command-line migration runner.
 *
 *   php migrations/migrate.php            apply pending migrations
 *   php migrations/migrate.php --status   list applied / pending
 *
 * Set GS_TEST_DB=<name> to target the test database instead.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/includes/config.php';
require_once APP_ROOT . '/includes/academy/migrations.php';

$pdo = db();
if (!$pdo) {
    fwrite(STDERR, "Cannot connect to database " . DB_NAME . ". Is MySQL running?\n");
    exit(1);
}

if (in_array('--status', $argv, true)) {
    $applied = migrations_applied($pdo);
    foreach (array_keys(migration_files()) as $v) {
        echo (in_array($v, $applied, true) ? '[x] ' : '[ ] ') . $v . PHP_EOL;
    }
    exit(0);
}

echo 'Database: ' . DB_NAME . PHP_EOL;
$result = migrations_run($pdo, static function (string $line): void {
    echo $line . PHP_EOL;
});

if ($result['error']) {
    fwrite(STDERR, 'ERROR: ' . $result['error'] . PHP_EOL);
    exit(1);
}
echo $result['applied'] ? count($result['applied']) . " migration(s) applied.\n" : "Nothing to migrate.\n";
