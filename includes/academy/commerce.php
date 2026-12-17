<?php
/**
 * Enrolment and manual payments.
 *
 * Flow: enrol → checkout shows payment instructions → learner submits a
 * transaction reference (and optional proof) → seat held for N hours →
 * an admin approves (access unlocks, receipt issued) or rejects with a
 * reason. No payment gateway is involved.
 */

declare(strict_types=1);

const PAY_METHODS = [
    'mtn_momo'     => 'MTN Mobile Money',
    'airtel_money' => 'Airtel Money',
    'bank'         => 'Bank transfer',
    'cash'         => 'Cash',
    'other'        => 'Other',
];
const LEARNER_PAY_METHODS = ['mtn_momo', 'airtel_money', 'bank'];

const ENROLMENT_LABELS = [
    'pending_payment'       => 'Payment needed',
    'awaiting_confirmation' => 'Awaiting confirmation',
    'active'                => 'Active',
    'completed'             => 'Completed',
    'expired'               => 'Expired',
    'cancelled'             => 'Cancelled',
    'rejected'              => 'Payment rejected',
];

function enrolment_for(int $learnerId, int $courseId): ?array
{
    return db_one('SELECT * FROM enrolments WHERE learner_id = ? AND course_id = ? LIMIT 1', [$learnerId, $courseId]);
}

/** Does this enrolment currently unlock course content? */
function enrolment_has_access(?array $e): bool
{
    if (!$e || !in_array($e['status'], ['active', 'completed'], true)) {
        return false;
    }
    return $e['access_until'] === null || $e['access_until'] > now_sql();
}

/**
 * Who may open course content: the learner with access, or the course's
 * own instructor (preview). Returns [allowed, enrolment|null, role].
 */
function course_access(array $me, array $course): array
{
    if ((int) $course['instructor_id'] === (int) $me['id']) {
        return [true, enrolment_for((int) $me['id'], (int) $course['id']), 'instructor'];
    }
    $e = enrolment_for((int) $me['id'], (int) $course['id']);
    return [enrolment_has_access($e), $e, 'learner'];
}

/**
 * Start (or restart) an enrolment.
 *
 * @return array{id:int, error:?string, active:bool}
 */
function enrol_begin(array $me, array $course, int $intakeId, string $plan, string $couponCode = ''): array
{
    $fail = static fn(string $m): array => ['id' => 0, 'error' => $m, 'active' => false];

    if ($course['status'] !== 'published') {
        return $fail('This course is not open for enrolment.');
    }
    if (($me['role'] ?? '') === 'instructor') {
        return $fail('Instructor accounts teach on the Academy and cannot enrol in courses.');
    }
    $intake = db_one("SELECT * FROM intakes WHERE id = ? AND course_id = ? AND status = 'scheduled'", [$intakeId, $course['id']]);
    $openFrom = academy_now()->modify('-' . LATE_JOIN_DAYS . ' days')->format('Y-m-d');
    if (!$intake || $intake['starts_on'] < $openFrom) {
        return $fail('Choose one of the open intakes.');
    }

    $existing = enrolment_for((int) $me['id'], (int) $course['id']);
    if ($existing && in_array($existing['status'], ['active', 'completed', 'awaiting_confirmation'], true)) {
        return ['id' => (int) $existing['id'], 'error' => null, 'active' => $existing['status'] !== 'awaiting_confirmation'];
    }

    $taken = intake_seats_taken([(int) $intake['id']])[(int) $intake['id']] ?? 0;
    if ($taken >= (int) $intake['seats']) {
        return $fail('That intake is full. Pick the next one.');
    }

    $price = course_price($course, $intake);
    $model = $price['model'];

    if ($model === 'free') {
        $id = enrolment_upsert($existing, [
            'learner_id' => $me['id'], 'course_id' => $course['id'], 'intake_id' => $intake['id'],
            'status' => 'active', 'access_type' => 'free', 'list_price_ugx' => 0, 'price_ugx' => 0,
            'discount_ugx' => 0, 'coupon_id' => null, 'instalments_total' => 1, 'instalments_paid' => 0,
            'access_until' => null, 'hold_expires_at' => null, 'activated_at' => now_sql(),
        ]);
        notify((int) $me['id'], 'enrolled', 'You are enrolled in ' . $course['title'], 'Your Path is ready. Start with the first lesson.', 'course.php?id=' . $course['id']);
        activity_record((int) $me['id'], 'enrol', (int) $course['id'], $id);
        return ['id' => $id, 'error' => null, 'active' => true];
    }

    $accessType = 'paid';
    $instalments = 1;
    if ($model === 'subscription') {
        $accessType = 'subscription';
        $total = $price['monthly'];
    } elseif ($plan === 'instalment' && $price['instalments'] > 1) {
        $accessType = 'instalment';
        $instalments = $price['instalments'];
        $total = $price['price'];
    } else {
        $total = $price['price'];
    }

    $discount = 0;
    $couponId = null;
    if ($couponCode !== '' && $model === 'one_off') {
        $c = coupon_check($couponCode, $course, $total);
        if ($c['error']) {
            return $fail($c['error']);
        }
        $discount = $c['discount'];
        $couponId = $c['coupon'] ? (int) $c['coupon']['id'] : null;
    }

    $id = enrolment_upsert($existing, [
        'learner_id' => $me['id'], 'course_id' => $course['id'], 'intake_id' => $intake['id'],
        'status' => 'pending_payment', 'access_type' => $accessType,
        'list_price_ugx' => $model === 'subscription' ? $price['monthly'] : $price['list'],
        'price_ugx' => max(0, $total - $discount), 'discount_ugx' => $discount, 'coupon_id' => $couponId,
        'instalments_total' => $instalments, 'instalments_paid' => 0,
        'access_until' => null, 'hold_expires_at' => null, 'activated_at' => null,
    ]);
    activity_record((int) $me['id'], 'enrol', (int) $course['id'], $id);
    return ['id' => $id, 'error' => null, 'active' => false];
}

/** Insert or reset an enrolment row (one row per learner + course). */
function enrolment_upsert(?array $existing, array $f): int
{
    $cols = ['intake_id', 'status', 'access_type', 'list_price_ugx', 'price_ugx', 'discount_ugx', 'coupon_id',
             'instalments_total', 'instalments_paid', 'access_until', 'hold_expires_at', 'activated_at'];
    if ($existing) {
        $set = implode(', ', array_map(static fn(string $c): string => "{$c} = ?", $cols));
        $params = array_map(static fn(string $c) => $f[$c], $cols);
        $params[] = $existing['id'];
        db_run("UPDATE enrolments SET {$set}, completed_at = NULL, renewal_notified = 0 WHERE id = ?", $params);
        return (int) $existing['id'];
    }
    $all = array_merge(['learner_id', 'course_id'], $cols);
    db_run(
        'INSERT INTO enrolments (' . implode(', ', $all) . ') VALUES (' . in_list($all) . ')',
        array_map(static fn(string $c) => $f[$c], $all)
    );
    return db_last_id();
}

/**
 * What the learner should pay next on an enrolment.
 *
 * @return array{amount:int, purpose:string, instalment_no:?int, label:string}
 */
function amount_due(array $e, int $months = 1): array
{
    $total = (int) $e['price_ugx'];
    if ($e['access_type'] === 'subscription') {
        $months = max(1, min(12, $months));
        return ['amount' => $total * $months, 'purpose' => 'subscription', 'instalment_no' => null,
                'label' => plural($months, 'month') . ' of access'];
    }
    $n = max(1, (int) $e['instalments_total']);
    if ($e['access_type'] === 'instalment' && $n > 1) {
        $paid = (int) $e['instalments_paid'];
        if ($paid >= $n) {
            return ['amount' => 0, 'purpose' => 'instalment', 'instalment_no' => null, 'label' => 'Fully paid'];
        }
        $per = intdiv($total, $n);
        $no = $paid + 1;
        $amount = $no === $n ? $total - $per * ($n - 1) : $per;
        return ['amount' => $amount, 'purpose' => 'instalment', 'instalment_no' => $no, 'label' => "Instalment {$no} of {$n}"];
    }
    return ['amount' => $total, 'purpose' => 'full', 'instalment_no' => null, 'label' => 'Full course fee'];
}

/** Can the learner submit a payment on this enrolment right now? */
function payment_needed(array $e): bool
{
    if (in_array($e['status'], ['pending_payment', 'rejected', 'expired'], true)) {
        return true;
    }
    if ($e['status'] === 'active' && $e['access_type'] === 'instalment' && (int) $e['instalments_paid'] < (int) $e['instalments_total']) {
        return true;
    }
    if (in_array($e['status'], ['active', 'completed'], true) && $e['access_type'] === 'subscription') {
        return true; // renew any time
    }
    return false;
}

function payment_awaiting(int $enrolmentId): ?array
{
    return db_one("SELECT * FROM payments WHERE enrolment_id = ? AND status = 'awaiting' ORDER BY id DESC LIMIT 1", [$enrolmentId]);
}

/**
 * Learner submits a payment reference.
 *
 * @param array{method:string, txn_ref:string, payer_phone?:string, months?:int, proof_key?:?string, proof_name?:?string} $in
 * @return array{id:int, error:?string}
 */
function payment_submit(array $me, array $e, array $in): array
{
    if ((int) $e['learner_id'] !== (int) $me['id']) {
        return ['id' => 0, 'error' => 'Not found.'];
    }
    if (!payment_needed($e)) {
        return ['id' => 0, 'error' => 'No payment is due on this enrolment.'];
    }
    if (payment_awaiting((int) $e['id'])) {
        return ['id' => 0, 'error' => 'A payment is already waiting for confirmation. You will be notified once it is reviewed.'];
    }
    $method = $in['method'];
    if (!in_array($method, LEARNER_PAY_METHODS, true)) {
        return ['id' => 0, 'error' => 'Choose how you paid.'];
    }
    $ref = strtoupper(trim($in['txn_ref']));
    if (preg_match('/^[A-Z0-9.\-\/]{6,40}$/', $ref) !== 1) {
        return ['id' => 0, 'error' => 'Enter the transaction ID exactly as it appears on your confirmation message.'];
    }
    if (db_value("SELECT id FROM payments WHERE txn_ref = ? AND method = ? AND status <> 'rejected' LIMIT 1", [$ref, $method])) {
        return ['id' => 0, 'error' => 'That transaction ID has already been submitted.'];
    }
    $phone = trim((string) ($in['payer_phone'] ?? ''));
    if ($phone !== '' && preg_match('/^[+0-9 ()-]{7,20}$/', $phone) !== 1) {
        return ['id' => 0, 'error' => 'Enter the phone number the payment came from.'];
    }
    if (!rate_limit_hit('pay-submit:' . $me['id'], 10, 3600)) {
        return ['id' => 0, 'error' => 'Too many payment submissions. Please wait a while and try again.'];
    }

    $due = amount_due($e, (int) ($in['months'] ?? 1));
    if ($due['amount'] <= 0) {
        return ['id' => 0, 'error' => 'No payment is due on this enrolment.'];
    }
    $months = $due['purpose'] === 'subscription' ? max(1, min(12, (int) ($in['months'] ?? 1))) : null;

    return db_tx(static function () use ($me, $e, $method, $ref, $phone, $due, $months, $in): array {
        db_exec(
            'INSERT INTO payments (enrolment_id, learner_id, course_id, amount_ugx, method, purpose, instalment_no, period_months, txn_ref, payer_phone, proof_key, proof_name)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$e['id'], $me['id'], $e['course_id'], $due['amount'], $method, $due['purpose'], $due['instalment_no'], $months,
             $ref, $phone ?: null, $in['proof_key'] ?? null, $in['proof_name'] ?? null]
        );
        $pid = (int) db()->lastInsertId();
        // A first payment holds the seat; renewals and later instalments
        // leave an active (or expired) enrolment as it is until approval.
        if (in_array($e['status'], ['pending_payment', 'rejected'], true)) {
            $hours = max(1, (int) academy_setting('academy_hold_hours', '48'));
            db_exec(
                "UPDATE enrolments SET status = 'awaiting_confirmation', hold_expires_at = ? WHERE id = ?",
                [academy_now()->modify("+{$hours} hours")->format('Y-m-d H:i:s'), $e['id']]
            );
        }
        audit('learner', (int) $me['id'], $me['name'], 'payment.submitted', 'payment', $pid, ugx($due['amount']) . ' ' . $method . ' ' . $ref);
        return ['id' => $pid, 'error' => null];
    });
}

/**
 * Approve a payment. Idempotent: approving twice does nothing the
 * second time. Returns an error message or null.
 */
function payment_approve(int $paymentId, array $admin): ?string
{
    $result = db_tx(static function () use ($paymentId, $admin) {
        $p = db_one('SELECT * FROM payments WHERE id = ? FOR UPDATE', [$paymentId]);
        if (!$p) {
            return 'Payment not found.';
        }
        if ($p['status'] !== 'awaiting') {
            return 'This payment has already been ' . $p['status'] . '.';
        }
        $e = db_one('SELECT * FROM enrolments WHERE id = ? FOR UPDATE', [$p['enrolment_id']]);
        if (!$e) {
            return 'Enrolment not found.';
        }
        db_exec("UPDATE payments SET status = 'approved', reviewed_by = ?, reviewed_at = ? WHERE id = ?", [$admin['id'], now_sql(), $paymentId]);

        $firstActivation = $e['activated_at'] === null;
        $now = now_sql();
        $status = $e['status'] === 'completed' ? 'completed' : 'active';
        if ($p['purpose'] === 'subscription') {
            $base = ($e['access_until'] && $e['access_until'] > $now) ? new DateTimeImmutable($e['access_until']) : academy_now();
            $until = $base->modify('+' . max(1, (int) $p['period_months']) . ' months')->format('Y-m-d H:i:s');
            db_exec("UPDATE enrolments SET status = ?, access_until = ?, hold_expires_at = NULL, renewal_notified = 0, activated_at = COALESCE(activated_at, ?) WHERE id = ?",
                [$status, $until, $now, $e['id']]);
        } elseif ($p['purpose'] === 'instalment') {
            db_exec("UPDATE enrolments SET status = ?, instalments_paid = LEAST(instalments_total, instalments_paid + 1), hold_expires_at = NULL, activated_at = COALESCE(activated_at, ?) WHERE id = ?",
                [$status, $now, $e['id']]);
        } else {
            db_exec("UPDATE enrolments SET status = ?, instalments_paid = instalments_total, hold_expires_at = NULL, activated_at = COALESCE(activated_at, ?) WHERE id = ?",
                [$status, $now, $e['id']]);
        }
        if ($firstActivation && $e['coupon_id']) {
            db_exec('UPDATE coupons SET used_count = used_count + 1 WHERE id = ?', [$e['coupon_id']]);
        }
        $receipt = receipt_issue($p);
        audit('admin', (int) $admin['id'], $admin['name'] ?? null, 'payment.approved', 'payment', $paymentId, ugx((int) $p['amount_ugx']) . ' · receipt ' . $receipt);
        return ['ok' => true, 'p' => $p, 'receipt' => $receipt];
    });
    if (is_string($result)) {
        return $result;
    }
    $p = $result['p'];
    $course = db_one('SELECT id, title FROM courses WHERE id = ?', [$p['course_id']]);
    notify((int) $p['learner_id'], 'payment', 'Payment confirmed: ' . ($course['title'] ?? 'your course'),
        'Receipt ' . $result['receipt'] . ' is in your billing history. Your course is unlocked.', 'course.php?id=' . $p['course_id']);
    $learner = db_one('SELECT email, name FROM learners WHERE id = ?', [$p['learner_id']]);
    if ($learner) {
        academy_mail($learner['email'], 'Payment confirmed: ' . ($course['title'] ?? 'Gravensoft Academy'),
            "Hello {$learner['name']},\n\nWe have confirmed your payment of " . ugx((int) $p['amount_ugx']) . ". Receipt {$result['receipt']} is in your billing history.\n\nGravensoft Academy");
    }
    return null;
}

/** Reject a payment with a reason the learner will see. */
function payment_reject(int $paymentId, array $admin, string $reason): ?string
{
    $reason = trim($reason);
    if (mb_strlen($reason) < 5) {
        return 'Give the learner a short reason so they can fix it.';
    }
    $result = db_tx(static function () use ($paymentId, $admin, $reason) {
        $p = db_one('SELECT * FROM payments WHERE id = ? FOR UPDATE', [$paymentId]);
        if (!$p) {
            return 'Payment not found.';
        }
        if ($p['status'] !== 'awaiting') {
            return 'This payment has already been ' . $p['status'] . '.';
        }
        db_exec("UPDATE payments SET status = 'rejected', reject_reason = ?, reviewed_by = ?, reviewed_at = ? WHERE id = ?",
            [mb_substr($reason, 0, 300), $admin['id'], now_sql(), $paymentId]);
        db_exec("UPDATE enrolments SET status = 'rejected', hold_expires_at = NULL WHERE id = ? AND status = 'awaiting_confirmation'", [$p['enrolment_id']]);
        audit('admin', (int) $admin['id'], $admin['name'] ?? null, 'payment.rejected', 'payment', $paymentId, $reason);
        return $p;
    });
    if (is_string($result)) {
        return $result;
    }
    notify((int) $result['learner_id'], 'payment', 'Payment could not be confirmed',
        'Reason: ' . mb_substr($reason, 0, 200) . ': you can submit the payment details again.', 'checkout.php?enrolment=' . $result['enrolment_id']);
    return null;
}

/** Numbered receipt for an approved payment. Returns its number. */
function receipt_issue(array $payment): string
{
    $existing = db_value('SELECT number FROM receipts WHERE payment_id = ?', [$payment['id']]);
    if ($existing) {
        return (string) $existing;
    }
    db_exec('INSERT INTO receipts (payment_id, learner_id, number, amount_ugx) VALUES (?, ?, ?, ?)',
        [$payment['id'], $payment['learner_id'], 'TMP-' . random_token(6), $payment['amount_ugx']]);
    $id = (int) db()->lastInsertId();
    $number = 'GSA-' . academy_now()->format('Y') . '-' . str_pad((string) $id, 5, '0', STR_PAD_LEFT);
    db_exec('UPDATE receipts SET number = ? WHERE id = ?', [$number, $id]);
    return $number;
}

/**
 * Admin records a cash/bank payment taken in person. It is approved
 * immediately and goes through the same approval path.
 */
function payment_record_by_admin(array $e, int $amount, string $method, string $ref, array $admin, int $months = 1): ?string
{
    if (!isset(PAY_METHODS[$method])) {
        return 'Choose a payment method.';
    }
    if ($amount <= 0) {
        return 'Enter the amount received.';
    }
    $due = amount_due($e, $months);
    db_run(
        "INSERT INTO payments (enrolment_id, learner_id, course_id, amount_ugx, method, purpose, instalment_no, period_months, txn_ref, recorded_by_admin)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1)",
        [$e['id'], $e['learner_id'], $e['course_id'], $amount, $method, $due['purpose'], $due['instalment_no'],
         $due['purpose'] === 'subscription' ? max(1, $months) : null, $ref !== '' ? mb_substr(strtoupper($ref), 0, 80) : null]
    );
    return payment_approve(db_last_id(), $admin);
}

/** Admin grants free, scholarship or complimentary access. */
function enrolment_grant(int $learnerId, array $course, ?int $intakeId, string $type, array $admin, string $note = ''): int
{
    if (!in_array($type, ['free', 'scholarship', 'complimentary'], true)) {
        $type = 'scholarship';
    }
    $existing = enrolment_for($learnerId, (int) $course['id']);
    $id = enrolment_upsert($existing, [
        'learner_id' => $learnerId, 'course_id' => $course['id'], 'intake_id' => $intakeId,
        'status' => 'active', 'access_type' => $type, 'list_price_ugx' => (int) $course['price_ugx'], 'price_ugx' => 0,
        'discount_ugx' => 0, 'coupon_id' => null, 'instalments_total' => 1, 'instalments_paid' => 1,
        'access_until' => null, 'hold_expires_at' => null, 'activated_at' => now_sql(),
    ]);
    db_run('UPDATE enrolments SET granted_by = ?, note = ? WHERE id = ?', [$admin['id'], $note !== '' ? mb_substr($note, 0, 300) : null, $id]);
    audit('admin', (int) $admin['id'], $admin['name'] ?? null, 'enrolment.granted', 'enrolment', $id, $type . ' · ' . $course['title']);
    notify($learnerId, 'enrolled', 'You have been given access to ' . $course['title'],
        ucfirst($type) . ' access was granted by the Academy team.', 'course.php?id=' . $course['id']);
    return $id;
}

function enrolment_status_label(string $status): string
{
    return ENROLMENT_LABELS[$status] ?? ucfirst(str_replace('_', ' ', $status));
}

function pay_method_label(string $m): string
{
    return PAY_METHODS[$m] ?? ucfirst($m);
}
