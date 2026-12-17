<?php
declare(strict_types=1);

require __DIR__ . '/includes/init.php';

$token = is_post() ? post_str('token') : get_str('token');
$row = reset_lookup($token);
$error = null;

if (is_post()) {
    portal_require_post_csrf();
    if (!rate_limit_hit('reset-submit:' . client_ip(), 10, 3600)) {
        $error = 'Too many attempts. Please wait and try again.';
    } elseif (($_POST['password'] ?? '') !== ($_POST['password2'] ?? '')) {
        $error = 'The two passwords do not match.';
    } else {
        $error = reset_complete($token, (string) ($_POST['password'] ?? ''));
        if ($error === null) {
            learner_logout();
            flash('success', 'Your password has been changed. Sign in with the new one.');
            redirect('login');
        }
    }
}

auth_start('Choose a new password', $row ? 'Choose a new password.' : 'This link has expired.', $row ? 'For ' . $row['email'] : 'Reset links work once and expire after ' . RESET_TTL_HOURS . ' hours.');
?>
<?php if ($error): ?><div class="flash flash--error" role="alert"><?= esc($error) ?></div><?php endif; ?>
<?php if ($row): ?>
  <form method="post" action="reset" class="fgrid fgrid--1">
    <?= csrf_field() ?>
    <input type="hidden" name="token" value="<?= esc($token) ?>">
    <div class="fld"><label for="password">New password</label>
      <div class="pw"><input id="password" name="password" type="password" autocomplete="new-password" required minlength="10"><button type="button" data-pw-toggle aria-pressed="false">Show</button></div>
      <small>At least 10 characters.</small></div>
    <div class="fld"><label for="password2">Repeat it</label><input id="password2" name="password2" type="password" autocomplete="new-password" required minlength="10"></div>
    <button class="btn btn--block" type="submit">Save password</button>
  </form>
<?php else: ?>
  <p><a class="btn" href="forgot">Request a new link</a></p>
<?php endif; ?>
<p class="auth__alt"><a href="login">Back to sign in</a></p>
<?php auth_end(); ?>
