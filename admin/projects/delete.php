<?php
/**
 * Delete a project and its gallery. POST only, CSRF protected.
 * project_images rows are removed by the foreign key's ON DELETE CASCADE;
 * the files themselves are unlinked here first.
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
$project = $id ? db_one('SELECT * FROM projects WHERE id = ? LIMIT 1', [$id]) : null;

if (!$project) {
    flash('error', 'That project no longer exists.');
    redirect('./');
}

foreach (get_project_images($id) as $img) {
    delete_upload($img['image_path']);
}
delete_upload($project['image']);

if (db_run('DELETE FROM projects WHERE id = ?', [$id]) !== false) {
    flash('success', '"' . $project['name'] . '" was deleted.');
} else {
    flash('error', 'The project could not be deleted.');
}

redirect('./');
