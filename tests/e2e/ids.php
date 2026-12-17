<?php
// Prints JSON with object ids the security tests try to reach without
// permission. CLI only.
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit;
}
require dirname(__DIR__, 2) . '/includes/academy/bootstrap.php';

$amina = (int) db_value("SELECT id FROM learners WHERE email = 'student@gravensoft.tech'");
$fs = (int) db_value("SELECT id FROM courses WHERE slug = 'full-stack-web-development-php-mysql'");
$aminaIntake = (int) db_value('SELECT intake_id FROM enrolments WHERE learner_id = ? AND course_id = ?', [$amina, $fs]);
echo json_encode([
    'aminaReceipt'     => (int) db_value('SELECT id FROM receipts WHERE learner_id = ? ORDER BY id LIMIT 1', [$amina]),
    'aminaSubmission'  => (int) db_value('SELECT id FROM submissions WHERE learner_id = ? ORDER BY id LIMIT 1', [$amina]),
    'aminaPayment'     => (int) db_value('SELECT id FROM payments WHERE learner_id = ? ORDER BY id LIMIT 1', [$amina]),
    'fullstackLesson'  => (int) db_value('SELECT id FROM lessons WHERE course_id = ? AND is_preview = 0 ORDER BY id LIMIT 1', [$fs]),
    'fullstackTask'    => (int) db_value('SELECT id FROM assignments WHERE course_id = ? ORDER BY id LIMIT 1', [$fs]),
    'aminaSession'     => (int) db_value('SELECT id FROM live_sessions WHERE intake_id = ? ORDER BY starts_at LIMIT 1', [$aminaIntake]),
    'otherIntakeSession' => (int) db_value('SELECT id FROM live_sessions WHERE course_id = ? AND intake_id <> ? ORDER BY id LIMIT 1', [$fs, $aminaIntake]),
    'aminaEnrolment'   => (int) db_value('SELECT id FROM enrolments WHERE learner_id = ? AND course_id = ?', [$amina, $fs]),
    'benardCourse'     => $fs,
    'aminaIntake'      => $aminaIntake,
    'e2eSession'       => (int) db_value("SELECT id FROM live_sessions WHERE title LIKE 'E2E Studio %' ORDER BY id DESC LIMIT 1"),
]);
