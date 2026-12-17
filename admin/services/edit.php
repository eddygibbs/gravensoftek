<?php
$ADMIN_BASE = '../';
require __DIR__ . '/../includes/bootstrap.php';
require_login($ADMIN_BASE);

$id = (int) get_str('id');
$existing = $id ? db_one('SELECT * FROM services WHERE id = ? LIMIT 1', [$id]) : null;

if (!$existing) {
    flash('error', 'That service no longer exists.');
    redirect('./');
}

$service = $existing;
$errors  = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $service['name']              = post_str('name');
    $service['slug']              = post_str('slug');
    $service['category']          = post_str('category');
    $service['short_description'] = post_str('short_description');
    $service['full_description']  = post_str('full_description');
    $service['capabilities']      = post_str('capabilities');
    $service['icon']              = post_enum('icon', array_keys(icon_options()), 'grid');
    $service['visual']            = post_str('visual', 'software');
    $service['featured']          = isset($_POST['featured']) ? 1 : 0;
    $service['display_order']     = post_int('display_order');
    $service['status']            = post_enum('status', ['draft', 'published'], 'published');

    if ($service['name'] === '') {
        $errors['name'] = 'A service needs a name.';
    }
    if ($service['short_description'] === '') {
        $errors['short_description'] = 'The menu and homepage both need a short description.';
    }

    [$uploaded, $uploadError] = handle_image_upload('image', 'services');
    if ($uploadError) {
        $errors['image'] = $uploadError;
    } elseif ($uploaded) {
        delete_upload($existing['image']);
        $service['image'] = $uploaded;
    } elseif (isset($_POST['remove_image'])) {
        delete_upload($existing['image']);
        $service['image'] = null;
    }

    if (!$errors) {
        $slug = unique_slug('services', slugify($service['slug'] !== '' ? $service['slug'] : $service['name']), $id);

        $ok = db_run(
            'UPDATE services SET
                name = ?, slug = ?, category = ?, short_description = ?, full_description = ?,
                capabilities = ?, icon = ?, image = ?, visual = ?, featured = ?, display_order = ?, status = ?
             WHERE id = ?',
            [
                $service['name'], $slug, $service['category'] ?: null,
                $service['short_description'], $service['full_description'] ?: null,
                $service['capabilities'] ?: null, $service['icon'], $service['image'],
                $service['visual'], $service['featured'], $service['display_order'],
                $service['status'], $id,
            ]
        );

        if ($ok !== false) {
            flash('success', 'Changes to "' . $service['name'] . '" were saved.');
            redirect('edit?id=' . $id);
        }
        $errors['form'] = 'The changes could not be saved. Check the database connection and try again.';
    }
}

$is_edit = true;

$admin_title = 'Edit service';
$admin_lead  = 'Last saved ' . time_ago($existing['updated_at']) . '.';
$crumbs = [
    ['label' => 'Services', 'href' => './'],
    ['label' => excerpt_text($existing['name'], 42)],
];
$header_actions = '<form method="post" action="delete" data-confirm="Delete the &quot;' . esc($existing['name'])
    . '&quot; service? It will disappear from the Services page, the menu and the footer.">' . csrf_field()
    . '<input type="hidden" name="id" value="' . (int) $id . '">'
    . '<button type="submit" class="btn btn-outline-danger"><i class="bi bi-trash me-1"></i>Delete</button></form>';

require __DIR__ . '/../includes/header.php';
?>

<?php if (isset($errors['form'])): ?>
  <div class="alert alert-danger"><?= esc($errors['form']) ?></div>
<?php elseif ($errors): ?>
  <div class="alert alert-danger">Please correct the highlighted fields.</div>
<?php endif; ?>
<?php if (isset($errors['image'])): ?><div class="alert alert-warning"><?= esc($errors['image']) ?></div><?php endif; ?>

<?php require __DIR__ . '/_form.php'; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
