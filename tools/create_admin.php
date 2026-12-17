<?php
/**
 * Create (or reset) an admin console account from the command line.
 *
 *   php tools/create_admin.php "Full Name" email@example.com 'Password' [admin|editor]
 *
 * If the email already exists, its name, password and role are updated and
 * the account is re-enabled. CLI only; the tools/ folder is denied over HTTP.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/includes/config.php';

[$name, $email, $password, $role] = array_pad(array_slice($argv, 1), 4, null);
$role = $role ?: 'admin';
if (!$name || !$email || !$password || !filter_var($email, FILTER_VALIDATE_EMAIL) || !in_array($role, ['admin', 'editor'], true)) {
    fwrite(STDERR, "Usage: php tools/create_admin.php \"Full Name\" email@example.com 'Password' [admin|editor]\n");
    exit(1);
}
if (strlen($password) < 10) {
    fwrite(STDERR, "Use a password of at least 10 characters.\n");
    exit(1);
}
if (!db()) {
    fwrite(STDERR, "Cannot connect to the database. Is MySQL running?\n");
    exit(1);
}

$email = strtolower(trim($email));
$hash = password_hash($password, PASSWORD_DEFAULT);
$existing = db_value('SELECT id FROM users WHERE email = ?', [$email]);
if ($existing) {
    db_run("UPDATE users SET name = ?, password_hash = ?, role = ?, status = 'active' WHERE id = ?", [$name, $hash, $role, $existing]);
    echo "Updated {$role} account {$email}.\n";
} else {
    db_run("INSERT INTO users (name, email, password_hash, role, status) VALUES (?, ?, ?, ?, 'active')", [$name, $email, $hash, $role]);
    echo "Created {$role} account {$email}.\n";
}
