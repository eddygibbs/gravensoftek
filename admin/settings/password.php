<?php
$ADMIN_BASE = '../';
require __DIR__ . '/../includes/bootstrap.php';
require_login($ADMIN_BASE);

$me = current_user();
$errors = [];
$saved = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $current = $_POST['current_password'] ?? '';
    $new     = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (!password_verify((string) $current, $me['password_hash'])) {
        $errors['current_password'] = 'That is not your current password.';
    }
    if (mb_strlen((string) $new) < 10) {
        $errors['new_password'] = 'Use at least 10 characters.';
    }
    if ($new !== $confirm) {
        $errors['confirm_password'] = 'The two passwords do not match.';
    }

    if (!$errors) {
        db_run('UPDATE users SET password_hash = ? WHERE id = ?', [
            password_hash((string) $new, PASSWORD_DEFAULT),
            $me['id'],
        ]);
        flash('success', 'Your password was changed.');
        redirect('password');
    }
}

$admin_title = 'Change password';
$admin_lead  = 'Applies to your own account only.';
$crumbs = [['label' => 'Change password']];

require __DIR__ . '/../includes/header.php';
?>

<div class="row">
  <div class="col-lg-6">
    <section class="a-card">
      <div class="a-card__body">
        <form method="post" action="password" novalidate>
          <?= csrf_field() ?>

          <div class="mb-3">
            <label class="form-label" for="current_password">Current password</label>
            <input type="password" class="form-control<?= isset($errors['current_password']) ? ' is-invalid' : '' ?>"
                   id="current_password" name="current_password" autocomplete="current-password" required>
            <?php if (isset($errors['current_password'])): ?>
              <div class="invalid-feedback d-block"><?= esc($errors['current_password']) ?></div>
            <?php endif; ?>
          </div>

          <div class="mb-3">
            <label class="form-label" for="new_password">New password</label>
            <input type="password" class="form-control<?= isset($errors['new_password']) ? ' is-invalid' : '' ?>"
                   id="new_password" name="new_password" autocomplete="new-password" required minlength="10">
            <div class="form-text">At least 10 characters.</div>
            <?php if (isset($errors['new_password'])): ?>
              <div class="invalid-feedback d-block"><?= esc($errors['new_password']) ?></div>
            <?php endif; ?>
          </div>

          <div class="mb-4">
            <label class="form-label" for="confirm_password">Confirm new password</label>
            <input type="password" class="form-control<?= isset($errors['confirm_password']) ? ' is-invalid' : '' ?>"
                   id="confirm_password" name="confirm_password" autocomplete="new-password" required minlength="10">
            <?php if (isset($errors['confirm_password'])): ?>
              <div class="invalid-feedback d-block"><?= esc($errors['confirm_password']) ?></div>
            <?php endif; ?>
          </div>

          <button type="submit" class="btn btn-primary">Change password</button>
        </form>
      </div>
    </section>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
