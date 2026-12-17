<?php
/**
 * Pack this site's content for a move to another server.
 *
 *   php tools/export_bundle.php <output-folder>
 *
 * Writes <output-folder>/database.sql (one statement per line), the
 * uploads and private files, and manifest.json with a row count per
 * table so the import can prove nothing was lost. Restore it with
 * tools/import_bundle.php. CLI only.
 *
 * The bundle holds learner data and the certificate signing key: keep it
 * private and delete it once the move is done.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/includes/config.php';
require_once APP_ROOT . '/includes/academy/core.php';

$out = $argv[1] ?? '';
if ($out === '') {
    fwrite(STDERR, "Usage: php tools/export_bundle.php <output-folder>\n");
    exit(1);
}
if (is_dir($out) && (glob($out . '/*') ?: []) !== []) {
    fwrite(STDERR, "Refusing to write into a non-empty folder: {$out}\n");
    exit(1);
}
$pdo = db();
if (!$pdo) {
    fwrite(STDERR, "Cannot connect to the database " . DB_NAME . ".\n");
    exit(1);
}
@mkdir($out, 0700, true);

// ---------------------------------------------------------------- database
$tables = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN);
$fh = fopen($out . '/database.sql', 'wb');
fwrite($fh, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\n");
$counts = [];
foreach ($tables as $table) {
    $create = (string) $pdo->query("SHOW CREATE TABLE `{$table}`")->fetchColumn(1);
    fwrite($fh, "DROP TABLE IF EXISTS `{$table}`;\n");
    fwrite($fh, str_replace(["\r", "\n"], ' ', $create) . ";\n");

    $binary = [];
    foreach ($pdo->query("SHOW COLUMNS FROM `{$table}`")->fetchAll() as $col) {
        $binary[$col['Field']] = (bool) preg_match('/blob|binary/i', (string) $col['Type']);
    }

    $n = 0;
    $batch = [];
    $stmt = $pdo->query("SELECT * FROM `{$table}`");
    $flush = static function () use (&$batch, $fh, $table): void {
        if ($batch) {
            fwrite($fh, "INSERT INTO `{$table}` VALUES " . implode(',', $batch) . ";\n");
            $batch = [];
        }
    };
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $values = [];
        foreach ($row as $field => $value) {
            if ($value === null) {
                $values[] = 'NULL';
            } elseif ($binary[$field]) {
                $values[] = $value === '' ? "''" : '0x' . bin2hex((string) $value);
            } else {
                // quote() escapes newlines, so each statement stays on one line.
                $values[] = $pdo->quote((string) $value);
            }
        }
        $batch[] = '(' . implode(',', $values) . ')';
        $n++;
        if (count($batch) >= 200) {
            $flush();
        }
    }
    $flush();
    $counts[$table] = $n;
}
fwrite($fh, "SET FOREIGN_KEY_CHECKS = 1;\n");
fclose($fh);

// ---------------------------------------------------------------- files
function bundle_copy_tree(string $from, string $to, array $skip): int
{
    $copied = 0;
    if (!is_dir($from)) {
        return 0;
    }
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($from, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST);
    foreach ($it as $item) {
        $rel = str_replace('\\', '/', substr($item->getPathname(), strlen($from) + 1));
        if (in_array($rel, $skip, true)) {
            continue;
        }
        $target = $to . '/' . $rel;
        if ($item->isDir()) {
            @mkdir($target, 0700, true);
        } else {
            @mkdir(dirname($target), 0700, true);
            copy($item->getPathname(), $target);
            $copied++;
        }
    }
    return $copied;
}

$uploads = bundle_copy_tree(UPLOAD_DIR, $out . '/uploads', ['.htaccess', 'index.html']);
$private = bundle_copy_tree(STORAGE_PRIVATE, $out . '/private', ['.gitkeep', '.htaccess']);

file_put_contents($out . '/manifest.json', json_encode([
    'created'  => date('c'),
    'database' => DB_NAME,
    'tables'   => $counts,
    'files'    => ['uploads' => $uploads, 'private' => $private],
], JSON_PRETTY_PRINT) . "\n");

echo 'Exported ' . count($counts) . ' tables (' . array_sum($counts) . " rows), {$uploads} upload(s) and {$private} private file(s) to {$out}\n";
