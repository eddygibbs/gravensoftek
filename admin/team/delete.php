<?php
/**
 * Remove a team member. POST only, CSRF protected.
 */
$ADMIN_BASE = '../';
require __DIR__ . '/../includes/bootstrap.php';
require_login($ADMIN_BASE);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    flash('error', 'Deletions must be submitted from the admin interface.');
    redirect('./');
}

require_csrf();

$id     = post_int('id');
$member = $id ? db_one('SELECT * FROM team_members WHERE id = ? LIMIT 1', [$id]) : null;

if (!$member) {
    flash('error', 'That team member no longer exists.');
    redirect('./');
}

delete_upload($member['photo']);

if (db_run('DELETE FROM team_members WHERE id = ?', [$id]) !== false) {
    flash('success', ($member['name'] ?: $member['role']) . ' was removed.');
} else {
    flash('error', 'This could not be deleted.');
}

redirect('./');
