<?php
$ADMIN_BASE = '../';
require __DIR__ . '/../includes/bootstrap.php';
require_login($ADMIN_BASE);

$nextOrder = (int) db_value('SELECT COALESCE(MAX(display_order), 0) + 1 AS n FROM services', [], 1);

$service = [
    'name' => '', 'slug' => '', 'category' => '', 'short_description' => '',
    'full_description' => '', 'capabilities' => '', 'icon' => 'grid',
    'image' => null, 'visual' => 'software', 'featured' => 0,
    'display_order' => $nextOrder, 'status' => 'published',
];

$errors = [];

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
    $service['display_order']     = post_int('display_order', $nextOrder);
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
        $service['image'] = $uploaded;
    }

    if (!$errors) {
        $slug = unique_slug('services', slugify($service['slug'] !== '' ? $service['slug'] : $service['name']));

        $ok = db_run(
            'INSERT INTO services
             (name, slug, category, short_description, full_description, capabilities,
              icon, image, visual, featured, display_order, status)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?)',
            [
                $service['name'], $slug, $service['category'] ?: null,
                $service['short_description'], $service['full_description'] ?: null,
                $service['capabilities'] ?: null, $service['icon'], $service['image'],
                $service['visual'], $service['featured'], $service['display_order'],
                $service['status'],
            ]
        );

        if ($ok !== false) {
            flash('success', 'Service "' . $service['name'] . '" was created.');
            redirect('./');
        }
        $errors['form'] = 'The service could not be saved. Check the database connection and try again.';
    }
}

$is_edit = false;

$admin_title = 'New service';
$admin_lead  = 'Services appear on the Services page, in the Solutions menu and in the footer.';
$crumbs = [
    ['label' => 'Services', 'href' => './'],
    ['label' => 'New service'],
];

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
