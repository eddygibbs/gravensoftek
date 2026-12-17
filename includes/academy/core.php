<?php
/**
 * Academy core helpers: clock, money, settings, rate limiting, audit log,
 * safe redirects and the private storage abstraction.
 */

declare(strict_types=1);

// ---------------------------------------------------------------------
// Clock — one source of "now" so tests can travel in time.
// ---------------------------------------------------------------------

function academy_now(?DateTimeImmutable $set = null, bool $reset = false): DateTimeImmutable
{
    static $fixed = null;
    if ($reset) {
        $fixed = null;
    }
    if ($set !== null) {
        $fixed = $set;
    }
    return $fixed ?? new DateTimeImmutable('now');
}

function now_sql(): string
{
    return academy_now()->format('Y-m-d H:i:s');
}

function today_sql(): string
{
    return academy_now()->format('Y-m-d');
}

// ---------------------------------------------------------------------
// Money and settings
// ---------------------------------------------------------------------

function academy_setting(string $key, string $default = ''): string
{
    return setting($key, $default);
}

/** "UGX 850,000" — whole shillings, never decimals. */
function ugx(int $amount, bool $withCode = true): string
{
    $code = academy_setting('academy_currency', 'UGX');
    return ($withCode ? $code . ' ' : '') . number_format($amount);
}

/** Compact form used on cards: "850K", "1.2M". */
function ugx_short(int $amount): string
{
    if ($amount >= 1_000_000) {
        $m = $amount / 1_000_000;
        return rtrim(rtrim(number_format($m, 1), '0'), '.') . 'M';
    }
    if ($amount >= 1_000) {
        return number_format($amount / 1_000) . 'K';
    }
    return (string) $amount;
}

function plural(int $n, string $one, ?string $many = null): string
{
    return $n . ' ' . ($n === 1 ? $one : ($many ?? $one . 's'));
}

// ---------------------------------------------------------------------
// Request helpers
// ---------------------------------------------------------------------

function client_ip(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
}

function random_token(int $bytes = 32): string
{
    return bin2hex(random_bytes($bytes));
}

/**
 * Accept only same-site relative paths for post-login redirects. Anything
 * with a scheme, a protocol-relative prefix, a backslash or control
 * characters falls back to the default.
 */
function safe_redirect_target(?string $target, string $default): string
{
    $target = (string) $target;
    if ($target === '' || strlen($target) > 300) {
        return $default;
    }
    // Same-site relative paths only, with or without ".php" (clean URLs).
    if (preg_match('#^[a-z0-9_\-/]+(\.php)?(\?[a-z0-9_\-=&%.]*)?$#i', $target) !== 1) {
        return $default;
    }
    if (str_contains($target, '..') || str_starts_with($target, '/') || str_contains($target, '//')) {
        return $default;
    }
    return $target;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function get_int(string $key, int $default = 0): int
{
    $v = $_GET[$key] ?? null;
    return is_scalar($v) && preg_match('/^\d{1,10}$/', (string) $v) ? (int) $v : $default;
}

/** Pagination numbers for a listing. */
function academy_paginate(int $total, int $perPage, int $page): array
{
    $pages = max(1, (int) ceil($total / max(1, $perPage)));
    $page  = max(1, min($page, $pages));
    return ['page' => $page, 'pages' => $pages, 'per' => $perPage, 'offset' => ($page - 1) * $perPage, 'total' => $total];
}

// ---------------------------------------------------------------------
// Transactions
// ---------------------------------------------------------------------

/**
 * Run $fn inside a transaction. Nested calls join the outer transaction.
 * Exceptions roll back and are re-thrown.
 */
function db_tx(callable $fn): mixed
{
    $pdo = db();
    if (!$pdo) {
        throw new RuntimeException('Database unavailable.');
    }
    if ($pdo->inTransaction()) {
        return $fn($pdo);
    }
    $pdo->beginTransaction();
    try {
        $result = $fn($pdo);
        $pdo->commit();
        return $result;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/** Prepared write that throws (used inside transactions). */
function db_exec(string $sql, array $params = []): int
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->rowCount();
}

/** Build "?, ?, ?" for an IN() list. */
function in_list(array $values): string
{
    return implode(',', array_fill(0, max(1, count($values)), '?'));
}

// ---------------------------------------------------------------------
// Rate limiting (database-backed, fixed window)
// ---------------------------------------------------------------------

/**
 * Count one hit against $bucket. Returns false once more than $max hits
 * have been recorded inside the window, and keeps returning false until
 * the window resets.
 */
function rate_limit_hit(string $bucket, int $max, int $windowSeconds): bool
{
    $key = substr(hash('sha256', $bucket), 0, 64);
    $now = now_sql();
    $reset = academy_now()->modify("+{$windowSeconds} seconds")->format('Y-m-d H:i:s');

    db_run(
        'INSERT INTO rate_limits (bucket, hits, reset_at) VALUES (?, 1, ?)
         ON DUPLICATE KEY UPDATE
            hits = IF(reset_at <= ?, 1, hits + 1),
            reset_at = IF(reset_at <= ?, ?, reset_at)',
        [$key, $reset, $now, $now, $reset]
    );
    $hits = (int) db_value('SELECT hits FROM rate_limits WHERE bucket = ?', [$key], 0);
    return $hits <= $max;
}

/** True when the bucket is currently over its limit (without adding a hit). */
function rate_limited(string $bucket, int $max): bool
{
    $key = substr(hash('sha256', $bucket), 0, 64);
    $row = db_one('SELECT hits, reset_at FROM rate_limits WHERE bucket = ?', [$key]);
    return $row !== null && $row['reset_at'] > now_sql() && (int) $row['hits'] >= $max;
}

function rate_limit_clear(string $bucket): void
{
    db_run('DELETE FROM rate_limits WHERE bucket = ?', [substr(hash('sha256', $bucket), 0, 64)]);
}

// ---------------------------------------------------------------------
// Audit log
// ---------------------------------------------------------------------

function audit(string $actorType, ?int $actorId, ?string $actorName, string $action, ?string $targetType = null, ?int $targetId = null, string $details = ''): void
{
    db_run(
        'INSERT INTO audit_log (actor_type, actor_id, actor_name, action, target_type, target_id, details, ip_address)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
        [$actorType, $actorId, $actorName ? mb_substr($actorName, 0, 120) : null, $action, $targetType, $targetId, mb_substr($details, 0, 1000), PHP_SAPI === 'cli' ? 'cli' : client_ip()]
    );
}

// ---------------------------------------------------------------------
// Private storage
//
// Submissions, payment proofs and lesson downloads live outside the
// public uploads folder, in storage/private (deny-all). Files are named
// by random key and only ever served through learn/download.php after
// an authorisation check. Swapping this for object storage means
// re-implementing the four storage_* functions below.
// ---------------------------------------------------------------------

const STORAGE_PRIVATE = APP_ROOT . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'private';

/** Allowed private file types: detected MIME => extension. */
function storage_types(string $profile): array
{
    $images = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    return match ($profile) {
        'proof'      => $images + ['application/pdf' => 'pdf'],
        'submission' => $images + ['application/pdf' => 'pdf', 'application/zip' => 'zip', 'text/plain' => 'txt'],
        'resource'   => $images + ['application/pdf' => 'pdf', 'application/zip' => 'zip', 'text/plain' => 'txt', 'text/csv' => 'csv'],
        'video'      => ['video/mp4' => 'mp4', 'video/webm' => 'webm'],
        default      => $images,
    };
}

function storage_max_bytes(string $profile): int
{
    return match ($profile) {
        'proof'      => 5 * 1024 * 1024,
        'submission' => 15 * 1024 * 1024,
        'resource'   => 25 * 1024 * 1024,
        'video'      => 300 * 1024 * 1024,
        default      => 5 * 1024 * 1024,
    };
}

/**
 * Validate and store an uploaded file by its *content*.
 *
 * @return array{key: ?string, name: ?string, size: int, error: ?string}
 */
function storage_put_upload(string $field, string $profile): array
{
    $none = ['key' => null, 'name' => null, 'size' => 0, 'error' => null];
    $file = $_FILES[$field] ?? null;
    if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return $none;
    }
    if (!is_int($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        return ['error' => 'The file could not be uploaded. Please try again.'] + $none;
    }
    $tmp = (string) $file['tmp_name'];
    if (!is_uploaded_file($tmp) && !(PHP_SAPI === 'cli' && defined('GS_TESTING') && is_file($tmp))) {
        return ['error' => 'Upload validation failed.'] + $none;
    }
    return storage_put_file($tmp, (string) ($file['name'] ?? 'file'), $profile, true);
}

/** Shared validator for uploads and server-side imports. */
function storage_put_file(string $tmp, string $originalName, string $profile, bool $move): array
{
    $none = ['key' => null, 'name' => null, 'size' => 0, 'error' => null];
    $size = (int) @filesize($tmp);
    $max = storage_max_bytes($profile);
    if ($size <= 0) {
        return ['error' => 'The file is empty.'] + $none;
    }
    if ($size > $max) {
        return ['error' => 'The file is larger than ' . (int) ($max / 1048576) . ' MB.'] + $none;
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string) $finfo->file($tmp);
    $types = storage_types($profile);
    if (!isset($types[$mime])) {
        return ['error' => 'That file type is not accepted. Allowed: ' . strtoupper(implode(', ', array_unique($types))) . '.'] + $none;
    }
    $ext = $types[$mime];

    // Images must parse as images; PDFs must start with the PDF magic.
    if (str_starts_with($mime, 'image/') && @getimagesize($tmp) === false) {
        return ['error' => 'That image could not be read.'] + $none;
    }
    if ($mime === 'application/pdf') {
        $head = (string) file_get_contents($tmp, false, null, 0, 5);
        if ($head !== '%PDF-') {
            return ['error' => 'That PDF could not be read.'] + $none;
        }
    }
    // Refuse anything carrying embedded PHP (polyglot image/script files).
    $sample = (string) file_get_contents($tmp, false, null, 0, min($size, 2 * 1024 * 1024));
    if (preg_match('/<\?(php|=)/i', $sample) === 1) {
        return ['error' => 'That file contains content that is not allowed.'] + $none;
    }

    $sub = date('Y/m');
    $dir = STORAGE_PRIVATE . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $sub);
    if (!is_dir($dir) && !@mkdir($dir, 0770, true) && !is_dir($dir)) {
        return ['error' => 'Storage is not writable.'] + $none;
    }
    $key = $sub . '/' . random_token(16) . '.' . $ext;
    $target = STORAGE_PRIVATE . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $key);
    $ok = $move && is_uploaded_file($tmp) ? @move_uploaded_file($tmp, $target) : @copy($tmp, $target);
    if (!$ok) {
        return ['error' => 'The file could not be saved.'] + $none;
    }
    @chmod($target, 0640);

    $name = storage_clean_name($originalName, $ext);
    return ['key' => $key, 'name' => $name, 'size' => $size, 'error' => null];
}

/** A display/download name stripped of paths and odd characters. */
function storage_clean_name(string $name, string $ext): string
{
    $base = pathinfo(basename(str_replace('\\', '/', $name)), PATHINFO_FILENAME);
    $base = trim((string) preg_replace('/[^A-Za-z0-9 _\-.()]+/', '', $base));
    $base = $base !== '' ? mb_substr($base, 0, 80) : 'file';
    return $base . '.' . $ext;
}

/** Absolute path for a key, or null if the key is malformed or missing. */
function storage_path(?string $key): ?string
{
    if (!$key || preg_match('#^\d{4}/\d{2}/[a-f0-9]{32}\.[a-z0-9]{2,4}$#', $key) !== 1) {
        return null;
    }
    $path = STORAGE_PRIVATE . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $key);
    return is_file($path) ? $path : null;
}

function storage_delete(?string $key): void
{
    $path = storage_path($key);
    if ($path) {
        @unlink($path);
    }
}

/** Stream a stored file to the browser and stop. */
function storage_stream(string $key, string $downloadName, bool $inline = false): never
{
    $path = storage_path($key);
    if (!$path) {
        http_response_code(404);
        exit('File not found.');
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string) $finfo->file($path);
    $safeInline = $inline && in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'], true);

    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Content-Type: ' . $mime);
    header('Content-Length: ' . filesize($path));
    header('X-Content-Type-Options: nosniff');
    header("Content-Security-Policy: default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox");
    header('Cache-Control: private, no-store');
    $ascii = preg_replace('/[^A-Za-z0-9 _\-.()]/', '_', $downloadName);
    header('Content-Disposition: ' . ($safeInline ? 'inline' : 'attachment') . '; filename="' . $ascii . '"; filename*=UTF-8\'\'' . rawurlencode($downloadName));
    readfile($path);
    exit;
}

/** Human file size. */
function human_bytes(int $bytes): string
{
    if ($bytes >= 1048576) {
        return round($bytes / 1048576, 1) . ' MB';
    }
    if ($bytes >= 1024) {
        return round($bytes / 1024) . ' KB';
    }
    return $bytes . ' B';
}

/** Split a textarea into non-empty lines (commas are kept inside items). */
function lines_list(?string $value): array
{
    $parts = preg_split('/\R+/', (string) $value) ?: [];
    return array_values(array_filter(array_map('trim', $parts), static fn(string $v): bool => $v !== ''));
}
