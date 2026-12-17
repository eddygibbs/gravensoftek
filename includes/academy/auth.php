<?php
/**
 * Academy authentication — learners and instructors.
 *
 * Learner sign-in state lives under its own session keys (learner_*), so
 * it is independent of the CMS admin sign-in (admin_user_id).
 */

declare(strict_types=1);

const LEARNER_IDLE_SECONDS = 2 * 60 * 60;   // sign out after 2 h idle
const LOGIN_MAX_PER_IP     = 20;            // attempts / 15 min / IP
const LOGIN_MAX_PER_EMAIL  = 6;             // failures / 15 min / account
const RESET_TTL_HOURS      = 24;

/** The signed-in learner row, or null. Applies the idle timeout. */
function current_learner(bool $refresh = false): ?array
{
    static $cache = false;
    if ($refresh) {
        $cache = false;
    }
    if ($cache !== false) {
        return $cache;
    }
    start_session();
    $id = (int) ($_SESSION['learner_id'] ?? 0);
    if ($id <= 0) {
        return $cache = null;
    }
    $last = (int) ($_SESSION['learner_seen'] ?? 0);
    if ($last > 0 && time() - $last > LEARNER_IDLE_SECONDS) {
        learner_logout();
        $_SESSION['learner_notice'] = 'You were signed out after a period of inactivity.';
        return $cache = null;
    }
    $row = db_one('SELECT * FROM learners WHERE id = ? LIMIT 1', [$id]);
    if (!$row || $row['status'] === 'disabled') {
        learner_logout();
        return $cache = null;
    }
    $_SESSION['learner_seen'] = time();
    // Touch last_seen at most once every five minutes.
    if (!$row['last_seen_at'] || strtotime($row['last_seen_at']) < time() - 300) {
        db_run('UPDATE learners SET last_seen_at = NOW() WHERE id = ?', [$id]);
    }
    return $cache = $row;
}

function is_instructor(?array $learner = null): bool
{
    $learner ??= current_learner();
    return $learner !== null && $learner['role'] === 'instructor' && $learner['status'] === 'active';
}

/** Gate a portal page. $base is the relative path to learn/. */
function require_learner(string $base = ''): array
{
    $me = current_learner();
    if ($me) {
        return $me;
    }
    $target = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
    $query = (string) ($_SERVER['QUERY_STRING'] ?? '');
    $prefix = str_contains($base, '../') ? 'teach/' : '';
    $next = $prefix . $target . ($query !== '' ? '?' . $query : '');
    redirect($base . 'login?next=' . rawurlencode($next));
}

/**
 * Gate a learner-only page (dashboard, catalogue, enrolment, billing,
 * certificates). Instructor accounts teach and never enrol, so they are
 * sent to their studio instead.
 */
function require_student(string $base = ''): array
{
    $me = require_learner($base);
    if (is_instructor($me)) {
        redirect($base . 'teach/');
    }
    return $me;
}

function require_instructor(string $base = '../'): array
{
    $me = require_learner($base);
    if (!is_instructor($me)) {
        flash('error', 'The instructor studio is open to approved instructors only.');
        redirect($base . './');
    }
    return $me;
}

/**
 * Check credentials. Returns [learner|null, error|null]. Throttles by IP
 * and by account, and always runs a hash so timing does not reveal
 * whether an email is registered.
 */
function learner_attempt_login(string $email, string $password): array
{
    $email = mb_strtolower(trim($email));
    $ipBucket = 'login-ip:' . client_ip();
    $acctBucket = 'login-acct:' . $email;

    if (!rate_limit_hit($ipBucket, LOGIN_MAX_PER_IP, 900) || rate_limited($acctBucket, LOGIN_MAX_PER_EMAIL)) {
        return [null, 'Too many sign-in attempts. Please wait 15 minutes and try again.'];
    }

    $row = db_one('SELECT * FROM learners WHERE email = ? LIMIT 1', [$email]);
    // A real hash of a random string, so unknown emails cost the same time.
    $hash = $row['password_hash'] ?? '$2y$12$Dwh7HpdEqTrwA2yJ7SXcw.2fRcMPcXT0VPsux.d5cccZFqKMYQehW';
    $ok = password_verify($password, $hash);

    if (!$row || !$ok) {
        rate_limit_hit($acctBucket, LOGIN_MAX_PER_EMAIL, 900);
        return [null, 'That email and password do not match an account.'];
    }
    if ($row['status'] === 'disabled') {
        return [null, 'This account has been disabled. Contact the Academy team if you think this is a mistake.'];
    }

    rate_limit_clear($acctBucket);
    if (password_needs_rehash($row['password_hash'], PASSWORD_DEFAULT)) {
        db_run('UPDATE learners SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $row['id']]);
    }
    learner_start_session((int) $row['id']);
    db_run('UPDATE learners SET last_login_at = NOW() WHERE id = ?', [$row['id']]);
    activity_record((int) $row['id'], 'login');
    return [$row, null];
}

function learner_start_session(int $id): void
{
    start_session();
    if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
        session_regenerate_id(true);   // new ID on sign-in (fixation defence)
    }
    $_SESSION['learner_id'] = $id;
    $_SESSION['learner_seen'] = time();
    unset($_SESSION['learner_notice']);   // a fresh sign-in supersedes any idle notice
    current_learner(true);
}

/** Sign the learner out without touching an admin sign-in. */
function learner_logout(): void
{
    start_session();
    unset($_SESSION['learner_id'], $_SESSION['learner_seen']);
    if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
        session_regenerate_id(true);
    }
}

/** Password policy. Returns an error message or null. */
function password_problem(string $password, string $email = '', string $name = ''): ?string
{
    if (mb_strlen($password) < 10) {
        return 'Use at least 10 characters.';
    }
    if (mb_strlen($password) > 200) {
        return 'That password is too long.';
    }
    $lower = mb_strtolower($password);
    $common = ['password12', 'password123', '1234567890', 'qwertyuiop', 'gravensoft1', 'iloveyou12', 'kampala123', 'uganda1234'];
    if (in_array($lower, $common, true)) {
        return 'That password is too common.';
    }
    $local = mb_strtolower(strtok($email, '@') ?: '');
    if ($local !== '' && mb_strlen($local) >= 4 && str_contains($lower, $local)) {
        return 'Avoid using your email address in the password.';
    }
    if (count(array_unique(mb_str_split($password))) < 5) {
        return 'Use a more varied password.';
    }
    return null;
}

/**
 * Create an account. Returns [id|0, errors[]].
 *
 * Always a student account: instructor accounts are created by an admin
 * (instructor_create).
 *
 * @param array{name:string,email:string,password:string,phone?:string} $data
 */
function learner_register(array $data): array
{
    $errors = [];
    $name = trim($data['name']);
    $email = mb_strtolower(trim($data['email']));
    $password = $data['password'];

    if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
        $errors['name'] = 'Enter your full name.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
        $errors['email'] = 'Enter a valid email address.';
    }
    if ($p = password_problem($password, $email, $name)) {
        $errors['password'] = $p;
    }
    $phone = trim((string) ($data['phone'] ?? ''));
    if ($phone !== '' && preg_match('/^[+0-9 ()-]{7,20}$/', $phone) !== 1) {
        $errors['phone'] = 'Enter a valid phone number, e.g. 0772 123 456.';
    }
    if ($errors) {
        return [0, $errors];
    }
    if (db_value('SELECT id FROM learners WHERE email = ?', [$email])) {
        return [0, ['email' => 'An account with this email already exists. Sign in instead, or reset your password.']];
    }

    $ok = db_run(
        'INSERT INTO learners (role, status, name, email, password_hash, phone) VALUES ("student", "active", ?, ?, ?, ?)',
        [$name, $email, password_hash($password, PASSWORD_DEFAULT), $phone ?: null]
    );
    if ($ok === false) {
        return [0, ['email' => 'The account could not be created. Please try again.']];
    }
    $id = db_last_id();
    notify($id, 'welcome', 'Welcome to Gravensoft Academy', 'Browse the catalogue and pick an intake when you are ready.', 'index.php');
    return [$id, []];
}

/**
 * Admin only: create an instructor account. It has no usable password;
 * the admin hands over a one-time set-password link (reset_issue).
 * Returns [id|0, errors[]].
 *
 * @param array{name:string,email:string,headline?:string,expertise?:string,phone?:string} $data
 */
function instructor_create(array $data, int $adminUserId, string $adminName): array
{
    $errors = [];
    $name = trim($data['name']);
    $email = mb_strtolower(trim($data['email']));
    $phone = trim((string) ($data['phone'] ?? ''));
    if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
        $errors['name'] = 'Enter the instructor\'s full name.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
        $errors['email'] = 'Enter a valid email address.';
    } elseif (db_value('SELECT id FROM learners WHERE email = ?', [$email])) {
        $errors['email'] = 'An account already uses this email. Instructor accounts are separate from learner accounts, so use another address.';
    }
    if ($phone !== '' && preg_match('/^[+0-9 ()-]{7,20}$/', $phone) !== 1) {
        $errors['phone'] = 'Enter a valid phone number, e.g. 0772 123 456.';
    }
    if ($errors) {
        return [0, $errors];
    }
    db_run(
        'INSERT INTO learners (role, status, name, email, password_hash, phone, headline, expertise) VALUES ("instructor", "active", ?, ?, ?, ?, ?, ?)',
        [$name, $email, password_hash(random_token(32), PASSWORD_DEFAULT), $phone ?: null,
         mb_substr(trim((string) ($data['headline'] ?? '')), 0, 160) ?: null, mb_substr(trim((string) ($data['expertise'] ?? '')), 0, 300) ?: null]
    );
    $id = db_last_id();
    notify($id, 'welcome', 'Welcome to the Gravensoft Academy studio', 'Start by creating your first course. The Academy team reviews it before it goes live.', 'teach/index.php');
    audit('admin', $adminUserId, $adminName, 'instructor.created', 'learner', $id, $email);
    return [$id, []];
}

// ---------------------------------------------------------------------
// Password reset tokens
// ---------------------------------------------------------------------

/**
 * Issue a one-time reset token and return the raw token (only its hash is
 * stored). Earlier unused tokens for the account are invalidated.
 */
function reset_issue(int $learnerId, ?int $byAdminUserId = null): string
{
    $token = random_token(32);
    db_run('UPDATE password_resets SET used_at = NOW() WHERE learner_id = ? AND used_at IS NULL', [$learnerId]);
    db_run(
        'INSERT INTO password_resets (learner_id, token_hash, expires_at, created_by_user_id) VALUES (?, ?, ?, ?)',
        [$learnerId, hash('sha256', $token), academy_now()->modify('+' . RESET_TTL_HOURS . ' hours')->format('Y-m-d H:i:s'), $byAdminUserId]
    );
    return $token;
}

/** The reset row for a raw token if it is valid and unused, else null. */
function reset_lookup(string $token): ?array
{
    if (preg_match('/^[a-f0-9]{64}$/', $token) !== 1) {
        return null;
    }
    return db_one(
        'SELECT r.*, l.email, l.name FROM password_resets r JOIN learners l ON l.id = r.learner_id
         WHERE r.token_hash = ? AND r.used_at IS NULL AND r.expires_at > ? AND l.status <> "disabled" LIMIT 1',
        [hash('sha256', $token), now_sql()]
    );
}

/** Consume a token and set the new password. Returns an error or null. */
function reset_complete(string $token, string $password): ?string
{
    $row = reset_lookup($token);
    if (!$row) {
        return 'This reset link is invalid or has expired. Ask for a new one.';
    }
    if ($p = password_problem($password, $row['email'], $row['name'])) {
        return $p;
    }
    db_run('UPDATE password_resets SET used_at = NOW() WHERE id = ?', [$row['id']]);
    db_run('UPDATE learners SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $row['learner_id']]);
    notify((int) $row['learner_id'], 'security', 'Your password was changed', 'If this was not you, contact the Academy team straight away.', 'profile.php');
    return null;
}

/**
 * Self-service request. When mail is enabled the link is emailed; the
 * response is identical whether or not the address exists.
 */
function reset_request(string $email, string $resetUrlBase): void
{
    $email = mb_strtolower(trim($email));
    if (!rate_limit_hit('reset-ip:' . client_ip(), 5, 3600) || !rate_limit_hit('reset-acct:' . $email, 3, 3600)) {
        return;
    }
    $row = db_one('SELECT id, name, email FROM learners WHERE email = ? AND status <> "disabled"', [$email]);
    if (!$row || setting('mail_enabled') !== '1') {
        return;
    }
    $token = reset_issue((int) $row['id']);
    $link = $resetUrlBase . '?token=' . $token;
    academy_mail($row['email'], 'Reset your Gravensoft Academy password',
        "Hello {$row['name']},\n\nUse this link within " . RESET_TTL_HOURS . " hours to choose a new password:\n{$link}\n\nIf you did not ask for this, ignore this email.\n\nGravensoft Academy");
}

/** Send a plain-text email when mail is enabled. */
function academy_mail(string $to, string $subject, string $body): bool
{
    if (setting('mail_enabled') !== '1' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return false;
    }
    // With SMTP the sender must be an address the mail provider has
    // verified, so MAIL_FROM wins over the support address in settings.
    $from = MAIL_FROM !== '' ? MAIL_FROM : academy_setting('academy_support_email', setting('contact_email', 'hello@gravensoft.tech'));
    $from = str_replace(["\r", "\n"], '', $from);
    $subject = str_replace(["\r", "\n"], '', $subject);
    if (SMTP_HOST !== '') {
        require_once APP_ROOT . '/includes/mailer.php';
        return smtp_send($to, $subject, $body, $from, 'Gravensoft Academy');
    }
    $headers = 'From: Gravensoft Academy <' . $from . ">\r\nContent-Type: text/plain; charset=UTF-8";
    return @mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, $headers);
}
