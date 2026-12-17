<?php
/**
 * Entry point for admin/ — sends the visitor to the dashboard when they
 * are signed in, and to the login screen when they are not.
 */
$ADMIN_BASE = '';
require __DIR__ . '/includes/bootstrap.php';

redirect(is_logged_in() ? 'dashboard.php' : 'login.php');
