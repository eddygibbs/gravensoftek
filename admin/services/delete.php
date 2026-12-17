<?php
/**
 * Delete a service. POST only, CSRF protected.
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

$id      = post_int('id');
$service = $id ? db_one('SELECT * FROM services WHERE id = ? LIMIT 1', [$id]) : null;

if (!$service) {
    flash('error', 'That service no longer exists.');
    redirect('./');
}

delete_upload($service['image']);

if (db_run('DELETE FROM services WHERE id = ?', [$id]) !== false) {
    flash('success', '"' . $service['name'] . '" was deleted.');
} else {
    flash('error', 'The service could not be deleted.');
}

redirect('./');
