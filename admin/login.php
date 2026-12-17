<?php
$ADMIN_BASE = '';
require __DIR__ . '/includes/bootstrap.php';

// Already signed in? Go straight through.
if (is_logged_in()) {
    redirect('dashboard');
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $email    = post_str('email');
    $password = $_POST['password'] ?? '';

    // A very small throttle: after five failures the form pauses for a
    // minute. Enough to make scripted guessing tedious without a
    // dependency on any external store.
    $attempts = $_SESSION['login_attempts'] ?? 0;
    $blocked  = ($_SESSION['login_block_until'] ?? 0) > time();

    if ($blocked) {
        $error = 'Too many failed attempts. Try again in a minute.';
    } elseif ($email === '' || $password === '') {
        $error = 'Enter both your email address and password.';
    } elseif (attempt_login($email, (string) $password)) {
        unset($_SESSION['login_attempts'], $_SESSION['login_block_until']);
        $target = $_SESSION['login_redirect'] ?? '';
        unset($_SESSION['login_redirect']);
        // Only ever redirect back inside this admin area.
        $safe = (is_string($target) && $target !== '' && strpos($target, '//') === false && strpos($target, '/admin/') !== false)
            ? $target
            : 'dashboard.php';
        redirect($safe);
    } else {
        $_SESSION['login_attempts'] = $attempts + 1;
        if ($_SESSION['login_attempts'] >= 5) {
            $_SESSION['login_block_until'] = time() + 60;
            $_SESSION['login_attempts'] = 0;
        }
        $error = 'That email and password combination was not recognised.';
    }
}

$db_ready = db() !== null;
$has_user = $db_ready && db_value('SELECT COUNT(*) c FROM users', [], 0) > 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Sign in · Gravensoft Tech CMS</title>
<link rel="icon" type="image/png" sizes="32x32" href="../assets/images/favicon-32.png">
<link rel="stylesheet" href="../assets/fonts/fonts.css">
<link rel="stylesheet" href="../assets/vendor/bootstrap/css/bootstrap.min.css">
<link rel="stylesheet" href="../assets/vendor/bootstrap-icons/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="admin">

<div class="a-login">

  <aside class="a-login__aside">
    <img class="a-login__photo" src="../assets/images/photos/kampala-skyline.jpg" alt="">
    <div class="a-login__brand">
      <img src="../assets/images/logo-mark.png" alt="">
      <span>Gravensoft Tech</span>
    </div>

    <div>
      <p class="a-login__eyebrow"><i class="bi bi-circle-fill" style="font-size:.5rem"></i> Admin console</p>
      <h2>The website and the Academy, <em>run from one place.</em></h2>
      <ul class="a-login__points">
        <li><i class="bi bi-journal-text"></i> Publish insights, projects, services and team</li>
        <li><i class="bi bi-cash-coin"></i> Confirm payments and approve courses</li>
        <li><i class="bi bi-person-workspace"></i> Create instructor accounts and answer enquiries</li>
      </ul>
    </div>

    <div class="a-login__foot">
      <a href="../"><i class="bi bi-arrow-left me-1" style="color:inherit"></i> Back to the website</a>
      <span><i class="bi bi-shield-check me-1"></i> Sign-ins are rate limited and logged</span>
    </div>
  </aside>

  <div class="a-login__panel">
    <form class="a-login__form" method="post" action="login" novalidate>
      <?= csrf_field() ?>

      <img class="a-login__mark" src="../assets/images/logo-mark.png" alt="">
      <h1>Welcome back</h1>
      <p>Sign in with the account issued to you by an administrator.</p>

      <?php if (!$db_ready): ?>
        <div class="alert alert-danger" role="alert">
          <strong class="d-block">The database is not reachable.</strong>
          Start MySQL in WAMP and import <code>database.sql</code>, then reload this page.
        </div>
      <?php elseif (!$has_user): ?>
        <div class="alert alert-warning" role="alert">
          <strong class="d-block">No accounts exist yet.</strong>
          Import <code>database.sql</code> to create the first administrator.
        </div>
      <?php endif; ?>

      <?php if ($error): ?>
        <div class="alert alert-danger" role="alert"><?= esc($error) ?></div>
      <?php endif; ?>

      <div class="mb-3">
        <label class="form-label" for="email">Email address</label>
        <div class="a-login__field"><i class="bi bi-envelope"></i>
          <input type="email" class="form-control" id="email" name="email" required
                 autocomplete="username" autofocus value="<?= esc($email) ?>"></div>
      </div>

      <div class="mb-3">
        <label class="form-label" for="password">Password</label>
        <div class="a-login__field a-login__field--pw"><i class="bi bi-lock"></i>
          <input type="password" class="form-control" id="password" name="password" required
                 autocomplete="current-password">
          <button class="a-login__show" type="button" data-pw-show aria-controls="password" aria-pressed="false">Show</button></div>
      </div>

      <button type="submit" class="btn btn-primary w-100 mt-2">
        Sign in <i class="bi bi-arrow-right ms-1"></i>
      </button>
      <p class="a-login__secure"><i class="bi bi-lock-fill"></i> Your session ends after a period of inactivity.</p>

      
    </form>
  </div>

</div>

<script src="../assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="../assets/js/admin.js"></script>
</body>
</html>
