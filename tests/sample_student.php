<?php
/**
 * Creates (or refreshes) one fully used student account so every screen
 * of the Academy can be seen populated. Local review only — CLI.
 *
 *   php tests/sample_student.php           create / refresh
 *   php tests/sample_student.php --remove  delete the account and its data
 *
 * Sarah Nambi has used every feature:
 *  - AI for Business Teams (free)   completed, certificate, capstone in the Showcase
 *  - IoT Systems with the ESP32     paid in full, completed, certificate, featured capstone
 *  - Full-Stack PHP & MySQL         instalment 1 of 2 paid, ~40% through, graded / revise /
 *                                   awaiting-grade assignments, notes, Q&A, studios attended
 *  - Modern Web Apps with React     monthly subscription, renewal due in 5 days
 *  - Applied Machine Learning       first payment rejected, resubmitted with proof (awaiting)
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit;
}
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
require dirname(__DIR__) . '/includes/academy/bootstrap.php';

const EMAIL = 'sarah.nambi@gravensoft.tech';
const PASSWORD = 'Sarah@Academy26';

// ------------------------------------------------------------ remove
$existing = db_one('SELECT id FROM learners WHERE email = ?', [EMAIL]);
if ($existing) {
    $sid0 = (int) $existing['id'];
    foreach (db_all('SELECT proof_key FROM payments WHERE learner_id = ? AND proof_key IS NOT NULL', [$sid0]) as $r) {
        storage_delete($r['proof_key']);
    }
    db_run('DELETE FROM certificates WHERE learner_id = ?', [$sid0]);
    db_run('DELETE FROM receipts WHERE learner_id = ?', [$sid0]);
    db_run('DELETE FROM payments WHERE learner_id = ?', [$sid0]);
    db_run('DELETE FROM audit_log WHERE details LIKE ?', ['%' . EMAIL . '%']);
    db_run('DELETE FROM learners WHERE id = ?', [$sid0]);
}
if (in_array('--remove', $argv, true)) {
    echo "Removed " . EMAIL . "\n";
    exit(0);
}

// ------------------------------------------------------------ helpers
$NOW = academy_now();
$at = static fn(int $daysAgo, int $h = 19, int $m = 0): string => $NOW->modify("-{$daysAgo} days")->setTime($h, $m)->format('Y-m-d H:i:s');
$course = static fn(string $slug): array => db_one('SELECT * FROM courses WHERE slug = ?', [$slug]);
$admin = ['id' => (int) db_value('SELECT id FROM users WHERE role = "admin" ORDER BY id LIMIT 1'), 'name' => 'Gravensoft Administrator'];
$teacher = static fn(string $email): int => (int) db_value('SELECT id FROM learners WHERE email = ?', [$email]);
$benard = $teacher('benard@gravensoft.tech');
$gibson = $teacher('gibson@gravensoft.tech');

function items(int $courseId): array
{
    return course_path_flat(course_path($courseId));
}
function log_activity(int $uid, int $cid, string $kind, ?int $ref, string $when): void
{
    db_run('INSERT INTO activity_log (learner_id, course_id, kind, ref_id, day, created_at) VALUES (?, ?, ?, ?, ?, ?)', [$uid, $cid, $kind, $ref, substr($when, 0, 10), $when]);
}
function complete_lesson(int $uid, int $cid, int $lid, string $when, ?string $notes = null): void
{
    db_run('INSERT INTO lesson_progress (learner_id, lesson_id, course_id, completed_at, notes, last_viewed_at) VALUES (?, ?, ?, ?, ?, ?)',
        [$uid, $lid, $cid, $when, $notes, $when]);
    log_activity($uid, $cid, 'lesson', $lid, $when);
}
function submit(int $uid, int $cid, int $aid, int $attempt, string $body, ?string $link, string $when, string $status = 'submitted',
                ?int $grade = null, ?array $scores = null, ?string $feedback = null, ?int $grader = null, ?string $gradedAt = null): int
{
    db_run('INSERT INTO submissions (assignment_id, learner_id, course_id, attempt, body, link_url, status, grade, rubric_scores, feedback, graded_by, graded_at, submitted_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [$aid, $uid, $cid, $attempt, $body, $link, $status, $grade, $scores ? json_encode($scores) : null, $feedback, $grader, $gradedAt, $when]);
    $id = (int) db_value('SELECT MAX(id) FROM submissions WHERE assignment_id = ? AND learner_id = ?', [$aid, $uid]);
    log_activity($uid, $cid, 'submission', $aid, $when);
    return $id;
}
function pay(array $e, int $amount, string $method, string $purpose, ?int $instNo, ?int $months, string $ref, string $phone, string $when,
             string $status, array $admin, ?string $reviewedAt, ?string $reason = null, ?string $proofKey = null, ?string $proofName = null): int
{
    db_run('INSERT INTO payments (enrolment_id, learner_id, course_id, amount_ugx, method, purpose, instalment_no, period_months, txn_ref, payer_phone,
                proof_key, proof_name, status, reject_reason, reviewed_by, reviewed_at, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [$e['id'], $e['learner_id'], $e['course_id'], $amount, $method, $purpose, $instNo, $months, $ref, $phone, $proofKey, $proofName, $status,
         $reason, $status === 'awaiting' ? null : $admin['id'], $reviewedAt, $when]);
    $pid = db_last_id();
    if ($status === 'approved') {
        $number = receipt_issue(db_one('SELECT * FROM payments WHERE id = ?', [$pid]));
        db_run('UPDATE receipts SET issued_at = ? WHERE number = ?', [$reviewedAt, $number]);
    }
    if ($status !== 'awaiting') {
        db_run('INSERT INTO audit_log (actor_type, actor_id, actor_name, action, target_type, target_id, details, ip_address, created_at) VALUES ("admin", ?, ?, ?, "payment", ?, ?, "127.0.0.1", ?)',
            [$admin['id'], $admin['name'], 'payment.' . $status, $pid, ugx($amount) . ' · ' . $ref . ' · ' . EMAIL . ($reason ? ' · ' . $reason : ''), $reviewedAt]);
    }
    return $pid;
}
function notice(int $uid, string $kind, string $title, string $body, string $link, string $when, bool $read = true): void
{
    db_run('INSERT INTO notifications (learner_id, kind, title, body, link, read_at, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)',
        [$uid, $kind, $title, $body, $link, $read ? $when : null, $when]);
}
function enrol(int $uid, array $c, int $intakeId, string $status, string $type, int $list, int $price, int $instTotal, int $instPaid, ?string $activated, string $created, ?string $until = null, ?string $hold = null): array
{
    db_run('INSERT INTO enrolments (learner_id, course_id, intake_id, status, access_type, list_price_ugx, price_ugx, instalments_total, instalments_paid,
                access_until, hold_expires_at, activated_at, last_activity_at, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [$uid, $c['id'], $intakeId, $status, $type, $list, $price, $instTotal, $instPaid, $until, $hold, $activated, $activated, $created]);
    return db_one('SELECT * FROM enrolments WHERE id = ?', [db_last_id()]);
}

// ------------------------------------------------------------ account
db_run(
    "INSERT INTO learners (role, status, name, email, password_hash, phone, headline, bio, weekly_goal, portfolio_public, portfolio_slug, last_login_at, last_seen_at, created_at)
     VALUES ('student', 'active', 'Sarah Nambi', ?, ?, '0701 554 218', 'Operations officer learning to build the systems I use',
             'I coordinate operations for a produce distributor in Nakawa and kept running into the limits of our spreadsheets. I am learning to build the tools myself: sensors for our cold room, and a web system for stock and sales.',
             4, 1, 'sarah-nambi', ?, ?, ?)",
    [EMAIL, password_hash(PASSWORD, PASSWORD_DEFAULT), $at(0, 7, 40), $at(0, 7, 40), $at(112, 10, 5)]
);
$uid = db_last_id();

// ================================================================ 1. free course, completed
$ai = $course('ai-for-business-teams');
$aiIntake = intake_create($ai, next_monday($NOW->modify('-105 days'))->format('Y-m-d'), false);
$aiStart = (new DateTimeImmutable((string) db_value('SELECT starts_on FROM intakes WHERE id = ?', [$aiIntake])));
$aiDaysAgo = (int) $aiStart->diff($NOW)->days;
$e = enrol($uid, $ai, $aiIntake, 'active', 'free', 0, 0, 1, 0, $at($aiDaysAgo + 2, 20, 12), $at($aiDaysAgo + 2, 20, 12));
log_activity($uid, (int) $ai['id'], 'enrol', (int) $e['id'], $at($aiDaysAgo + 2, 20, 12));
$d = $aiDaysAgo;
foreach (items((int) $ai['id']) as $i => $it) {
    if ($it['type'] === 'lesson') {
        complete_lesson($uid, (int) $ai['id'], (int) $it['id'], $at($d, 20, 10 + $i * 3), $i === 1 ? "Role, task, audience, constraints, example.\nAsk it to list its assumptions." : null);
        $d -= 2;
    } else {
        $sub = $at($d, 21, 5);
        $graded = $at($d - 2, 9, 40);
        $sid = submit($uid, (int) $ai['id'], (int) $it['id'], 1,
            "AI use policy — Distribution team\n\nApproved: drafting customer and supplier replies; summarising delivery reports; cleaning district and product names in spreadsheets.\n\nNever: pasting customer phone numbers, staff records or bank details into public AI tools; sending AI-written figures without checking them against the ledger; using AI for HR decisions.\n\nChecking routine: the person who sends it checks every number, name and date against the source, and marks the draft \"checked\" in the shared folder.",
            null, $sub, 'graded', 92, [38, 33, 21], 'This is a policy a team could adopt tomorrow. The checking routine is specific and the forbidden list targets the real risks. Consider naming who approves new tools.', $benard, $graded);
        notice($uid, 'grade', 'Graded: Capstone: an AI use policy for your team — 92/100', 'This is a policy a team could adopt tomorrow.', 'assignment.php?id=' . (int) $it['id'], $graded);
        academy_now(new DateTimeImmutable($graded));
        enrolment_recompute($uid, (int) $ai['id']);
        academy_now(null, true);
        $code = (string) db_value('SELECT code FROM certificates WHERE learner_id = ? AND course_id = ?', [$uid, $ai['id']]);
        notice($uid, 'certificate', 'Certificate issued: ' . $ai['title'], 'Congratulations on finishing.', 'certificate.php?code=' . $code, $graded);
        db_run("INSERT INTO showcase_items (learner_id, course_id, submission_id, title, summary, status, approved_at, created_at)
                VALUES (?, ?, ?, 'An AI use policy for a produce distributor', ?, 'approved', ?, ?)",
            [$uid, $ai['id'], $sid, 'A one-page policy for a twelve-person distribution team in Nakawa: three approved uses, three forbidden ones, and a checking routine that makes the sender responsible for every figure. Adopted by the team the week it was written.', $at($d - 4, 11), $at($d - 3, 18)]);
        notice($uid, 'showcase', 'Your capstone is in the Showcase', '"An AI use policy for a produce distributor" is now public.', 'certificates.php', $at($d - 4, 11));
    }
}

// ================================================================ 2. IoT, paid in full, completed
$iot = $course('iot-systems-esp32');
$iotIntake = intake_create($iot, next_monday($NOW->modify('-96 days'))->format('Y-m-d'), false);
$iotStart = new DateTimeImmutable((string) db_value('SELECT starts_on FROM intakes WHERE id = ?', [$iotIntake]));
$iD = (int) $iotStart->diff($NOW)->days;
$e = enrol($uid, $iot, $iotIntake, 'pending_payment', 'paid', 650000, 560000, 1, 0, null, $at($iD + 20, 13, 2));
pay($e, 560000, 'mtn_momo', 'full', null, null, 'MP2608KQ4T71', '0701 554 218', $at($iD + 19, 13, 20), 'approved', $admin, $at($iD + 19, 16, 45));
db_run("UPDATE enrolments SET status = 'active', instalments_paid = 1, activated_at = ? WHERE id = ?", [$at($iD + 19, 16, 45), $e['id']]);
notice($uid, 'payment', 'Payment confirmed: ' . $iot['title'], 'Your course is unlocked.', 'course.php?id=' . $iot['id'], $at($iD + 19, 16, 45));
$d = $iD;
$scores = [13 => [[34, 28, 20], 82, 'Clean state machine and the long-press works. Debounce the button in software too — the video shows one double trigger.'],
           14 => [[36, 30, 22], 88, 'Your calibration table is excellent: dry, wet and three soil samples. Averaging five readings was the right call.'],
           15 => [[23, 31, 18, 19], 91, 'A genuinely useful system. Buffering through the four-hour outage, and flagging the silent node at the top of the dashboard, is exactly the point of the course. Strong handover note.']];
foreach (items((int) $iot['id']) as $i => $it) {
    if ($it['type'] === 'lesson') {
        complete_lesson($uid, (int) $iot['id'], (int) $it['id'], $at($d, 20, 5 + $i), $i === 5 ? "Dry air: 3010, water: 1290. Map, then check by hand in Mukono soil." : null);
        $d -= 3;
    } else {
        [$sc, $grade, $fb] = $scores[(int) $it['id']] ?? [[30, 30, 20], 80, 'Good work.'];
        $sub = $at($d, 21, 30);
        $graded = $at($d - 1, 10, 15);
        $cap = !empty($it['is_capstone']);
        $sid = submit($uid, (int) $iot['id'], (int) $it['id'], 1,
            $cap ? "Cold-room monitor for our produce store in Kalerwe. Two ESP32 nodes (temperature/humidity at the door and at the back wall), MQTT to a Raspberry Pi gateway, Node-RED dashboard on the office PC. Readings are buffered in flash during power cuts — it survived a four-hour outage on day three and replayed 48 readings in order. An SMS-style alert fires above 8 °C for ten minutes."
                 : 'Code, wiring photo and a short video are linked. Notes on what I would change are in the README.',
            null, $sub, 'graded', $grade, $sc, $fb, $gibson, $graded);
        notice($uid, 'grade', 'Graded: ' . $it['title'] . ' — ' . $grade . '/100', excerpt_text($fb, 120), 'assignment.php?id=' . (int) $it['id'], $graded);
        if ($cap) {
            academy_now(new DateTimeImmutable($graded));
            enrolment_recompute($uid, (int) $iot['id']);
            academy_now(null, true);
            $code = (string) db_value('SELECT code FROM certificates WHERE learner_id = ? AND course_id = ?', [$uid, $iot['id']]);
            notice($uid, 'certificate', 'Certificate issued: ' . $iot['title'], 'Congratulations on finishing.', 'certificate.php?code=' . $code, $graded);
            db_run("INSERT INTO showcase_items (learner_id, course_id, submission_id, title, summary, status, featured, approved_at, created_at)
                    VALUES (?, ?, ?, 'Cold-room monitor for a Kalerwe produce store', ?, 'approved', 1, ?, ?)",
                [$uid, $iot['id'], $sid, 'Two ESP32 sensor nodes, an MQTT gateway and a twenty-second dashboard that tells the store manager whether the cold room is safe. Readings survive power cuts and replay when the network returns; a silent node goes to the top of the screen. Running in the store since the end of the course.', $at($d - 3, 12), $at($d - 2, 19)]);
            notice($uid, 'showcase', 'Featured in the Showcase', '"Cold-room monitor for a Kalerwe produce store" is now public and featured.', 'certificates.php', $at($d - 3, 12), false);
        }
    }
}
// studio attendance + an answered question
foreach (db_all('SELECT id, starts_at FROM live_sessions WHERE intake_id = ? ORDER BY starts_at LIMIT 6', [$iotIntake]) as $s) {
    log_activity($uid, (int) $iot['id'], 'session', (int) $s['id'], date('Y-m-d H:i:s', strtotime($s['starts_at']) + 300));
}
$lid = (int) db_value('SELECT id FROM lessons WHERE course_id = ? AND title LIKE ?', [$iot['id'], 'Buffering%']);
db_run('INSERT INTO discussion_threads (course_id, lesson_id, learner_id, title, body, is_answered, reply_count, last_activity_at, created_at) VALUES (?, ?, ?, ?, ?, 1, 1, ?, ?)',
    [$iot['id'], $lid, $uid, 'How much flash can I use for buffering?', 'If the network is down for a whole weekend at one reading every five minutes, will the ESP32 run out of space?', $at($iD - 50, 21, 2), $at($iD - 50, 20, 15)]);
$tid = db_last_id();
db_run('INSERT INTO discussion_replies (thread_id, learner_id, body, is_instructor, is_pinned, created_at) VALUES (?, ?, ?, 1, 1, ?)',
    [$tid, $gibson, "A weekend is about 580 readings. At roughly 40 bytes each that is under 25 KB, and the default SPIFFS partition gives you over a megabyte. You are fine for weeks.\n\nTwo tips: write in batches of ten so you are not wearing the flash with every reading, and store a sequence number so you can spot gaps when replaying.", $at($iD - 50, 21, 2)]);
log_activity($uid, (int) $iot['id'], 'question', $tid, $at($iD - 50, 20, 15));
notice($uid, 'answer', 'Gibson replied to your question', '"How much flash can I use for buffering?"', 'lesson.php?id=' . $lid, $at($iD - 50, 21, 2));

// ================================================================ 3. Full-Stack, instalments, in progress
$fs = $course('full-stack-web-development-php-mysql');
$fsIntake = (int) db_value("SELECT id FROM intakes WHERE course_id = ? AND starts_on <= ? AND ends_on >= ? AND status = 'scheduled' ORDER BY starts_on DESC LIMIT 1", [$fs['id'], today_sql(), today_sql()]);
$fsStart = new DateTimeImmutable((string) db_value('SELECT starts_on FROM intakes WHERE id = ?', [$fsIntake]));
$fD = (int) $fsStart->diff($NOW)->days;
$e = enrol($uid, $fs, $fsIntake, 'pending_payment', 'instalment', 850000, 720000, 2, 0, null, $at($fD + 36, 12, 30));
pay($e, 360000, 'airtel_money', 'instalment', 1, null, 'AT26101187342', '0701 554 218', $at($fD + 35, 9, 12), 'approved', $admin, $at($fD + 35, 14, 3));
db_run("UPDATE enrolments SET status = 'active', instalments_paid = 1, activated_at = ? WHERE id = ?", [$at($fD + 35, 14, 3), $e['id']]);
notice($uid, 'payment', 'Payment confirmed: ' . $fs['title'], 'Instalment 1 of 2 received. Your course is unlocked.', 'course.php?id=' . $fs['id'], $at($fD + 35, 14, 3));

$fsItems = items((int) $fs['id']);
$lessonDays = [$fD, $fD - 1, $fD - 3, $fD - 5, $fD - 6, $fD - 8, 3, 2, 0];   // last three this week
$notes = [1 => "WAMP: php -v shows 8.4.28. Commit early, commit often.", 4 => "Store money as whole shillings in INT. Never FLOAT.", 5 => "One fact, one place. Index every foreign key."];
$li = 0;
$assignmentSeen = 0;
foreach ($fsItems as $it) {
    if ($it['type'] === 'lesson' && $li < 9) {
        $day = $lessonDays[$li];
        complete_lesson($uid, (int) $fs['id'], (int) $it['id'], $at($day, $li >= 6 ? 7 : 20, 15 + $li * 4), $notes[$li] ?? null);
        $li++;
    } elseif ($it['type'] === 'assignment') {
        $assignmentSeen++;
        if ($assignmentSeen === 1) {
            submit($uid, (int) $fs['id'], (int) $it['id'], 1, 'Product page for the hardware shop: ten products in a semantic table, a search form with a visible label, contact section. Tested at 360 px and with the accessibility inspector.',
                'https://github.com/', $at($fD - 4, 22, 10), 'graded', 88, [36, 31, 21],
                'Very tidy markup and you fixed the label issue before I could mention it. The table caption is a nice touch. Next time, check the focus outline on the search button against the maroon background.', $benard, $at($fD - 6, 9, 30));
            notice($uid, 'grade', 'Graded: Shop front — 88/100', 'Very tidy markup.', 'assignment.php?id=' . (int) $it['id'], $at($fD - 6, 9, 30));
        } elseif ($assignmentSeen === 2) {
            submit($uid, (int) $fs['id'], (int) $it['id'], 1, "Schema attached. Products, categories, suppliers, customers, sales and sale_lines with foreign keys. Report queries included.\n\nDesign decision: I store the customer's balance on the customers table so the report is fast.",
                null, $at(6, 21, 40), 'revise', null, null,
                "Good structure overall, and your report queries are right. One thing to change before I grade it: don't store the balance on customers — it will drift from the sales and payments that produce it. Compute it from sale lines and payments (a view works), then resubmit.", $benard, $at(5, 8, 50));
            notice($uid, 'grade', 'Revision requested: Schema for the hardware shop', "Don't store the balance on customers — compute it.", 'assignment.php?id=' . (int) $it['id'], $at(5, 8, 50));
            submit($uid, (int) $fs['id'], (int) $it['id'], 2, "Revised: removed customers.balance. Added a customer_balances view that sums sale totals minus payments per customer, and indexed payments.customer_id. The unpaid-balances report now reads from the view.",
                null, $at(1, 21, 15));
        }
    }
}
// questions: one answered + pinned, one still open
$q1 = (int) db_value('SELECT id FROM lessons WHERE course_id = ? AND title LIKE ?', [$fs['id'], 'Querying%']);
db_run('INSERT INTO discussion_threads (course_id, lesson_id, learner_id, title, body, is_answered, reply_count, last_activity_at, created_at) VALUES (?, ?, ?, ?, ?, 1, 2, ?, ?)',
    [$fs['id'], $q1, $uid, 'Why GROUP BY p.id and not p.name?', 'Two products could have the same name in different categories. Is that why the report groups by id?', $at(2, 22, 30), $at(3, 7, 40)]);
$tid = db_last_id();
db_run('INSERT INTO discussion_replies (thread_id, learner_id, body, is_instructor, is_pinned, created_at) VALUES (?, ?, ?, 1, 1, ?)',
    [$tid, $benard, "Exactly that. Names are for people, ids are for the database. \"Cement 50kg\" from two suppliers is two products; grouping by name would merge their sales. Group by the key, then show the name.", $at(3, 12, 5)]);
db_run('INSERT INTO discussion_replies (thread_id, learner_id, body, is_instructor, is_pinned, created_at) VALUES (?, ?, ?, 0, 0, ?)',
    [$tid, $uid, 'Makes sense — our stock sheet has exactly that problem with two kinds of iron sheets. Thank you!', $at(2, 22, 30)]);
log_activity($uid, (int) $fs['id'], 'question', $tid, $at(3, 7, 40));
notice($uid, 'answer', 'Your instructor replied to your question', '"Why GROUP BY p.id and not p.name?"', 'lesson.php?id=' . $q1, $at(3, 12, 5), false);
$q2 = (int) db_value('SELECT id FROM lessons WHERE course_id = ? AND title LIKE ?', [$fs['id'], 'PHP 8.4 the modern way%']);
db_run('INSERT INTO discussion_threads (course_id, lesson_id, learner_id, title, body, is_answered, reply_count, last_activity_at, created_at) VALUES (?, ?, ?, ?, ?, 0, 0, ?, ?)',
    [$fs['id'], $q2, $uid, 'Enum or lookup table for sale status?', 'For paid / partial / credit, should I use a PHP enum with a VARCHAR column, or a sale_statuses table? The lesson uses an enum but our accountant may want to add statuses later.', $at(0, 7, 20), $at(0, 7, 20)]);
log_activity($uid, (int) $fs['id'], 'question', db_last_id(), $at(0, 7, 20));
foreach (db_all('SELECT id, starts_at FROM live_sessions WHERE intake_id = ? AND starts_at < ? ORDER BY starts_at', [$fsIntake, now_sql()]) as $s) {
    log_activity($uid, (int) $fs['id'], 'session', (int) $s['id'], date('Y-m-d H:i:s', strtotime($s['starts_at']) + 240));
}
notice($uid, 'announcement', 'Week 3: bring your schema to the studio', 'This week\'s studio is a schema review.', 'course.php?id=' . $fs['id'], $at(2, 9, 0));

// ================================================================ 4. React, monthly subscription
$rx = $course('modern-web-apps-react');
$rxIntake = (int) db_value("SELECT id FROM intakes WHERE course_id = ? AND starts_on <= ? AND ends_on >= ? AND status = 'scheduled' ORDER BY starts_on DESC LIMIT 1", [$rx['id'], today_sql(), today_sql()]);
$e = enrol($uid, $rx, $rxIntake, 'pending_payment', 'subscription', 190000, 190000, 1, 0, null, $at(26, 18, 0));
pay($e, 190000, 'mtn_momo', 'subscription', null, 1, 'MP2611RX0193', '0701 554 218', $at(26, 18, 10), 'approved', $admin, $at(25, 10, 20));
db_run("UPDATE enrolments SET status = 'active', instalments_paid = 1, activated_at = ?, access_until = ?, renewal_notified = 1 WHERE id = ?",
    [$at(25, 10, 20), $NOW->modify('+5 days')->setTime(10, 20)->format('Y-m-d H:i:s'), $e['id']]);
notice($uid, 'payment', 'Payment confirmed: ' . $rx['title'], 'One month of access. Receipt in your billing history.', 'course.php?id=' . $rx['id'], $at(25, 10, 20));
notice($uid, 'billing', 'Renewal due ' . $NOW->modify('+5 days')->format('j M') . ': ' . $rx['title'], 'Renew before then to keep access without a gap.', 'checkout.php?enrolment=' . $e['id'], $at(2, 6, 0), false);
$rxLessons = 0;
foreach (items((int) $rx['id']) as $it) {
    if ($it['type'] === 'lesson' && $rxLessons < 4) {
        complete_lesson($uid, (int) $rx['id'], (int) $it['id'], $at(22 - $rxLessons * 4, 21, 0), $rxLessons === 1 ? 'type Status = "pending" | "picked" | "delivered"' : null);
        $rxLessons++;
    } elseif ($it['type'] === 'assignment') {
        submit($uid, (int) $rx['id'], (int) $it['id'], 1, 'StatusBadge, RiderCard, OrderRow and EmptyState, all typed. Usage examples in the README; keyboard and screen-reader checked.', 'https://github.com/', $at(4, 22, 0));
        break;
    }
}

// ================================================================ 5. Machine learning: rejected, then resubmitted (awaiting)
$ml = $course('applied-machine-learning-python');
$mlIntake = (int) db_value("SELECT id FROM intakes WHERE course_id = ? AND starts_on > ? AND status = 'scheduled' ORDER BY starts_on LIMIT 1", [$ml['id'], today_sql()]);
$mlPrice = course_price($ml, db_one('SELECT * FROM intakes WHERE id = ?', [$mlIntake]))['price'];
$e = enrol($uid, $ml, $mlIntake, 'pending_payment', 'paid', 950000, $mlPrice, 1, 0, null, $at(4, 19, 30));
pay($e, $mlPrice, 'mtn_momo', 'full', null, null, 'MP2611ZZ8810', '0701 554 218', $at(4, 19, 45), 'rejected', $admin, $at(3, 11, 0),
    'Reference not found on the MTN statement — please check the transaction ID in your SMS.');
notice($uid, 'payment', 'Payment could not be confirmed', 'Reason: Reference not found on the MTN statement — you can submit the payment details again.', 'checkout.php?enrolment=' . $e['id'], $at(3, 11, 0));

// a payment screenshot for the admin proof viewer
$im = imagecreatetruecolor(420, 300);
imagefill($im, 0, 0, imagecolorallocate($im, 255, 204, 0));
$ink = imagecolorallocate($im, 20, 20, 20);
foreach (['Mobile Money', '', 'You have sent UGX ' . number_format($mlPrice), 'to GRAVENSOFT TECH LTD', 'Ref: MP2611ZZ8801', 'Date: ' . $NOW->modify('-1 day')->format('d/m/Y H:i')] as $i => $line) {
    imagestring($im, $i === 0 ? 5 : 4, 24, 30 + $i * 36, $line, $ink);
}
$tmp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'sarah-proof.png';
imagepng($im, $tmp);
$stored = storage_put_file($tmp, 'momo-confirmation.png', 'proof', false);
@unlink($tmp);
pay($e, $mlPrice, 'mtn_momo', 'full', null, null, 'MP2611ZZ8801', '0701 554 218', $at(1, 20, 5), 'awaiting', $admin, null, null, $stored['key'], $stored['name']);
db_run("UPDATE enrolments SET status = 'awaiting_confirmation', hold_expires_at = ? WHERE id = ?", [$NOW->modify('+28 hours')->format('Y-m-d H:i:s'), $e['id']]);

// ================================================================ everyday rhythm for the heatmap and streak
foreach ([104, 101, 99, 97, 93, 90, 88, 86, 83, 80, 78, 76, 73, 71, 69, 66, 64, 62, 59, 57, 55, 48, 45, 41, 38, 34, 31, 29, 27, 24, 20, 17, 15, 13, 11, 9, 7, 4, 1] as $daysAgo) {
    log_activity($uid, $daysAgo > 60 ? (int) $iot['id'] : (int) $fs['id'], 'session', null, $at($daysAgo, 20, 30));
}
notice($uid, 'welcome', 'Welcome to Gravensoft Academy', 'Browse the catalogue and pick an intake when you are ready.', 'index.php', $at(112, 10, 5));

// progress for the active courses, computed by the real service
enrolment_recompute($uid, (int) $fs['id']);
enrolment_recompute($uid, (int) $rx['id']);

$summary = db_all('SELECT c.title, e.status, e.access_type, e.progress_pct FROM enrolments e JOIN courses c ON c.id = e.course_id WHERE e.learner_id = ? ORDER BY e.id', [$uid]);
echo "Created Sarah Nambi (" . EMAIL . " / " . PASSWORD . ")\n";
foreach ($summary as $r) {
    printf("  %-48s %-22s %-12s %3d%%\n", $r['title'], $r['status'], $r['access_type'], $r['progress_pct']);
}
echo '  certificates: ' . db_value('SELECT COUNT(*) FROM certificates WHERE learner_id = ?', [$uid]) . ', payments: ' . db_value('SELECT COUNT(*) FROM payments WHERE learner_id = ?', [$uid])
   . ', notifications: ' . db_value('SELECT COUNT(*) FROM notifications WHERE learner_id = ?', [$uid]) . ' (' . notifications_unread($uid) . " unread)\n";
