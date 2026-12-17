<?php
declare(strict_types=1);

require __DIR__ . '/includes/init.php';

// Teaching applications live on the public teach.php page, not here.
if (get_str('apply') === '1') {
    redirect('../teach');
}

$next = safe_redirect_target(is_post() ? post_str('next') : get_str('next'), 'index.php');
if (current_learner()) {
    redirect($next);
}

$data = ['name' => '', 'email' => '', 'phone' => ''];
$errors = [];

if (is_post()) {
    portal_require_post_csrf();
    if (!rate_limit_hit('register-ip:' . client_ip(), 8, 3600)) {
        $errors['email'] = 'Too many accounts were created from this connection. Please try again later.';
    } else {
        $data = [
            'name' => mb_substr(post_str('name'), 0, 120),
            'email' => mb_substr(post_str('email'), 0, 190),
            'phone' => mb_substr(post_str('phone'), 0, 40),
            'password' => (string) ($_POST['password'] ?? ''),
        ];
        if (!isset($_POST['terms'])) {
            $errors['terms'] = 'Please confirm you agree to the Academy terms.';
        }
        if (!$errors) {
            [$id, $errors] = learner_register($data);
            if ($id) {
                learner_start_session($id);
                flash('success', 'Welcome to the Academy, ' . strtok($data['name'], ' ') . '.');
                redirect($next);
            }
        }
    }
}

auth_start('Create an account', 'Create your account.', 'One account for courses, live sessions, assignments and certificates.');
?>
<form method="post" action="register" class="fgrid" novalidate>
  <?= csrf_field() ?>
  <input type="hidden" name="next" value="<?= esc($next) ?>">
  <div class="fld full">
    <label for="name">Full name</label>
    <input id="name" name="name" autocomplete="name" required value="<?= esc($data['name']) ?>"<?= isset($errors['name']) ? ' aria-invalid="true" aria-describedby="err-name"' : '' ?>>
    <?= field_error($errors, 'name') ?>
  </div>
  <div class="fld">
    <label for="email">Email</label>
    <input id="email" name="email" type="email" autocomplete="email" required value="<?= esc($data['email']) ?>"<?= isset($errors['email']) ? ' aria-invalid="true" aria-describedby="err-email"' : '' ?>>
    <?= field_error($errors, 'email') ?>
  </div>
  <div class="fld">
    <label for="phone">Phone <span class="muted">(optional)</span></label>
    <input id="phone" name="phone" type="tel" autocomplete="tel" placeholder="0772 123 456" value="<?= esc($data['phone']) ?>"<?= isset($errors['phone']) ? ' aria-invalid="true"' : '' ?>>
    <?= field_error($errors, 'phone') ?>
  </div>
  <div class="fld full">
    <label for="password">Password</label>
    <div class="pw"><input id="password" name="password" type="password" autocomplete="new-password" required minlength="10" aria-describedby="pw-hint"<?= isset($errors['password']) ? ' aria-invalid="true"' : '' ?>><button type="button" data-pw-toggle aria-pressed="false">Show</button></div>
    <small id="pw-hint">At least 10 characters. A short sentence works well.</small>
    <?= field_error($errors, 'password') ?>
  </div>
  <div class="fld full">
    <label class="check"><input type="checkbox" name="terms" value="1" required> I agree to the <a class="tlink" href="<?= esc($SITE) ?>terms" target="_blank" rel="noopener">terms of use</a> and the <a class="tlink" href="<?= esc($SITE) ?>privacy" target="_blank" rel="noopener">privacy policy</a>.</label>
    <?= field_error($errors, 'terms') ?>
  </div>
  <div class="full"><button class="btn btn--block" type="submit">Create account <?= icon('arrow-right') ?></button></div>
</form>
<p class="auth__alt">Already have an account? <a href="login?next=<?= urlencode($next) ?>">Sign in</a></p>
<?php auth_end(); ?>
