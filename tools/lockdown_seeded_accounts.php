<?php
/**
 * Replace the published default passwords of the seeded accounts.
 *
 * database.sql, the seed migration and the README list sign-ins for the
 * test admin, instructor and learner accounts. On a public server any of
 * them that still uses that password is a way in, so this rewrites it:
 *
 *   - admin@gravensoft.tech gets ADMIN_PASSWORD from the environment, or
 *     a random password that is printed once to the container log;
 *   - every other seeded account gets a random password nobody knows.
 *     Instructors sign in again through a reset link from the admin.
 *
 * Accounts whose password was already changed are left alone, so this is
 * safe to run on every start. It runs automatically in the container when
 * APP_ENV=production, or by hand:
 *
 *   php tools/lockdown_seeded_accounts.php
 */

declare(strict_types=1);

/** @return list<array{0:string,1:string,2:string}> table, email, default password */
function seeded_accounts(): array
{
    return [
        ['users',    'admin@gravensoft.tech',       'Gravensoft@2026'],
        ['users',    'ops@gravensoft.tech',         'Ops@Gravensoft26'],
        ['learners', 'benard@gravensoft.tech',      'Teach@Gravensoft26'],
        ['learners', 'gibson@gravensoft.tech',      'Teach@Gravensoft26'],
        ['learners', 'imran@gravensoft.tech',       'Teach@Gravensoft26'],
        ['learners', 'student@gravensoft.tech',     'Learn@Gravensoft26'],
        ['learners', 'sarah.nambi@gravensoft.tech', 'Sarah@Academy26'],
    ];
}

function lockdown_seeded_accounts(PDO $pdo, callable $say): int
{
    $changed = 0;
    foreach (seeded_accounts() as [$table, $email, $default]) {
        $stmt = $pdo->prepare("SELECT id, password_hash FROM `{$table}` WHERE email = ?");
        $stmt->execute([$email]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row || !password_verify($default, (string) $row['password_hash'])) {
            continue;
        }

        if ($email === 'admin@gravensoft.tech') {
            $given = getenv('ADMIN_PASSWORD');
            if (is_string($given) && strlen($given) >= 12) {
                $password = $given;
                $say("{$email}: default password replaced with ADMIN_PASSWORD");
            } else {
                $password = rtrim(strtr(base64_encode(random_bytes(15)), '+/', 'Kx'), '=');
                $say("{$email}: default password replaced. New password: {$password}");
                $say('  sign in and change it under Settings > Password; this is shown only once');
            }
        } else {
            $password = bin2hex(random_bytes(24));
            $say("{$email}: default password removed (use a reset link to sign in)");
        }

        $pdo->prepare("UPDATE `{$table}` SET password_hash = ? WHERE id = ?")
            ->execute([password_hash($password, PASSWORD_DEFAULT), $row['id']]);
        $changed++;
    }
    if ($changed === 0) {
        $say('no seeded account uses a default password');
    }
    return $changed;
}

// Run directly from the command line.
if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    require dirname(__DIR__) . '/includes/config.php';
    $pdo = db();
    if (!$pdo) {
        fwrite(STDERR, "Cannot connect to the database.\n");
        exit(1);
    }
    lockdown_seeded_accounts($pdo, static function (string $line): void {
        echo $line . PHP_EOL;
    });
} elseif (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
