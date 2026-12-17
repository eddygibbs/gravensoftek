<?php
/**
 * Removes everything the end-to-end tests create in the local database:
 * accounts with e2e-* emails (their enrolments, payments, submissions,
 * notes and notifications cascade), courses titled "E2E …", stray test
 * threads, and the rate-limit counters. CLI only.
 *
 *   php tests/cleanup.php
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit;
}
require dirname(__DIR__) . '/includes/academy/bootstrap.php';

$ids = array_map('intval', array_column(db_all("SELECT id FROM learners WHERE email LIKE 'e2e-%@test.local' OR email LIKE 'e2e-%@example.com'"), 'id'));
if ($ids) {
    $in = in_list($ids);
    foreach (db_all("SELECT proof_key FROM payments WHERE learner_id IN ({$in}) AND proof_key IS NOT NULL", $ids) as $r) {
        storage_delete($r['proof_key']);
    }
    foreach (db_all("SELECT file_key FROM submissions WHERE learner_id IN ({$in}) AND file_key IS NOT NULL", $ids) as $r) {
        storage_delete($r['file_key']);
    }
    db_run("DELETE FROM certificates WHERE learner_id IN ({$in})", $ids);
    db_run("DELETE FROM receipts WHERE learner_id IN ({$in})", $ids);
    db_run("DELETE FROM payments WHERE learner_id IN ({$in})", $ids);
    db_run("DELETE FROM learners WHERE id IN ({$in})", $ids);
}
foreach (db_all("SELECT id FROM courses WHERE title LIKE 'E2E %'") as $c) {
    db_run('DELETE FROM enrolments WHERE course_id = ?', [$c['id']]);
    db_run('DELETE FROM payments WHERE course_id = ?', [$c['id']]);
    db_run('DELETE FROM courses WHERE id = ?', [$c['id']]);
}
db_run("DELETE FROM coupons WHERE code LIKE 'E2E%'");
db_run("DELETE FROM announcements WHERE title LIKE 'E2E %'");
db_run("DELETE FROM live_sessions WHERE title LIKE 'E2E %'");
db_run("DELETE FROM contact_messages WHERE email LIKE 'e2e-%'");
db_run("UPDATE intakes SET meeting_url = NULL WHERE meeting_url LIKE '%e2e-%'");
db_run("DELETE FROM audit_log WHERE details LIKE '%e2e-%@test.local%' OR details LIKE '%E2E %'");
db_run('DELETE FROM rate_limits');
echo 'Cleaned ' . count($ids) . " test account(s).\n";
