<?php
/**
 * Health check for Docker and Coolify: 200 "ok" when PHP and the
 * database both answer, 503 otherwise. Reveals nothing else.
 */

declare(strict_types=1);

require __DIR__ . '/includes/config.php';

header('Content-Type: text/plain; charset=UTF-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');

$ok = db() !== null && (int) db_value('SELECT 1', [], 0) === 1;
http_response_code($ok ? 200 : 503);
echo $ok ? "ok\n" : "unavailable\n";
