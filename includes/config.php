<?php
/**
 * Gravensoft Tech — configuration
 *
 * Database credentials live here and nowhere else. This file is included
 * from PHP only, never linked or served directly.
 *
 * NOTE ON PATHS: every internal link, asset reference and form action in
 * this project uses a RELATIVE path (e.g. "about.php", "assets/css/style.css").
 * Nothing is prefixed with "/", so the site works when installed inside a
 * subdirectory such as http://localhost/gravensoft/.
 */

declare(strict_types=1);

// ---------------------------------------------------------------------
// Settings source
// ---------------------------------------------------------------------
// Order of precedence, highest first:
//   1. includes/config.local.php (git-ignored, for a plain PHP host)
//   2. environment variables (Docker / Coolify), e.g. DB_PASS
//   3. the local WAMP defaults below
if (is_file(__DIR__ . '/config.local.php')) {
    require __DIR__ . '/config.local.php';
}

/** A non-empty environment variable, or null. */
function env_value(string $name): ?string
{
    $v = getenv($name);
    return is_string($v) && $v !== '' ? $v : null;
}

// ---------------------------------------------------------------------
// Database
// ---------------------------------------------------------------------
// The automated test suite (CLI only) points at a separate database.
$__test_db = PHP_SAPI === 'cli' ? env_value('GS_TEST_DB') : null;

defined('DB_HOST')    || define('DB_HOST', env_value('DB_HOST') ?? '127.0.0.1');
defined('DB_PORT')    || define('DB_PORT', env_value('DB_PORT') ?? '3306');
defined('DB_NAME')    || define('DB_NAME', $__test_db ?? env_value('DB_NAME') ?? 'gravensoft');
defined('DB_USER')    || define('DB_USER', env_value('DB_USER') ?? 'root');
defined('DB_PASS')    || define('DB_PASS', env_value('DB_PASS') ?? '');
defined('DB_CHARSET') || define('DB_CHARSET', 'utf8mb4');
unset($__test_db);

// Public address of the site, e.g. https://gravensoft.com. When set it
// overrides the "site_url" admin setting, so a copied database never
// points canonical links back at localhost.
defined('SITE_URL') || define('SITE_URL', rtrim(env_value('SITE_URL') ?? '', '/'));

// Outgoing email over SMTP. Leave SMTP_HOST empty to fall back to PHP's
// mail(), which works on WAMP-style hosts but not inside a container.
defined('SMTP_HOST')   || define('SMTP_HOST', env_value('SMTP_HOST') ?? '');
defined('SMTP_PORT')   || define('SMTP_PORT', (int) (env_value('SMTP_PORT') ?? '587'));
defined('SMTP_USER')   || define('SMTP_USER', env_value('SMTP_USER') ?? '');
defined('SMTP_PASS')   || define('SMTP_PASS', env_value('SMTP_PASS') ?? '');
defined('SMTP_SECURE') || define('SMTP_SECURE', strtolower(env_value('SMTP_SECURE') ?? 'tls'));   // tls | ssl
defined('MAIL_FROM')   || define('MAIL_FROM', env_value('MAIL_FROM') ?? '');

// ---------------------------------------------------------------------
// Filesystem
// ---------------------------------------------------------------------
define('APP_ROOT', dirname(__DIR__));
define('UPLOAD_DIR', APP_ROOT . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'uploads');
define('UPLOAD_REL', 'assets/uploads');          // relative to the site root
define('UPLOAD_MAX_BYTES', 4 * 1024 * 1024);     // 4 MB per image

// ---------------------------------------------------------------------
// Environment
// ---------------------------------------------------------------------
// Set to false on a production server so PHP notices are never printed.
// In Docker, APP_DEBUG=0 (the image default) turns it off.
defined('APP_DEBUG') || define('APP_DEBUG', !in_array(strtolower(env_value('APP_DEBUG') ?? '1'), ['0', 'false', 'off', 'no'], true));

if (APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', '0');   // never print into the markup
}

date_default_timezone_set('Africa/Kampala');

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/repo.php';
require_once __DIR__ . '/icons.php';
require_once __DIR__ . '/visuals.php';
require_once __DIR__ . '/cinema.php';
require_once __DIR__ . '/whatsapp.php';
