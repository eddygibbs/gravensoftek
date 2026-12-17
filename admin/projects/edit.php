<?php
$ADMIN_BASE = '../';
require __DIR__ . '/../includes/bootstrap.php';
require_login($ADMIN_BASE);

$id = (int) get_str('id');
$existing = $id ? db_one('SELECT * FROM projects WHERE id = ? LIMIT 1', [$id]) : null;

if (!$existing) {
    flash('error', 'That project no longer exists.');
    redirect('./');
}

$project = $existing;
$errors  = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $project['name']              = post_str('name');
    $project['slug']              = post_str('slug');
    $project['short_description'] = post_str('short_description');
    $project['full_description']  = post_str('full_description');
    $project['category_id']       = post_int('category_id') ?: null;
    $project['visual']            = post_str('visual', 'dashboard');
    $project['technology']        = post_str('technology');
    $project['project_type']      = post_str('project_type');
    $project['nature']            = post_enum('nature', ['demo', 'concept', 'real'], 'demo');
    $project['stage']             = post_enum('stage', ['in_development', 'completed'], 'completed');
    $project['featured']          = isset($_POST['featured']) ? 1 : 0;
    $project['external_url']      = post_str('external_url');
    $project['display_order']     = post_int('display_order');
    $project['status']            = post_enum('status', ['draft', 'published'], 'draft');
    $project['published_at']      = post_str('published_at');

    $allowedFilters = ['software', 'ai', 'iot', 'data', 'digital-experience'];
    $chosen = array_values(array_intersect((array) ($_POST['filters'] ?? []), $allowedFilters));
    $project['filters'] = implode(',', $chosen);

    if ($project['name'] === '') {
        $errors['name'] = 'A project needs a name.';
    }
    if ($project['short_description'] === '') {
        $errors['short_description'] = 'The Projects page needs a short description to show.';
    }
    if ($project['external_url'] !== '' && !filter_var($project['external_url'], FILTER_VALIDATE_URL)) {
        $errors['external_url'] = 'That is not a valid URL.';
    }

    [$uploaded, $uploadError] = handle_image_upload('image', 'projects');
    if ($uploadError) {
        $errors['image'] = $uploadError;
    } elseif ($uploaded) {
        delete_upload($existing['image']);
        $project['image'] = $uploaded;
    } elseif (isset($_POST['remove_image'])) {
        delete_upload($existing['image']);
        $project['image'] = null;
    }

    if (!$errors) {
        $slug = unique_slug('projects', slugify($project['slug'] !== '' ? $project['slug'] : $project['name']), $id);

        $ok = db_run(
            'UPDATE projects SET
                name = ?, slug = ?, short_description = ?, full_description = ?, category_id = ?,
                filters = ?, image = ?, visual = ?, technology = ?, project_type = ?, nature = ?,
                stage = ?, featured = ?, external_url = ?, display_order = ?, status = ?, published_at = ?
             WHERE id = ?',
            [
                $project['name'], $slug, $project['short_description'],
                $project['full_description'] ?: null, $project['category_id'],
                $project['filters'] ?: null, $project['image'], $project['visual'],
                $project['technology'] ?: null, $project['project_type'] ?: null,
                $project['nature'], $project['stage'], $project['featured'],
                $project['external_url'] ?: null, $project['display_order'], $project['status'],
                $project['published_at'] !== '' ? date('Y-m-d H:i:s', strtotime($project['published_at'])) : $existing['published_at'],
                $id,
            ]
        );

        if ($ok === false) {
            $errors['form'] = 'The changes could not be saved. Check the database connection and try again.';
        } else {
            // --- Gallery: captions, removals, then new uploads -------------
            foreach ((array) ($_POST['gallery_caption'] ?? []) as $imgId => $caption) {
                db_run(
                    'UPDATE project_images SET caption = ? WHERE id = ? AND project_id = ?',
                    [trim((string) $caption) ?: null, (int) $imgId, $id]
                );
            }

            foreach (array_keys((array) ($_POST['gallery_delete'] ?? [])) as $imgId) {
                $img = db_one('SELECT * FROM project_images WHERE id = ? AND project_id = ?', [(int) $imgId, $id]);
                if ($img) {
                    delete_upload($img['image_path']);
                    db_run('DELETE FROM project_images WHERE id = ?', [(int) $imgId]);
                }
            }

            $galleryErrors = 0;
            if (!empty($_FILES['gallery_images']['name'][0])) {
                $order = (int) db_value('SELECT COALESCE(MAX(display_order), 0) FROM project_images WHERE project_id = ?', [$id], 0);
                $files = $_FILES['gallery_images'];

                foreach ($files['name'] as $i => $name) {
                    if (($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                        continue;
                    }
                    // Re-shape one entry so handle_image_upload can validate it.
                    $_FILES['__gallery_one'] = [
                        'name'     => $name,
                        'type'     => $files['type'][$i],
                        'tmp_name' => $files['tmp_name'][$i],
                        'error'    => $files['error'][$i],
                        'size'     => $files['size'][$i],
                    ];
                    [$path, $err] = handle_image_upload('__gallery_one', 'projects');
                    unset($_FILES['__gallery_one']);

                    if ($path) {
                        db_run(
                            'INSERT INTO project_images (project_id, image_path, display_order) VALUES (?,?,?)',
                            [$id, $path, ++$order]
                        );
                    } elseif ($err) {
                        $galleryErrors++;
                    }
                }
            }

            flash('success', 'Changes to "' . $project['name'] . '" were saved.');
            if ($galleryErrors) {
                flash('error', $galleryErrors . ' gallery image' . ($galleryErrors === 1 ? '' : 's') . ' could not be uploaded.');
            }
            redirect('edit?id=' . $id);
        }
    }
}

$categories = get_categories('project');
$gallery    = get_project_images($id);
$is_edit    = true;

$admin_title = 'Edit project';
$admin_lead  = 'Last saved ' . time_ago($existing['updated_at']) . '.';
$crumbs = [
    ['label' => 'Projects', 'href' => './'],
    ['label' => excerpt_text($existing['name'], 42)],
];
$header_actions = '<form method="post" action="delete" data-confirm="Delete &quot;' . esc($existing['name'])
    . '&quot; and its gallery images? This cannot be undone.">' . csrf_field()
    . '<input type="hidden" name="id" value="' . (int) $id . '">'
    . '<button type="submit" class="btn btn-outline-danger"><i class="bi bi-trash me-1"></i>Delete</button></form>';

require __DIR__ . '/../includes/header.php';
?>

<?php if (isset($errors['form'])): ?>
  <div class="alert alert-danger"><?= esc($errors['form']) ?></div>
<?php elseif ($errors): ?>
  <div class="alert alert-danger">Please correct the highlighted fields.</div>
<?php endif; ?>
<?php foreach (['image', 'external_url'] as $k): ?>
  <?php if (isset($errors[$k])): ?><div class="alert alert-warning"><?= esc($errors[$k]) ?></div><?php endif; ?>
<?php endforeach; ?>

<?php require __DIR__ . '/_form.php'; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
