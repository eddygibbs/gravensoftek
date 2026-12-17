<?php
$ADMIN_BASE = '../';
require __DIR__ . '/../includes/bootstrap.php';
require_login($ADMIN_BASE);

$nextOrder = (int) db_value('SELECT COALESCE(MAX(display_order), 0) + 1 AS n FROM projects', [], 1);

$project = [
    'name' => '', 'slug' => '', 'short_description' => '', 'full_description' => '',
    'category_id' => null, 'filters' => '', 'image' => null, 'visual' => 'dashboard',
    'technology' => '', 'project_type' => '', 'nature' => 'demo', 'stage' => 'completed',
    'featured' => 0, 'external_url' => '', 'display_order' => $nextOrder,
    'status' => 'draft', 'published_at' => date('Y-m-d'),
];

$errors  = [];
$gallery = [];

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
    $project['display_order']     = post_int('display_order', $nextOrder);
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
        $project['image'] = $uploaded;
    }

    if (!$errors) {
        $slug = unique_slug('projects', slugify($project['slug'] !== '' ? $project['slug'] : $project['name']));

        $ok = db_run(
            'INSERT INTO projects
             (name, slug, short_description, full_description, category_id, filters, image,
              visual, technology, project_type, nature, stage, featured, external_url,
              display_order, status, published_at)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
            [
                $project['name'], $slug, $project['short_description'],
                $project['full_description'] ?: null, $project['category_id'],
                $project['filters'] ?: null, $project['image'], $project['visual'],
                $project['technology'] ?: null, $project['project_type'] ?: null,
                $project['nature'], $project['stage'], $project['featured'],
                $project['external_url'] ?: null, $project['display_order'],
                $project['status'],
                $project['published_at'] !== '' ? date('Y-m-d H:i:s', strtotime($project['published_at'])) : date('Y-m-d H:i:s'),
            ]
        );

        if ($ok !== false) {
            flash('success', 'Project "' . $project['name'] . '" was created.');
            redirect('edit?id=' . db_last_id());
        }
        $errors['form'] = 'The project could not be saved. Check the database connection and try again.';
    }
}

$categories = get_categories('project');
$is_edit    = false;

$admin_title = 'New project';
$admin_lead  = 'Describe the problem, what was built and the technology behind it.';
$crumbs = [
    ['label' => 'Projects', 'href' => './'],
    ['label' => 'New project'],
];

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
