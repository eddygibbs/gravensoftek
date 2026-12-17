<?php
/**
 * Restore a bundle made by tools/export_bundle.php, replacing this
 * site's database and files.
 *
 *   php tools/import_bundle.php <bundle-folder> --yes
 *
 * Inside the container:
 *   docker cp bundle <app-container>:/tmp/bundle
 *   docker exec <app-container> php tools/import_bundle.php /tmp/bundle --yes
 *
 * Afterwards it applies pending migrations, checks every table's row
 * count against the manifest and, when APP_ENV=production, removes the
 * published default passwords. CLI only.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/includes/config.php';
require_once APP_ROOT . '/includes/academy/core.php';
require_once APP_ROOT . '/includes/academy/migrations.php';
require_once __DIR__ . '/lockdown_seeded_accounts.php';

$dir = rtrim($argv[1] ?? '', '/\\');
if ($dir === '' || !in_array('--yes', $argv, true)) {
    fwrite(STDERR, "Usage: php tools/import_bundle.php <bundle-folder> --yes\n");
    fwrite(STDERR, "This REPLACES the database " . DB_NAME . " and the uploaded files.\n");
    exit(1);
}
$manifest = json_decode((string) @file_get_contents($dir . '/manifest.json'), true);
if (!is_array($manifest) || !is_file($dir . '/database.sql')) {
    fwrite(STDERR, "Not a bundle folder: {$dir}\n");
    exit(1);
}
$pdo = db();
if (!$pdo) {
    fwrite(STDERR, "Cannot connect to the database " . DB_NAME . ".\n");
    exit(1);
}
$say = static function (string $line): void {
    echo $line . PHP_EOL;
};

// ---------------------------------------------------------------- database
$fh = fopen($dir . '/database.sql', 'rb');
$line = 0;
while (($sql = fgets($fh)) !== false) {
    $line++;
    $sql = rtrim($sql, "\r\n");
    if ($sql === '') {
        continue;
    }
    try {
        $pdo->exec($sql);
    } catch (PDOException $e) {
        fwrite(STDERR, "database.sql line {$line} failed: " . $e->getMessage() . "\n");
        exit(1);
    }
}
fclose($fh);
$say('Database restored from ' . ($manifest['database'] ?? '?') . ' export of ' . ($manifest['created'] ?? '?'));

// ---------------------------------------------------------------- files
function bundle_restore_tree(string $from, string $to): int
{
    $copied = 0;
    if (!is_dir($from)) {
        return 0;
    }
    $owner = function_exists('posix_getpwnam') ? posix_getpwnam('www-data') : false;
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($from, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST);
    foreach ($it as $item) {
        $target = $to . DIRECTORY_SEPARATOR . substr($item->getPathname(), strlen($from) + 1);
        if ($item->isDir()) {
            @mkdir($target, 0755, true);
        } else {
            @mkdir(dirname($target), 0755, true);
            copy($item->getPathname(), $target);
            $copied++;
        }
        if ($owner) {
            @chown($target, $owner['uid']);
            @chgrp($target, $owner['gid']);
        }
    }
    return $copied;
}

$uploads = bundle_restore_tree($dir . '/uploads', UPLOAD_DIR);
$private = bundle_restore_tree($dir . '/private', STORAGE_PRIVATE);
$say("Files restored: {$uploads} upload(s), {$private} private file(s)");

// ---------------------------------------------------------------- verify
$bad = [];
foreach (($manifest['tables'] ?? []) as $table => $expected) {
    $actual = (int) $pdo->query('SELECT COUNT(*) FROM `' . str_replace('`', '', (string) $table) . '`')->fetchColumn();
    if ($actual !== (int) $expected) {
        $bad[] = "{$table}: expected {$expected}, found {$actual}";
    }
}
$wantFiles = $manifest['files'] ?? [];
if ($uploads !== (int) ($wantFiles['uploads'] ?? 0) || $private !== (int) ($wantFiles['private'] ?? 0)) {
    $bad[] = 'file count differs from the manifest';
}
if ($bad) {
    fwrite(STDERR, "VERIFY FAILED:\n  " . implode("\n  ", $bad) . "\n");
    exit(1);
}
$say('Verified ' . count($manifest['tables'] ?? []) . ' tables and all files against the manifest');

// ---------------------------------------------------------------- finish
$result = migrations_run($pdo, $say);
if ($result['error']) {
    fwrite(STDERR, 'Migration failed: ' . $result['error'] . "\n");
    exit(1);
}
if ((env_value('APP_ENV') ?? '') === 'production') {
    lockdown_seeded_accounts($pdo, $say);
}
$say('Import complete.');
