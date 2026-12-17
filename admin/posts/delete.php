<?php
/**
 * Delete an article. POST only, CSRF protected — a link can never
 * trigger it, and neither can another site.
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

$id   = post_int('id');
$post = $id ? db_one('SELECT * FROM posts WHERE id = ? LIMIT 1', [$id]) : null;

if (!$post) {
    flash('error', 'That article no longer exists.');
    redirect('./');
}

delete_upload($post['featured_image']);

if (db_run('DELETE FROM posts WHERE id = ?', [$id]) !== false) {
    flash('success', '"' . $post['title'] . '" was deleted.');
} else {
    flash('error', 'The article could not be deleted.');
}

redirect('./');
