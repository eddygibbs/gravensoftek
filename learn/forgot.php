<?php
declare(strict_types=1);

require __DIR__ . '/includes/init.php';

$sent = false;
$mailOn = setting('mail_enabled') === '1';
if (is_post()) {
    portal_require_post_csrf();
    $email = mb_substr(post_str('email'), 0, 190);
    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $self = (is_https() ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . dirname($_SERVER['SCRIPT_NAME'] ?? '/learn/forgot.php') . '/reset.php';
        reset_request($email, rtrim(setting('site_url'), '/') !== '' ? site_url('learn/reset.php') : $self);
    }
    $sent = true;
}

auth_start('Reset your password', 'Reset your password.', $mailOn
    ? 'Enter your email and we will send a one-time link to choose a new password.'
    : 'Password resets are issued by the Academy team.');
$support = academy_setting('academy_support_email', 'academy@gravensoft.tech');
$phone = academy_setting('academy_support_phone');
?>
<?php if ($sent && $mailOn): ?>
  <div class="flash flash--ok" role="status">If an account exists for that email, a reset link is on its way. It expires in <?= RESET_TTL_HOURS ?> hours.</div>
<?php endif; ?>
<?php if ($mailOn): ?>
  <form method="post" action="forgot" class="fgrid fgrid--1">
    <?= csrf_field() ?>
    <div class="fld"><label for="email">Email</label><input id="email" name="email" type="email" autocomplete="email" required></div>
    <button class="btn btn--block" type="submit">Send reset link</button>
  </form>
<?php else: ?>
  <div class="panel" style="background:var(--paper-2)">
    <p>Contact the Academy team from the email address on your account and an administrator will send you a one-time reset link, valid for <?= RESET_TTL_HOURS ?> hours.</p>
    <p style="margin-top:.75rem"><a class="tlink" href="mailto:<?= esc($support) ?>?subject=<?= rawurlencode('Password reset request') ?>"><?= esc($support) ?></a><?php if ($phone): ?> · <?= esc($phone) ?><?php endif; ?></p>
  </div>
<?php endif; ?>
<p class="auth__alt"><a href="login">Back to sign in</a></p>
<?php auth_end(); ?>
