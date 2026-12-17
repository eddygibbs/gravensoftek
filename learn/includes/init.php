<?php
/**
 * Portal bootstrap. Every page in learn/ and learn/teach/ starts with:
 *
 *   $BASE = '';      // pages in learn/
 *   $BASE = '../';   // pages in learn/teach/
 *   require __DIR__ . '/includes/init.php';   (or ../includes/init.php)
 *
 * $BASE is the relative path back to learn/; $SITE is the path back to
 * the site root, so the portal works from any subdirectory.
 */

declare(strict_types=1);

$BASE ??= '';
$SITE = $BASE . '../';

require_once dirname(__DIR__, 2) . '/includes/academy/bootstrap.php';
require_once __DIR__ . '/layout.php';

if (!academy_ready()) {
    http_response_code(503);
    exit('The Academy is not set up yet. Run: php migrations/migrate.php');
}

start_session();
academy_send_headers(true);
academy_run_jobs();

/** POST guard used by every form handler in the portal. */
function portal_require_post_csrf(): void
{
    if (!is_post() || !csrf_valid($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        exit('Security check failed. Please go back, reload the page and try again.');
    }
}
