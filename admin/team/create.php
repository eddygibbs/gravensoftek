<?php
$ADMIN_BASE = '../';
require __DIR__ . '/../includes/bootstrap.php';
require_login($ADMIN_BASE);

$nextOrder = (int) db_value('SELECT COALESCE(MAX(display_order), 0) + 1 AS n FROM team_members', [], 1);

$member = [
    'name' => '', 'role' => '', 'bio' => '', 'photo' => null, 'skills' => '',
    'email' => '', 'linkedin' => '', 'other_link' => '', 'is_placeholder' => 0,
    'display_order' => $nextOrder, 'status' => 'published',
];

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
    $member['display_order']  = post_int('display_order', $nextOrder);
    $member['status']         = post_enum('status', ['draft', 'published'], 'published');

    if ($member['role'] === '') {
        $errors['role'] = 'Every seat needs a role, even an open one.';
    }
    if ($member['email'] !== '' && !filter_var($member['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'That does not look like a valid email address.';
    }
    // A named profile without the placeholder flag must not be invented —
    // require at least a bio or a photo so a bare name can't stand in for
    // a person nobody actually confirmed.
    if ($member['name'] !== '' && !$member['is_placeholder'] && $member['bio'] === '' && empty($_FILES['photo']['name'])) {
        $errors['name'] = 'Add a bio or a photo for a named profile, or tick "seat is not filled yet".';
    }

    [$uploaded, $uploadError] = handle_image_upload('photo', 'team');
    if ($uploadError) {
        $errors['photo'] = $uploadError;
    } elseif ($uploaded) {
        $member['photo'] = $uploaded;
    }

    if (!$errors) {
        $ok = db_run(
            'INSERT INTO team_members
             (name, role, bio, photo, skills, email, linkedin, other_link, is_placeholder, display_order, status)
             VALUES (?,?,?,?,?,?,?,?,?,?,?)',
            [
                $member['name'], $member['role'], $member['bio'] ?: null, $member['photo'],
                $member['skills'] ?: null, $member['email'] ?: null, $member['linkedin'] ?: null,
                $member['other_link'] ?: null, $member['is_placeholder'], $member['display_order'],
                $member['status'],
            ]
        );

        if ($ok !== false) {
            flash('success', ($member['name'] ?: $member['role']) . ' was added to the team.');
            redirect('./');
        }
        $errors['form'] = 'This could not be saved. Check the database connection and try again.';
    }
}

$is_edit = false;

$admin_title = 'New team member';
$admin_lead  = 'Add a confirmed person, or reserve a seat that is not filled yet.';
$crumbs = [
    ['label' => 'Team', 'href' => './'],
    ['label' => 'New team member'],
];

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
