<?php
declare(strict_types=1);

require __DIR__ . '/includes/init.php';

$next = safe_redirect_target(is_post() ? post_str('next') : get_str('next'), 'index.php');
if ($cur = current_learner()) {
    redirect(is_instructor($cur) && $next === 'index.php' ? 'teach/' : $next);
}

$email = '';
$error = null;
if (is_post()) {
    portal_require_post_csrf();
    $email = mb_substr(post_str('email'), 0, 190);
    [$learner, $error] = learner_attempt_login($email, (string) ($_POST['password'] ?? ''));
    if ($learner) {
        redirect(is_instructor($learner) && $next === 'index.php' ? 'teach/' : $next);
    }
}

auth_start('Sign in', 'Welcome back.', 'Sign in to continue your courses.');
?>
<?php if ($error): ?><div class="flash flash--error" role="alert"><?= esc($error) ?></div><?php endif; ?>
<form method="post" action="login" class="fgrid fgrid--1" novalidate>
  <?= csrf_field() ?>
  <input type="hidden" name="next" value="<?= esc($next) ?>">
  <div class="fld">
    <label for="email">Email</label>
    <input id="email" name="email" type="email" autocomplete="username" required value="<?= esc($email) ?>" autofocus>
  </div>
  <div class="fld">
    <label for="password">Password</label>
    <div class="pw"><input id="password" name="password" type="password" autocomplete="current-password" required><button type="button" data-pw-toggle aria-pressed="false">Show</button></div>
    <small><a href="forgot" class="tlink" style="font-size:.82rem">Forgot your password?</a></small>
  </div>
  <button class="btn btn--block" type="submit">Sign in <?= icon('arrow-right') ?></button>
</form>
<p class="auth__alt">New to the Academy? <a href="register?next=<?= urlencode($next) ?>">Create an account</a></p>
<?php auth_end(); ?>
