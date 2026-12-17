<?php
/**
 * Versioned database migrations.
 *
 * Each file in /migrations is named NNN_description.php and returns a
 * closure `static function (PDO $pdo): void`. Applied versions are
 * recorded in `schema_migrations`, so a migration runs exactly once per
 * database. Run them from the command line:
 *
 *     php migrations/migrate.php
 *
 * or from Admin → Academy → System, which calls the same runner.
 */

declare(strict_types=1);

const MIGRATIONS_DIR = APP_ROOT . DIRECTORY_SEPARATOR . 'migrations';

/** @return array<string,string> version => absolute path, sorted. */
function migration_files(): array
{
    $files = glob(MIGRATIONS_DIR . DIRECTORY_SEPARATOR . '[0-9][0-9][0-9]_*.php') ?: [];
    $out = [];
    foreach ($files as $path) {
        $out[basename($path, '.php')] = $path;
    }
    ksort($out, SORT_STRING);
    return $out;
}

function migrations_ensure_table(PDO $pdo): void
{
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS `schema_migrations` (
            `version`    VARCHAR(120) NOT NULL,
            `applied_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`version`)
         ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );
}

/** @return list<string> versions already applied. */
function migrations_applied(PDO $pdo): array
{
    migrations_ensure_table($pdo);
    return $pdo->query('SELECT version FROM schema_migrations ORDER BY version')->fetchAll(PDO::FETCH_COLUMN) ?: [];
}

/** @return list<string> versions not yet applied. */
function migrations_pending(PDO $pdo): array
{
    $applied = array_flip(migrations_applied($pdo));
    return array_values(array_filter(array_keys(migration_files()), static fn(string $v): bool => !isset($applied[$v])));
}

/**
 * Apply every pending migration in order.
 *
 * A MySQL advisory lock stops two requests from migrating at once. The
 * run stops at the first failure so later migrations never build on a
 * half-applied one.
 *
 * @return array{applied: list<string>, error: ?string}
 */
function migrations_run(PDO $pdo, ?callable $log = null): array
{
    $log ??= static function (string $line): void {};
    $applied = [];

    $lockName = 'gs_migrate_' . DB_NAME;
    $got = (int) $pdo->query('SELECT GET_LOCK(' . $pdo->quote($lockName) . ', 10)')->fetchColumn();
    if ($got !== 1) {
        return ['applied' => [], 'error' => 'Another migration is already running. Try again in a moment.'];
    }

    try {
        $files = migration_files();
        foreach (migrations_pending($pdo) as $version) {
            $log("→ {$version}");
            $migration = require $files[$version];
            if (!$migration instanceof Closure) {
                return ['applied' => $applied, 'error' => "{$version} does not return a closure."];
            }
            try {
                $migration($pdo);
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log("Migration {$version} failed: " . $e->getMessage());
                return ['applied' => $applied, 'error' => "{$version} failed: " . $e->getMessage()];
            }
            $stmt = $pdo->prepare('INSERT INTO schema_migrations (version) VALUES (?)');
            $stmt->execute([$version]);
            $applied[] = $version;
            $log("  done");
        }
    } finally {
        $pdo->query('SELECT RELEASE_LOCK(' . $pdo->quote($lockName) . ')');
    }

    return ['applied' => $applied, 'error' => null];
}

/** Run a multi-statement SQL string split on semicolons at line ends. */
function migrations_exec_sql(PDO $pdo, string $sql): void
{
    $statements = preg_split('/;\s*(?:\r?\n|$)/', $sql) ?: [];
    foreach ($statements as $statement) {
        $statement = trim($statement);
        if ($statement === '' || str_starts_with($statement, '--')) {
            // Strip a leading comment block but keep any statement after it.
            $statement = trim((string) preg_replace('/^(--[^\n]*\n)+/', '', $statement . "\n"));
            if ($statement === '') {
                continue;
            }
        }
        $pdo->exec($statement);
    }
}
