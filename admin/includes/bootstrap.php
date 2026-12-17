<?php
/**
 * Admin bootstrap.
 *
 * Every admin page starts with:
 *
 *   $ADMIN_BASE = '';      // pages directly inside admin/
 *   $ADMIN_BASE = '../';   // pages one folder deeper, e.g. admin/posts/
 *   require __DIR__ . '/includes/bootstrap.php';
 *
 * $ADMIN_BASE is the relative path back to admin/, and $SITE_BASE the
 * relative path back to the site root. Everything in the admin templates
 * is linked through those two, so the CMS works from any subdirectory.
 */

declare(strict_types=1);

if (!isset($ADMIN_BASE)) {
    $ADMIN_BASE = '';
}
$SITE_BASE = $ADMIN_BASE . '../';

require_once __DIR__ . '/../../includes/config.php';

start_session();

// ---------------------------------------------------------------------
// Authentication
// ---------------------------------------------------------------------

/** The signed-in user record, or null. */
function current_user(): ?array
{
    static $user = null;
    static $looked = false;

    if ($looked) {
        return $user;
    }
    $looked = true;

    $id = $_SESSION['admin_user_id'] ?? null;
    if (!$id) {
        return null;
    }
    $user = db_one('SELECT * FROM users WHERE id = ? AND status = "active" LIMIT 1', [(int) $id]);
    if (!$user) {
        // The account was disabled or deleted while the session was open.
        unset($_SESSION['admin_user_id']);
    }
    return $user;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

/** Only an administrator may manage users and settings. */
function is_admin(): bool
{
    $u = current_user();
    return $u !== null && $u['role'] === 'admin';
}

/**
 * Guard an admin page. Redirects to the login screen, remembering where
 * the visitor was heading.
 */
function require_login(string $adminBase): void
{
    if (is_logged_in()) {
        return;
    }
    $_SESSION['login_redirect'] = $_SERVER['REQUEST_URI'] ?? '';
    redirect($adminBase . 'login.php');
}

/** Guard a page that only administrators may open. */
function require_admin(string $adminBase): void
{
    require_login($adminBase);
    if (!is_admin()) {
        flash('error', 'That area is restricted to administrators.');
        redirect($adminBase . 'dashboard.php');
    }
}

/** Verify credentials and start an authenticated session. */
function attempt_login(string $email, string $password): bool
{
    $user = db_one('SELECT * FROM users WHERE email = ? LIMIT 1', [$email]);

    // Always run a hash comparison so a missing account and a wrong
    // password take a similar amount of time.
    $hash = $user['password_hash'] ?? '$2y$10$invalidinvalidinvalidinvalidinvalidinvalidinvalidinvalidinv';

    if (!password_verify($password, $hash) || !$user || $user['status'] !== 'active') {
        return false;
    }

    // Re-hash if PHP's default cost or algorithm has moved on.
    if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
        db_run('UPDATE users SET password_hash = ? WHERE id = ?', [
            password_hash($password, PASSWORD_DEFAULT),
            $user['id'],
        ]);
    }

    session_regenerate_id(true);
    $_SESSION['admin_user_id'] = (int) $user['id'];
    db_run('UPDATE users SET last_login_at = NOW() WHERE id = ?', [$user['id']]);

    return true;
}

/**
 * Sign the administrator out. Only the admin keys are removed, so an
 * Academy sign-in in the same browser survives.
 */
function logout(): void
{
    unset($_SESSION['admin_user_id'], $_SESSION['login_redirect'], $_SESSION['admin_last_seen']);
    session_regenerate_id(true);
}

// ---------------------------------------------------------------------
// Small helpers used across the admin templates
// ---------------------------------------------------------------------

/** Coloured status badge. */
function status_badge(string $status): string
{
    $map = [
        'published' => ['Published', 'success'],
        'draft'     => ['Draft',     'secondary'],
        'active'    => ['Active',    'success'],
        'disabled'  => ['Disabled',  'secondary'],
        'unread'    => ['Unread',    'maroon'],
        'read'      => ['Read',      'info'],
        'contacted' => ['Contacted', 'success'],
        'archived'  => ['Archived',  'secondary'],
    ];
    [$label, $tone] = $map[$status] ?? [ucfirst($status), 'secondary'];
    return '<span class="badge badge-' . $tone . '">' . esc($label) . '</span>';
}

/** Internal badge describing where a project came from (admin only). */
function nature_badge(string $nature): string
{
    $map = [
        'real'    => ['Client project', 'success'],
        'demo'    => ['In-house build', 'maroon'],
        'concept' => ['Design study',   'secondary'],
    ];
    [$label, $tone] = $map[$nature] ?? ['In-house build', 'maroon'];
    return '<span class="badge badge-' . $tone . '">' . esc($label) . '</span>';
}

/** Options for the built-in product visuals, shown in the admin forms. */
function visual_options(): array
{
    return [
        'Project mock-ups' => [
            'farm'        => 'Farm / season timeline',
            'waste'       => 'Waste / priority list & route',
            'property'    => 'Property / rent ledger',
            'institution' => 'Institution / student record',
            'dashboard'   => 'Analytics dashboard',
            'security'    => 'Security / event timeline',
        ],
        'Capability visuals' => [
            'software'       => 'Product screens (web + mobile)',
            'systems'        => 'Relational data model',
            'ai'             => 'Data pipeline & anomaly',
            'iot'            => 'Device → gateway → screen',
            'brand'          => 'Type specimen & colour system',
            'transformation' => 'Process before / after',
        ],
        'Editorial' => [
            'editorial' => 'Neutral article artwork',
            'data'      => 'Distribution chart',
        ],
    ];
}

/** Icon options for services (rendered by includes/icons.php). */
function icon_options(): array
{
    return [
        'product' => 'Product window',
        'code'    => 'Code brackets',
        'chart'   => 'Bar chart',
        'chip'    => 'Microchip',
        'palette' => 'Palette',
        'flow'    => 'Process flow',
        'layers'  => 'Layers',
        'grid'    => 'Grid',
        'signal'  => 'Signal',
        'users'   => 'People',
        'book'    => 'Book',
    ];
}

/** Build a page-count for simple list pagination. */
function paginate(int $total, int $perPage, int $page): array
{
    $pages = max(1, (int) ceil($total / $perPage));
    $page  = max(1, min($page, $pages));
    return ['page' => $page, 'pages' => $pages, 'offset' => ($page - 1) * $perPage];
}
