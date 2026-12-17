<?php
declare(strict_types=1);

require __DIR__ . '/includes/init.php';
$me = require_student();

$r = db_one(
    'SELECT r.*, p.method, p.txn_ref, p.purpose, p.instalment_no, p.period_months, p.created_at AS paid_at, p.reviewed_at,
            c.title AS course_title, l.name AS learner_name, l.email, l.phone, e.instalments_total, e.price_ugx AS course_total,
            (SELECT COALESCE(SUM(p2.amount_ugx), 0) FROM payments p2 WHERE p2.enrolment_id = p.enrolment_id AND p2.status = "approved" AND p2.id <= p.id) AS paid_to_date
     FROM receipts r JOIN payments p ON p.id = r.payment_id JOIN courses c ON c.id = p.course_id
     JOIN learners l ON l.id = r.learner_id JOIN enrolments e ON e.id = p.enrolment_id
     WHERE r.id = ? AND r.learner_id = ?',
    [get_int('id'), (int) $me['id']]
);
if (!$r) {
    http_response_code(404);
    flash('error', 'That receipt could not be found.');
    redirect('billing');
}
$verifyUrl = site_url('verify.php?receipt=' . rawurlencode($r['number']) . '&seal=' . rawurlencode(receipt_seal($r)));

portal_start(['title' => 'Receipt ' . $r['number'], 'active' => 'billing', 'me' => $me,
    'crumbs' => [['label' => 'Billing', 'href' => 'billing'], ['label' => $r['number']]],
    'actions' => '<button class="btn btn--sm btn--ghost no-print" type="button" data-print>Print or save as PDF</button>']);
?>
<?= receipt_document($r, $verifyUrl, $SITE) ?>
<?php portal_end(); ?>
