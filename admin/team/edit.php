<?php
$ADMIN_BASE = '../';
require __DIR__ . '/../includes/bootstrap.php';
require_login($ADMIN_BASE);

$id = (int) get_str('id');
$existing = $id ? db_one('SELECT * FROM team_members WHERE id = ? LIMIT 1', [$id]) : null;

if (!$existing) {
    flash('error', 'That team member no longer exists.');
    redirect('./');
}

$member = $existing;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $member['name']           = post_str('name');
    $member['role']           = post_str('role');
    $member['bio']            = post_str('bio');
    $member['skills']         = post_str('skills');
    $member['email']          = post_str('email');
    $member['linkedin']       = post_str('linkedin');
    $member['other_link']     = post_str('other_link');
    $member['is_placeholder'] = isset($_POST['is_placeholder']) ? 1 : 0;
    $member['display_order']  = post_int('display_order');
    $member['status']         = post_enum('status', ['draft', 'published'], 'published');

    if ($member['role'] === '') {
        $errors['role'] = 'Every seat needs a role, even an open one.';
    }
    if ($member['email'] !== '' && !filter_var($member['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'That does not look like a valid email address.';
    }
    if ($member['name'] !== '' && !$member['is_placeholder'] && $member['bio'] === ''
        && empty($_FILES['photo']['name']) && !$existing['photo']) {
        $errors['name'] = 'Add a bio or a photo for a named profile, or tick "seat is not filled yet".';
    }

    [$uploaded, $uploadError] = handle_image_upload('photo', 'team');
    if ($uploadError) {
        $errors['photo'] = $uploadError;
    } elseif ($uploaded) {
        delete_upload($existing['photo']);
        $member['photo'] = $uploaded;
    } elseif (isset($_POST['remove_photo'])) {
        delete_upload($existing['photo']);
        $member['photo'] = null;
    }

    if (!$errors) {
        $ok = db_run(
            'UPDATE team_members SET
                name = ?, role = ?, bio = ?, photo = ?, skills = ?, email = ?, linkedin = ?,
                other_link = ?, is_placeholder = ?, display_order = ?, status = ?
             WHERE id = ?',
            [
                $member['name'], $member['role'], $member['bio'] ?: null, $member['photo'],
                $member['skills'] ?: null, $member['email'] ?: null, $member['linkedin'] ?: null,
                $member['other_link'] ?: null, $member['is_placeholder'], $member['display_order'],
                $member['status'], $id,
            ]
        );

        if ($ok !== false) {
            flash('success', 'Changes were saved.');
            redirect('edit?id=' . $id);
        }
        $errors['form'] = 'This could not be saved. Check the database connection and try again.';
    }
}

$is_edit = true;

$admin_title = 'Edit team member';
$admin_lead  = 'Last saved ' . time_ago($existing['updated_at']) . '.';
$crumbs = [
    ['label' => 'Team', 'href' => './'],
    ['label' => excerpt_text($existing['name'] ?: $existing['role'], 42)],
];
$header_actions = '<form method="post" action="delete" data-confirm="Remove &quot;' . esc($existing['name'] ?: $existing['role'])
    . '&quot; from the team? This cannot be undone.">' . csrf_field()
    . '<input type="hidden" name="id" value="' . (int) $id . '">'
    . '<button type="submit" class="btn btn-outline-danger"><i class="bi bi-trash me-1"></i>Delete</button></form>';

require __DIR__ . '/../includes/header.php';
?>

<?php if (isset($errors['form'])): ?>
  <div class="alert alert-danger"><?= esc($errors['form']) ?></div>
<?php elseif ($errors): ?>
  <div class="alert alert-danger">Please correct the highlighted fields.</div>
<?php endif; ?>
<?php if (isset($errors['photo'])): ?><div class="alert alert-warning"><?= esc($errors['photo']) ?></div><?php endif; ?>

<?php require __DIR__ . '/_form.php'; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
