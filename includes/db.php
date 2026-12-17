<?php
/**
 * PDO connection.
 *
 * db() returns a shared PDO instance, or null if the database is not
 * reachable. Callers must handle null — the public site degrades to a
 * clear setup notice rather than a stack trace.
 */

declare(strict_types=1);

function db(): ?PDO
{
    static $pdo = null;
    static $failed = false;

    if ($pdo instanceof PDO) {
        return $pdo;
    }
    if ($failed) {
        return null;
    }

    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', DB_HOST, DB_PORT, DB_NAME, DB_CHARSET);

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $e) {
        $failed = true;
        error_log('Gravensoft DB connection failed: ' . $e->getMessage());
        return null;
    }

    return $pdo;
}

/**
 * Run a prepared SELECT and return all rows. Returns [] on any failure so
 * a page never dies because one query broke.
 */
function db_all(string $sql, array $params = []): array
{
    $pdo = db();
    if (!$pdo) {
        return [];
    }
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log('Gravensoft query failed: ' . $e->getMessage() . ': ' . $sql);
        return [];
    }
}

/** Run a prepared SELECT and return the first row, or null. */
function db_one(string $sql, array $params = []): ?array
{
    $rows = db_all($sql, $params);
    return $rows[0] ?? null;
}

/** Run a prepared SELECT returning a single scalar. */
function db_value(string $sql, array $params = [], $default = null)
{
    $row = db_one($sql, $params);
    if ($row === null) {
        return $default;
    }
    return reset($row);
}

/**
 * Run INSERT/UPDATE/DELETE. Returns the number of affected rows, or false
 * on failure so admin controllers can report an honest error.
 */
function db_run(string $sql, array $params = [])
{
    $pdo = db();
    if (!$pdo) {
        return false;
    }
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount();
    } catch (PDOException $e) {
        error_log('Gravensoft write failed: ' . $e->getMessage() . ': ' . $sql);
        return false;
    }
}

/** Last inserted id, or 0. */
function db_last_id(): int
{
    $pdo = db();
    return $pdo ? (int) $pdo->lastInsertId() : 0;
}
