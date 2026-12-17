<?php
declare(strict_types=1);

require __DIR__ . '/includes/init.php';

// Signing out changes state, so it is a POST with a CSRF token. A plain
// GET (an old bookmark, a prefetch) just returns to the dashboard.
if (!is_post()) {
    redirect('./');
}
portal_require_post_csrf();
learner_logout();
flash('success', 'You have been signed out.');
redirect('login');
