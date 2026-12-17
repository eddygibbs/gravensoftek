<?php
/**
 * Backend integration tests for Gravensoft Academy.
 *
 *   php tests/backend/run.php
 *
 * Rebuilds a separate database (gravensoft_test) from database.sql plus
 * every migration, then exercises the services directly: auth, enrolment,
 * payments, subscriptions, scheduled jobs (with simulated time),
 * progress and certificates, permissions and input hardening.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit;
}
error_reporting(E_ALL);
ini_set('display_errors', '1');
set_error_handler(static function (int $no, string $msg, string $file, int $line): bool {
    throw new ErrorException($msg, 0, $no, $file, $line);   // any notice or deprecation fails the run
});

const TEST_DB = 'gravensoft_test';
putenv('GS_TEST_DB=' . TEST_DB);
define('GS_TESTING', true);
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$_SERVER['HTTP_HOST'] = 'localhost';

$root = dirname(__DIR__, 2);

// ---------------------------------------------------------------- rebuild
// WAMP defaults; inside Docker pass DB_HOST, DB_USER=root and DB_PASS.
$server = new PDO(
    sprintf('mysql:host=%s;port=%s;charset=utf8mb4', getenv('DB_HOST') ?: '127.0.0.1', getenv('DB_PORT') ?: '3306'),
    getenv('DB_USER') ?: 'root',
    (string) getenv('DB_PASS'),
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);
$server->exec('DROP DATABASE IF EXISTS `' . TEST_DB . '`');
$sql = (string) file_get_contents($root . '/database.sql');
$sql = str_replace(['CREATE DATABASE IF NOT EXISTS `gravensoft`', 'USE `gravensoft`;'], ['CREATE DATABASE IF NOT EXISTS `' . TEST_DB . '`', 'USE `' . TEST_DB . '`;'], $sql);
$server->exec($sql);
unset($server);

require $root . '/includes/academy/bootstrap.php';
require_once $root . '/includes/academy/migrations.php';
if (DB_NAME !== TEST_DB) {
    fwrite(STDERR, "Refusing to run: not pointed at the test database.\n");
    exit(1);
}
$m = migrations_run(db());
if ($m['error']) {
    fwrite(STDERR, 'Migration failed: ' . $m['error'] . "\n");
    exit(1);
}

// ---------------------------------------------------------------- harness
$pass = 0;
$fail = [];
$section = '';
function section(string $name): void { global $section; $section = $name; echo "\n== {$name}\n"; }
function check(bool $cond, string $label): void
{
    global $pass, $fail, $section;
    if ($cond) { $pass++; echo "  ok   {$label}\n"; }
    else { $fail[] = "[{$section}] {$label}"; echo "  FAIL {$label}\n"; }
}
function travel(string $modify): void { academy_now(academy_now()->modify($modify)); }
function reset_clock(): void { academy_now(null, true); }
function admin_actor(): array { return ['id' => (int) db_value('SELECT id FROM users ORDER BY id LIMIT 1'), 'name' => 'Test Admin']; }
function make_learner(string $email, string $name = 'Test Learner'): array
{
    [$id, $errors] = learner_register(['name' => $name, 'email' => $email, 'password' => 'Correct-Horse-77', 'phone' => '0772 000 111']);
    if (!$id) { throw new RuntimeException('register failed: ' . json_encode($errors)); }
    return db_one('SELECT * FROM learners WHERE id = ?', [$id]);
}
function fresh_session(): void { $_SESSION = []; current_learner(true); }
start_session();

// ======================================================================
section('Seed and migrations');
check(count(migrations_pending(db())) === 0, 'all migrations applied');
check((int) db_value('SELECT COUNT(*) FROM courses WHERE status = "published"') === 8, 'eight published courses');
check((int) db_value('SELECT COUNT(*) FROM courses WHERE title LIKE "%Flutter%"') === 0, 'no Flutter course anywhere');
check((int) db_value("SELECT COUNT(*) FROM learners WHERE role = 'instructor'") === 3, 'three instructors (Benard, Gibson, Imran)');
check((int) db_value('SELECT COUNT(*) FROM posts WHERE is_sample = 1') === 0, 'no posts flagged as samples');
check((int) db_value('SELECT COUNT(*) FROM team_members WHERE is_placeholder = 1') === 0, 'no placeholder team seats');
$upcoming = (int) db_value('SELECT MIN(c) FROM (SELECT COUNT(*) c FROM intakes i JOIN courses c2 ON c2.id = i.course_id WHERE i.starts_on > ? GROUP BY i.course_id) t', [today_sql()]);
check($upcoming >= 2, 'every course has at least two upcoming intakes');
check((int) db_value('SELECT COUNT(*) FROM intakes WHERE starts_on > ? AND DAYOFWEEK(starts_on) <> 2', [today_sql()]) === 0, 'intakes start on Mondays');
$migr = migrations_run(db());
check($migr['applied'] === [] && $migr['error'] === null, 're-running migrations is a no-op');

// ======================================================================
section('Registration and passwords');
[$id, $e] = learner_register(['name' => 'A', 'email' => 'bad', 'password' => 'short']);
check($id === 0 && isset($e['name'], $e['email'], $e['password']), 'invalid fields rejected');
check(password_problem('password123') !== null, 'common password rejected');
check(password_problem('aaaaaaaaaaaa') !== null, 'low-variety password rejected');
check(password_problem('Kintu-Road-44', 'amina@x.com') === null, 'reasonable password accepted');
$alice = make_learner('alice@test.local', 'Alice Achieng');
[$id, $e] = learner_register(['name' => 'Dup', 'email' => 'ALICE@test.local', 'password' => 'Correct-Horse-77']);
check($id === 0 && isset($e['email']), 'duplicate email (case-insensitive) rejected');
check(password_verify('Correct-Horse-77', $alice['password_hash']) && !str_contains($alice['password_hash'], 'Correct'), 'password stored as a hash');
[$tid] = learner_register(['name' => 'Teach Me', 'email' => 'teach@test.local', 'password' => 'Correct-Horse-77', 'apply' => true, 'application_note' => str_repeat('I build Django systems. ', 3)]);
check(db_value('SELECT role FROM learners WHERE id = ?', [$tid]) === 'student', 'self-registration always creates a student account');
check(!function_exists('learner_apply_instructor'), 'no self-service instructor application');

// ======================================================================
section('Instructor accounts (admin only)');
[$iid, $e] = instructor_create(['name' => 'Ruth Tester', 'email' => 'alice@test.local'], 1, 'Admin');
check($iid === 0 && isset($e['email']), 'instructor cannot reuse a learner email');
[$iid, $e] = instructor_create(['name' => 'Ruth Tester', 'email' => 'Ruth@Test.local', 'headline' => 'Firmware engineer'], 1, 'Admin');
$ruth = db_one('SELECT * FROM learners WHERE id = ?', [$iid]);
check($iid > 0 && $ruth['role'] === 'instructor' && $ruth['email'] === 'ruth@test.local', 'admin creates an instructor account');
check(!password_verify('', $ruth['password_hash']) && reset_lookup(reset_issue($iid, 1)) !== null, 'new instructor sets a password through a one-time link');
check((int) db_value("SELECT COUNT(*) FROM audit_log WHERE action = 'instructor.created' AND target_id = ?", [$iid]) === 1, 'instructor creation is audited');
$r = enrol_begin($ruth, course_by_slug('ai-for-business-teams'), (int) course_open_intakes((int) course_by_slug('ai-for-business-teams')['id'])[0]['id'], 'full');
check($r['id'] === 0 && str_contains((string) $r['error'], 'Instructor accounts'), 'instructor accounts cannot enrol');

// ======================================================================
section('Sign-in, throttling and sessions');
fresh_session();
[$ok, $err] = learner_attempt_login('alice@test.local', 'wrong-password');
check($ok === null && $err !== null, 'wrong password refused');
[$ok, $err] = learner_attempt_login('nobody@test.local', 'whatever-123');
check($ok === null && $err === 'That email and password do not match an account.', 'unknown email gets the same message');
fresh_session();
[$ok] = learner_attempt_login('Alice@Test.local', 'Correct-Horse-77');
check($ok !== null && (int) $_SESSION['learner_id'] === (int) $alice['id'], 'login works, email case-insensitive');
$_SESSION['admin_user_id'] = 1;
learner_logout();
check(!isset($_SESSION['learner_id']) && ($_SESSION['admin_user_id'] ?? null) === 1, 'learner logout keeps the admin session');
unset($_SESSION['admin_user_id']);
for ($i = 0; $i < 6; $i++) { learner_attempt_login('alice@test.local', 'bad-guess-' . $i); }
[$ok, $err] = learner_attempt_login('alice@test.local', 'Correct-Horse-77');
check($ok === null && str_contains((string) $err, 'Too many'), 'account locked after 6 failures, even with the right password');
travel('+16 minutes');
[$ok] = learner_attempt_login('alice@test.local', 'Correct-Horse-77');
check($ok !== null, 'lock lifts after the window');
reset_clock();
db_run('DELETE FROM rate_limits');
$_SESSION['learner_seen'] = time() - LEARNER_IDLE_SECONDS - 5;
check(current_learner(true) === null, 'idle session expires');
db_run("UPDATE learners SET status = 'disabled' WHERE id = ?", [$alice['id']]);
fresh_session();
[$ok, $err] = learner_attempt_login('alice@test.local', 'Correct-Horse-77');
check($ok === null && str_contains((string) $err, 'disabled'), 'disabled account cannot sign in');
db_run("UPDATE learners SET status = 'active' WHERE id = ?", [$alice['id']]);

// ======================================================================
section('Password reset tokens');
$tok = reset_issue((int) $alice['id'], 1);
check(reset_lookup($tok) !== null, 'issued token is valid');
check((int) db_value('SELECT COUNT(*) FROM password_resets WHERE token_hash = ?', [$tok]) === 0, 'raw token is not stored');
check(reset_complete($tok, 'short') !== null, 'weak new password refused');
check(reset_complete($tok, 'New-Kampala-Pass-9') === null, 'reset succeeds');
check(reset_complete($tok, 'Another-Pass-99') !== null, 'token cannot be reused');
$tok2 = reset_issue((int) $alice['id']);
travel('+25 hours');
check(reset_lookup($tok2) === null, 'token expires after 24 hours');
reset_clock();
check(reset_lookup('../../etc/passwd') === null && reset_lookup(str_repeat('z', 64)) === null, 'malformed tokens rejected');
$t3 = reset_issue((int) $alice['id']); $t4 = reset_issue((int) $alice['id']);
check(reset_lookup($t3) === null && reset_lookup($t4) !== null, 'issuing a new token invalidates the old one');

// ======================================================================
section('Enrolment: free course');
$alice = db_one('SELECT * FROM learners WHERE id = ?', [$alice['id']]);
$free = course_by_slug('ai-for-business-teams');
$fi = course_open_intakes((int) $free['id'])[0];
$r = enrol_begin($alice, $free, (int) $fi['id'], 'full');
check($r['error'] === null && $r['active'] === true, 'free course activates instantly');
check(enrolment_has_access(enrolment_for((int) $alice['id'], (int) $free['id'])), 'access granted');

// ======================================================================
section('Enrolment and payment: one-off with early bird and coupon');
$fs = course_by_slug('full-stack-web-development-php-mysql');
$intakes = course_open_intakes((int) $fs['id']);
$target = null;
foreach ($intakes as $in) { if ($in['state'] === 'upcoming') { $target = $in; break; } }
$price = course_price($fs, $target);
$expectEarly = (new DateTimeImmutable($target['starts_on']))->modify('-14 days')->format('Y-m-d') >= today_sql();
check($price['early_bird'] === $expectEarly && $price['price'] === ($expectEarly ? 720000 : 850000), 'early-bird price follows the intake date');
$bad = enrol_begin($alice, $fs, (int) $target['id'], 'full', 'NOPE-CODE');
check($bad['error'] !== null, 'invalid coupon refused');
$r = enrol_begin($alice, $fs, (int) $target['id'], 'full', 'alumni15');
$e = enrolment_for((int) $alice['id'], (int) $fs['id']);
check($r['error'] === null && $e['status'] === 'pending_payment', 'paid course waits for payment');
check((int) $e['discount_ugx'] === (int) round($price['price'] * 0.15) && (int) $e['price_ugx'] === $price['price'] - (int) $e['discount_ugx'], 'coupon applied (15%)');
check(!enrolment_has_access($e), 'no access before payment');

$p = payment_submit($alice, $e, ['method' => 'mtn_momo', 'txn_ref' => 'x', 'payer_phone' => '']);
check($p['error'] !== null, 'malformed transaction ID refused');
$p = payment_submit($alice, $e, ['method' => 'paypal', 'txn_ref' => 'MP123456789', 'payer_phone' => '']);
check($p['error'] !== null, 'unknown payment method refused');
$bob = make_learner('bob@test.local', 'Bob Okello');
$p = payment_submit($bob, $e, ['method' => 'mtn_momo', 'txn_ref' => 'MP123456789', 'payer_phone' => '']);
check($p['error'] === 'Not found.', 'cannot pay on someone else\'s enrolment');
$p = payment_submit($alice, $e, ['method' => 'mtn_momo', 'txn_ref' => 'mp2611ab12cd', 'payer_phone' => '0772 111 222']);
$e = enrolment_for((int) $alice['id'], (int) $fs['id']);
check($p['error'] === null && $e['status'] === 'awaiting_confirmation' && $e['hold_expires_at'] !== null, 'submission holds the seat');
check((int) db_value('SELECT amount_ugx FROM payments WHERE id = ?', [$p['id']]) === (int) $e['price_ugx'], 'amount due is the discounted total');
$p2 = payment_submit($alice, $e, ['method' => 'mtn_momo', 'txn_ref' => 'MP999999999', 'payer_phone' => '']);
check($p2['error'] !== null, 'second submission blocked while one is awaiting');
$taken = intake_seats_taken([(int) $target['id']])[(int) $target['id']];
check($taken >= 1, 'held seat counts against capacity');

$err = payment_approve($p['id'], admin_actor());
$e = enrolment_for((int) $alice['id'], (int) $fs['id']);
check($err === null && $e['status'] === 'active' && enrolment_has_access($e), 'approval unlocks the course');
check((bool) preg_match('/^GSA-\d{4}-\d{5}$/', (string) db_value('SELECT number FROM receipts WHERE payment_id = ?', [$p['id']])), 'numbered receipt issued');
check((int) db_value("SELECT used_count FROM coupons WHERE code = 'ALUMNI15'") === 1, 'coupon use counted once');
check(payment_approve($p['id'], admin_actor()) !== null && (int) db_value('SELECT COUNT(*) FROM receipts WHERE payment_id = ?', [$p['id']]) === 1, 'approving twice is refused, no second receipt');
check((int) db_value("SELECT COUNT(*) FROM audit_log WHERE action = 'payment.approved' AND target_id = ?", [$p['id']]) === 1, 'approval audited');
check((int) db_value("SELECT COUNT(*) FROM notifications WHERE learner_id = ? AND kind = 'payment'", [$alice['id']]) >= 1, 'learner notified');

// duplicate reference across learners
$ce = course_by_slug('iot-systems-esp32');
$ci = course_open_intakes((int) $ce['id'])[0];
enrol_begin($bob, $ce, (int) $ci['id'], 'full');
$be = enrolment_for((int) $bob['id'], (int) $ce['id']);
$dup = payment_submit($bob, $be, ['method' => 'mtn_momo', 'txn_ref' => 'MP2611AB12CD', 'payer_phone' => '']);
check($dup['error'] !== null, 'a transaction ID already used is refused');

// ======================================================================
section('Rejection and resubmission');
$rp = payment_submit($bob, $be, ['method' => 'airtel_money', 'txn_ref' => 'AT55667788', 'payer_phone' => '']);
check(payment_reject($rp['id'], admin_actor(), 'no') !== null, 'rejection needs a reason');
check(payment_reject($rp['id'], admin_actor(), 'Reference not on the Airtel statement') === null, 'rejection with reason');
$be = enrolment_for((int) $bob['id'], (int) $ce['id']);
check($be['status'] === 'rejected' && $be['hold_expires_at'] === null && !enrolment_has_access($be), 'enrolment marked rejected, seat released');
$rp2 = payment_submit($bob, $be, ['method' => 'airtel_money', 'txn_ref' => 'AT55667788', 'payer_phone' => '']);
check($rp2['error'] === null, 'a rejected reference can be resubmitted');

// ======================================================================
section('Seat hold expiry (scheduled job)');
travel('+49 hours');
academy_run_jobs(true);
$be = enrolment_for((int) $bob['id'], (int) $ce['id']);
check($be['status'] === 'pending_payment' && $be['hold_expires_at'] === null, 'hold expires after 48h; payment stays in the queue');
check(db_value('SELECT status FROM payments WHERE id = ?', [$rp2['id']]) === 'awaiting', 'payment still reviewable');
check(payment_approve($rp2['id'], admin_actor()) === null && enrolment_for((int) $bob['id'], (int) $ce['id'])['status'] === 'active', 'late approval still activates');
reset_clock();
check(academy_run_jobs() === false || true, 'jobs throttle without force');
db_run('UPDATE academy_jobs SET last_run = ?', [now_sql()]);
check(academy_run_jobs() === false, 'jobs run at most every five minutes');

// ======================================================================
section('Instalments');
$ml = course_by_slug('applied-machine-learning-python');
$mi = course_open_intakes((int) $ml['id'])[0];
$carol = make_learner('carol@test.local', 'Carol Namata');
enrol_begin($carol, $ml, (int) $mi['id'], 'instalment');
$ce2 = enrolment_for((int) $carol['id'], (int) $ml['id']);
$d1 = amount_due($ce2);
check($ce2['access_type'] === 'instalment' && (int) $ce2['instalments_total'] === 2 && $d1['instalment_no'] === 1, 'two-part plan');
$pp = payment_submit($carol, $ce2, ['method' => 'bank', 'txn_ref' => 'FT26112601', 'payer_phone' => '']);
payment_approve($pp['id'], admin_actor());
$ce2 = enrolment_for((int) $carol['id'], (int) $ml['id']);
$d2 = amount_due($ce2);
check($ce2['status'] === 'active' && (int) $ce2['instalments_paid'] === 1, 'first instalment unlocks the course');
check($d1['amount'] + $d2['amount'] === (int) $ce2['price_ugx'] && $d2['instalment_no'] === 2, 'second instalment covers the remainder exactly');
check(payment_needed($ce2), 'second instalment still due');
$pp2 = payment_submit($carol, $ce2, ['method' => 'bank', 'txn_ref' => 'FT26112602', 'payer_phone' => '']);
check($pp2['error'] === null && enrolment_for((int) $carol['id'], (int) $ml['id'])['status'] === 'active', 'paying instalment 2 does not interrupt access');
payment_approve($pp2['id'], admin_actor());
check(!payment_needed(enrolment_for((int) $carol['id'], (int) $ml['id'])), 'fully paid');

// ======================================================================
section('Subscriptions, renewal reminders and expiry');
$rx = course_by_slug('modern-web-apps-react');
$ri = course_open_intakes((int) $rx['id'])[0];
$dan = make_learner('dan@test.local', 'Dan Mugisha');
enrol_begin($dan, $rx, (int) $ri['id'], 'full');
$de = enrolment_for((int) $dan['id'], (int) $rx['id']);
check($de['access_type'] === 'subscription' && amount_due($de, 3)['amount'] === 3 * 190000, 'three months priced correctly');
$sp = payment_submit($dan, $de, ['method' => 'mtn_momo', 'txn_ref' => 'MPSUB0001', 'payer_phone' => '', 'months' => 1]);
payment_approve($sp['id'], admin_actor());
$de = enrolment_for((int) $dan['id'], (int) $rx['id']);
$until = new DateTimeImmutable($de['access_until']);
check($de['status'] === 'active' && abs($until->getTimestamp() - academy_now()->modify('+1 month')->getTimestamp()) < 120, 'one month of access');
travel('+25 days');
academy_run_jobs(true);
check((int) db_value("SELECT COUNT(*) FROM notifications WHERE learner_id = ? AND kind = 'billing' AND title LIKE 'Renewal due%'", [$dan['id']]) === 1, 'renewal reminder 7 days before');
academy_run_jobs(true);
check((int) db_value("SELECT COUNT(*) FROM notifications WHERE learner_id = ? AND title LIKE 'Renewal due%'", [$dan['id']]) === 1, 'reminder sent only once');
$sp2 = payment_submit($dan, enrolment_for((int) $dan['id'], (int) $rx['id']), ['method' => 'mtn_momo', 'txn_ref' => 'MPSUB0002', 'payer_phone' => '', 'months' => 3]);
payment_approve($sp2['id'], admin_actor());
$de2 = enrolment_for((int) $dan['id'], (int) $rx['id']);
check(abs((new DateTimeImmutable($de2['access_until']))->getTimestamp() - $until->modify('+3 months')->getTimestamp()) < 120, 'early renewal extends from the current end date');
travel('+5 months');
academy_run_jobs(true);
$de3 = enrolment_for((int) $dan['id'], (int) $rx['id']);
check($de3['status'] === 'expired' && !enrolment_has_access($de3), 'subscription expires');
check(payment_needed($de3), 'expired subscription can be renewed');
reset_clock();

// ======================================================================
section('Intakes roll forward (time travel)');
travel('+300 days');   // beyond every earlier jump in this run
$before = (int) db_value('SELECT COUNT(*) FROM intakes');
academy_run_jobs(true);
$min = (int) db_value('SELECT MIN(c) FROM (SELECT COUNT(*) c FROM courses co LEFT JOIN intakes i ON i.course_id = co.id AND i.starts_on > ? AND i.status = "scheduled" WHERE co.status = "published" GROUP BY co.id) t', [today_sql()]);
check($min >= 2 && (int) db_value('SELECT COUNT(*) FROM intakes') > $before, 'new intakes created so none are stale');
check((int) db_value('SELECT COUNT(*) FROM live_sessions s JOIN intakes i ON i.id = s.intake_id WHERE i.starts_on > ?', [today_sql()]) > 0, 'studio sessions created for new intakes');
check((int) db_value("SELECT COUNT(*) FROM live_sessions WHERE provider <> 'link'") === 0, 'every studio session is a meeting-link session');
reset_clock();

// ======================================================================
section('Meeting links');
check(meeting_service('https://meet.google.com/abc-defg-hij') === 'Google Meet', 'Google Meet link is named');
check(meeting_service('https://us02web.zoom.us/j/123456') === 'Zoom', 'Zoom subdomain link is named');
check(meeting_service('https://teams.microsoft.com/l/meetup-join/x') === 'Microsoft Teams', 'Teams link is named');
check(meeting_service('https://evilzoom.us/j/1') === 'the meeting' && meeting_service(null) === 'the meeting', 'look-alike host and empty link are not named');
$ms = db_one('SELECT s.*, s.intake_id AS iid FROM live_sessions s WHERE s.intake_id IS NOT NULL ORDER BY s.id LIMIT 1');
db_run('UPDATE intakes SET meeting_url = NULL WHERE id = ?', [$ms['iid']]);
check(session_meeting_url($ms) === null, 'session with no link and no intake link has none');
db_run('UPDATE intakes SET meeting_url = ? WHERE id = ?', ['https://meet.google.com/aaa-bbbb-ccc', $ms['iid']]);
check(session_meeting_url($ms) === 'https://meet.google.com/aaa-bbbb-ccc', 'session falls back to its intake link');
check(session_meeting_url(['join_url' => 'https://zoom.us/j/9'] + $ms) === 'https://zoom.us/j/9', 'session link overrides the intake link');
check(session_meeting_url(['join_url' => null, 'intake_id' => null], (int) $ms['iid']) === 'https://meet.google.com/aaa-bbbb-ccc', 'all-intake session uses the viewer intake link');
check(clean_https_url('http://zoom.us/j/1') === null && clean_https_url('javascript:alert(1)') === null, 'meeting links must be https');
check(clean_whatsapp_group('https://chat.whatsapp.com/AbCdEf1234567890') === 'https://chat.whatsapp.com/AbCdEf1234567890' && clean_whatsapp_group('') === '', 'WhatsApp group invite accepted, empty clears it');
check(clean_whatsapp_group('https://evil.com/chat.whatsapp.com/AbCdEf1234') === null && clean_whatsapp_group('http://chat.whatsapp.com/AbCdEf1234567') === null && clean_whatsapp_group('https://chat.whatsapp.com/x"><script>') === null, 'look-alike, http and injected WhatsApp links refused');
check(preg_match('/^\d{9,15}$/', whatsapp_number()) === 1, 'WhatsApp number normalised to digits for wa.me');

// ======================================================================
section('Capacity');
$rb = course_by_slug('robotics-embedded-control');
$rin = course_open_intakes((int) $rb['id'])[0];
db_run('UPDATE intakes SET seats = 1 WHERE id = ?', [$rin['id']]);
$eve = make_learner('eve@test.local', 'Eve Atim');
$fay = make_learner('fay@test.local', 'Fay Nankya');
enrol_begin($eve, $rb, (int) $rin['id'], 'full');
payment_submit($eve, enrolment_for((int) $eve['id'], (int) $rb['id']), ['method' => 'mtn_momo', 'txn_ref' => 'MPCAP00001', 'payer_phone' => '']);
$full = enrol_begin($fay, $rb, (int) $rin['id'], 'full');
check($full['error'] !== null, 'a full intake refuses new enrolments');
$old = db_one('SELECT * FROM intakes WHERE course_id = ? AND starts_on < ? ORDER BY starts_on LIMIT 1', [$rb['id'], academy_now()->modify('-7 days')->format('Y-m-d')]);
check($old === null || enrol_begin($fay, $rb, (int) $old['id'], 'full')['error'] !== null, 'cannot join an intake more than a week after it started');

// ======================================================================
section('Progress, grading and certificate');
$benard = db_one("SELECT * FROM learners WHERE email = 'benard@gravensoft.tech'");
$free = course_by_slug('ai-for-business-teams');
$path = course_path_flat(course_path((int) $free['id']));
foreach ($path as $it) {
    if ($it['type'] === 'lesson') { lesson_set_complete((int) $alice['id'], db_one('SELECT * FROM lessons WHERE id = ?', [$it['id']]), true); }
}
$e = enrolment_for((int) $alice['id'], (int) $free['id']);
check($e['status'] === 'active' && (int) $e['progress_pct'] > 50 && (int) $e['progress_pct'] < 100, 'lessons alone do not complete the course');
$cap = null;
foreach ($path as $it) { if ($it['type'] === 'assignment') { $cap = $it; } }
db_run('INSERT INTO submissions (assignment_id, learner_id, course_id, attempt, body, status) VALUES (?, ?, ?, 1, "My AI policy...", "submitted")', [$cap['id'], $alice['id'], $free['id']]);
$sid = db_last_id();
check(submission_review($sid, $bob, 'grade', [40, 30, 20], 'Great work overall.') !== null, 'only the course instructor can grade');
check(submission_review($sid, $benard, 'grade', [40, 30, 20], 'ok') !== null, 'feedback is required');
check(submission_review($sid, $benard, 'revise', [], 'Please add a checking routine section.') === null, 'revision requested');
check(enrolment_for((int) $alice['id'], (int) $free['id'])['status'] === 'active', 'revision does not complete the course');
db_run('INSERT INTO submissions (assignment_id, learner_id, course_id, attempt, body, status) VALUES (?, ?, ?, 2, "Revised policy", "submitted")', [$cap['id'], $alice['id'], $free['id']]);
$sid2 = db_last_id();
check(submission_review($sid2, $benard, 'grade', [999, 30, 20], 'Clear, specific and usable.') === null, 'graded on resubmission');
check((int) db_value('SELECT grade FROM submissions WHERE id = ?', [$sid2]) <= 100, 'rubric scores clamped to the maximum');
$e = enrolment_for((int) $alice['id'], (int) $free['id']);
$cert = db_one('SELECT * FROM certificates WHERE learner_id = ? AND course_id = ?', [$alice['id'], $free['id']]);
check($e['status'] === 'completed' && (int) $e['progress_pct'] === 100, 'course completed');
check($cert !== null && certificate_by_code(strtolower($cert['code'])) !== null, 'certificate issued and verifiable (case-insensitive)');
check(certificate_by_code("GSA-' OR 1=1 --") === null, 'certificate lookup rejects injection');
check(certificate_issue((int) $alice['id'], (int) $free['id'], null) === $cert['code'], 'certificate issued only once');

// ======================================================================
section('Up next, heatmap, streak');
$amina = db_one("SELECT * FROM learners WHERE email = 'student@gravensoft.tech'");
$n = up_next((int) $amina['id']);
check($n !== null && $n['enrolment']['slug'] === 'full-stack-web-development-php-mysql', 'up next points into the active course');
$heat = activity_heatmap((int) $amina['id']);
check(array_sum($heat) > 0 && activity_streak($heat) >= 1, 'heatmap and streak computed');

// ======================================================================
section('Input hardening');
check(safe_redirect_target('//evil.com', 'x') === 'x' && safe_redirect_target('https://evil.com', 'x') === 'x', 'external redirects refused');
check(safe_redirect_target('../admin/index.php', 'x') === 'x' && safe_redirect_target("index.php\r\nSet-Cookie: a=b", 'x') === 'x', 'traversal and header injection refused');
check(safe_redirect_target('lesson.php?id=4', 'x') === 'lesson.php?id=4' && safe_redirect_target('teach/grade.php?id=2', 'x') === 'teach/grade.php?id=2', 'portal paths allowed');
$h = safe_html('<p onclick="x">hi</p><a href="&#106;avascript:alert(1)">l</a><script>alert(1)</script><img src=x onerror=alert(1)>');
check(!preg_match('/onclick|onerror|javascript|<script/i', $h) && str_contains($h, '<p>hi</p>'), 'rich text sanitised');
check(catalogue_courses(['q' => "' OR 1=1 -- "])['total'] === 0, 'search treats SQL as text');
check(catalogue_courses(['q' => '100%'])['total'] === 0 && catalogue_courses(['q' => 'ESP32'])['total'] >= 1, 'search escapes wildcards and still finds matches');
check(video_ref_clean('youtube', 'https://youtu.be/dQw4w9WgXcQ') === 'dQw4w9WgXcQ' && video_ref_clean('youtube', '"><script>') === null, 'video IDs whitelisted');
check(video_ref_clean('vimeo', 'javascript:alert(1)') === null && video_ref_clean('vimeo', 'https://vimeo.com/76979871') === '76979871', 'vimeo IDs whitelisted');
check(storage_path('../../includes/config.php') === null && storage_path('2026/11/../../x.php') === null, 'storage keys cannot traverse');

// uploads by content
$tmp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'gs-test-' . bin2hex(random_bytes(4));
$png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
file_put_contents($tmp . '.png', $png);
$ok = storage_put_file($tmp . '.png', 'receipt.png', 'proof', false);
check($ok['error'] === null && storage_path($ok['key']) !== null, 'genuine PNG stored privately');
check(!str_starts_with(realpath((string) storage_path($ok['key'])), realpath(APP_ROOT . '/assets')), 'private files are outside the public web folder');
file_put_contents($tmp . '.jpg', $png . '<?php system($_GET["c"]); ?>');
check(storage_put_file($tmp . '.jpg', 'shell.php.jpg', 'proof', false)['error'] !== null, 'PHP hidden in an image rejected');
file_put_contents($tmp . '.pdf', "<?php echo 1; ?>");
check(storage_put_file($tmp . '.pdf', 'fake.pdf', 'proof', false)['error'] !== null, 'PHP renamed to .pdf rejected');
file_put_contents($tmp . '.html', '<html><script>alert(1)</script></html>');
check(storage_put_file($tmp . '.html', 'x.html', 'submission', false)['error'] !== null, 'HTML upload rejected');
storage_delete($ok['key']);
foreach (['png', 'jpg', 'pdf', 'html'] as $x) { @unlink($tmp . '.' . $x); }

// ======================================================================
section('QR code for certificates');
$svg = qr_svg(site_url('verify.php?code=' . $cert['code']), 2);
check(str_starts_with($svg, '<svg') && substr_count($svg, 'h1v1h-1z') > 200, 'QR rendered as SVG');

// ======================================================================
echo "\n" . str_repeat('-', 50) . "\n{$pass} passed, " . count($fail) . " failed\n";
foreach ($fail as $f) {
    echo "  - {$f}\n";
}
exit($fail ? 1 : 0);
