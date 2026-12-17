<?php
declare(strict_types=1);

require __DIR__ . '/includes/init.php';
$me = require_student();
$uid = (int) $me['id'];
$error = null;

// ------------------------------------------------------- step 2: payment
if ($eid = get_int('enrolment')) {
    $e = db_one('SELECT * FROM enrolments WHERE id = ? AND learner_id = ?', [$eid, $uid]);
    if (!$e) {
        http_response_code(404);
        flash('error', 'That enrolment could not be found.');
        redirect('billing');
    }
    $course = course_by_id((int) $e['course_id']);
    $intake = $e['intake_id'] ? db_one('SELECT * FROM intakes WHERE id = ?', [$e['intake_id']]) : null;
    $months = max(1, min(12, is_post() ? post_int('months', 1) : get_int('months', 1)));

    if (is_post() && post_str('action') === 'pay') {
        portal_require_post_csrf();
        $proof = storage_put_upload('proof', 'proof');
        if ($proof['error']) {
            $error = $proof['error'];
        } else {
            $res = payment_submit($me, $e, [
                'method' => post_str('method'), 'txn_ref' => post_str('txn_ref'), 'payer_phone' => post_str('payer_phone'),
                'months' => $months, 'proof_key' => $proof['key'], 'proof_name' => $proof['name'],
            ]);
            if ($res['error']) {
                storage_delete($proof['key']);
                $error = $res['error'];
            } else {
                flash('success', 'Payment details received. We will confirm within one working day and notify you here.');
                redirect('checkout?enrolment=' . $eid);
            }
        }
        $e = db_one('SELECT * FROM enrolments WHERE id = ?', [$eid]);
    }

    $awaiting = payment_awaiting($eid);
    $lastRejected = db_one("SELECT * FROM payments WHERE enrolment_id = ? AND status = 'rejected' ORDER BY id DESC LIMIT 1", [$eid]);
    $due = amount_due($e, $months);
    $needed = payment_needed($e);

    portal_start(['title' => 'Checkout', 'me' => $me, 'lead' => $course['title'] . ($intake ? ' · ' . $intake['name'] : ''),
        'crumbs' => [['label' => 'Billing', 'href' => 'billing'], ['label' => 'Checkout']]]);
    ?>
    <div class="cols">
      <div>
        <?php if ($awaiting): ?>
          <section class="panel">
            <div class="panel__head"><h2>Payment received: awaiting confirmation</h2><?= status_chip('awaiting') ?></div>
            <p><?= esc(ugx((int) $awaiting['amount_ugx'])) ?> by <?= esc(pay_method_label($awaiting['method'])) ?>, reference <strong style="font-family:var(--mono)"><?= esc((string) $awaiting['txn_ref']) ?></strong>, submitted <?= esc(time_ago($awaiting['created_at'])) ?>.</p>
            <?php if ($e['hold_expires_at']): ?><p class="small" style="margin-top:.6rem">Your seat is held until <?= esc(date('D j M, H:i', strtotime($e['hold_expires_at']))) ?>.</p><?php endif; ?>
            <p class="small muted" style="margin-top:.6rem">Confirmations usually happen within one working day. You will get a notification and a receipt.</p>
          </section>
        <?php elseif (!$needed): ?>
          <section class="panel"><p>Nothing is due on this enrolment. <a class="tlink" href="course?id=<?= (int) $e['course_id'] ?>">Go to the course</a></p></section>
        <?php else: ?>
          <?php if ($lastRejected && $e['status'] === 'rejected'): ?>
            <div class="flash flash--error">Your last payment could not be confirmed: <?= esc((string) $lastRejected['reject_reason']) ?></div>
          <?php endif; ?>
          <?php if ($error): ?><div class="flash flash--error" role="alert"><?= esc($error) ?></div><?php endif; ?>

          <section class="panel">
            <div class="panel__head"><h2>1. Send <?= esc(ugx($due['amount'])) ?></h2><span class="small muted"><?= esc($due['label']) ?></span></div>
            <?php if ($e['access_type'] === 'subscription'): ?>
              <form method="get" class="factions" style="margin:0 0 1rem">
                <input type="hidden" name="enrolment" value="<?= $eid ?>">
                <label class="small" for="months">Months</label>
                <select id="months" name="months" style="width:auto" data-autosubmit>
                  <?php foreach ([1, 3, 6] as $mo): ?><option value="<?= $mo ?>"<?= $mo === $months ? ' selected' : '' ?>><?= plural($mo, 'month') ?>: <?= esc(ugx((int) $e['price_ugx'] * $mo)) ?></option><?php endforeach; ?>
                </select>
                <noscript><button class="btn btn--sm btn--quiet" type="submit">Update</button></noscript>
              </form>
            <?php endif; ?>
            <div class="cols cols--even" style="gap:1rem">
              <?php if ($n = academy_setting('academy_mtn_number')): ?>
                <div style="border:1px solid var(--line);border-radius:12px;padding:1rem">
                  <p class="small muted">MTN Mobile Money</p>
                  <p style="font-family:var(--mono);font-size:1.25rem;color:var(--ink);margin-top:.2rem"><?= esc($n) ?></p>
                  <p class="small"><?= esc(academy_setting('academy_mtn_name')) ?></p>
                  <?php if ($mc = academy_setting('academy_merchant_code')): ?><p class="small">Merchant code: <strong style="color:var(--ink)"><?= esc($mc) ?></strong></p><?php endif; ?>
                </div>
              <?php endif; ?>
              <?php if ($n = academy_setting('academy_airtel_number')): ?>
                <div style="border:1px solid var(--line);border-radius:12px;padding:1rem">
                  <p class="small muted">Airtel Money</p>
                  <p style="font-family:var(--mono);font-size:1.25rem;color:var(--ink);margin-top:.2rem"><?= esc($n) ?></p>
                  <p class="small"><?= esc(academy_setting('academy_mtn_name')) ?></p>
                </div>
              <?php endif; ?>
            </div>
            <?php if ($bank = academy_setting('academy_bank_details')): ?>
              <details style="margin-top:1rem"><summary class="small" style="cursor:pointer;font-weight:600;color:var(--ink)">Pay by bank transfer instead</summary>
                <p class="small" style="white-space:pre-line;margin-top:.6rem;font-family:var(--mono)"><?= esc($bank) ?></p></details>
            <?php endif; ?>
            <?php if ($note = academy_setting('academy_payment_note')): ?><p class="small" style="margin-top:1rem"><?= esc($note) ?></p><?php endif; ?>
          </section>

          <section class="panel">
            <div class="panel__head"><h2>2. Tell us about the payment</h2></div>
            <form method="post" enctype="multipart/form-data" class="fgrid" novalidate>
              <?= csrf_field() ?><input type="hidden" name="action" value="pay"><input type="hidden" name="months" value="<?= $months ?>">
              <fieldset class="full" style="border:0;padding:0;margin:0">
                <legend class="lbl" style="font-size:.86rem;font-weight:600;color:var(--ink);margin-bottom:.5rem">How did you pay?</legend>
                <?php foreach (LEARNER_PAY_METHODS as $i => $m): ?>
                  <label class="opt" style="display:inline-block;margin:0 .4rem .4rem 0"><input type="radio" name="method" value="<?= esc($m) ?>"<?= (post_str('method') === $m || (post_str('method') === '' && $i === 0)) ? ' checked' : '' ?>><span class="opt__box" style="grid-template-columns:18px auto"><span class="opt__main"><?= esc(pay_method_label($m)) ?></span></span></label>
                <?php endforeach; ?>
              </fieldset>
              <div class="fld"><label for="txn_ref">Transaction ID</label><input id="txn_ref" name="txn_ref" required maxlength="40" autocomplete="off" style="font-family:var(--mono);text-transform:uppercase" placeholder="e.g. MP2611QX7Z41" value="<?= esc(post_str('txn_ref')) ?>"><small>From the confirmation SMS or bank slip.</small></div>
              <div class="fld"><label for="payer_phone">Paid from (phone)</label><input id="payer_phone" name="payer_phone" type="tel" maxlength="20" value="<?= esc(post_str('payer_phone') ?: (string) $me['phone']) ?>"></div>
              <div class="fld full"><label for="proof">Screenshot or slip <span class="muted">(optional)</span></label><input id="proof" name="proof" type="file" accept="image/png,image/jpeg,image/webp,application/pdf"><small>JPG, PNG, WebP or PDF up to 5 MB. Only Academy staff can see it.</small></div>
              <div class="full"><button class="btn" type="submit">Submit for confirmation <?= icon('arrow-right') ?></button></div>
            </form>
          </section>
        <?php endif; ?>
      </div>

      <aside class="panel">
        <div class="panel__head"><h2>Summary</h2></div>
        <p><strong style="color:var(--ink)"><?= esc($course['title']) ?></strong></p>
        <?php if ($intake): ?><p class="small" style="margin-top:.3rem"><?= esc(intake_label($intake)) ?></p><?php endif; ?>
        <table class="tbl" style="margin-top:1rem"><tbody>
          <?php if ($e['access_type'] === 'subscription'): ?>
            <tr><td>Monthly fee</td><td class="num"><?= esc(ugx((int) $e['price_ugx'])) ?></td></tr>
            <?php if ($e['access_until']): ?><tr><td>Access until</td><td class="num"><?= esc(date('j M Y', strtotime($e['access_until']))) ?></td></tr><?php endif; ?>
          <?php else: ?>
            <tr><td>Course fee</td><td class="num"><?= esc(ugx((int) $e['list_price_ugx'])) ?></td></tr>
            <?php if ((int) $e['list_price_ugx'] > (int) $e['price_ugx'] + (int) $e['discount_ugx']): ?><tr><td>Early-bird saving</td><td class="num">−<?= esc(ugx((int) $e['list_price_ugx'] - (int) $e['price_ugx'] - (int) $e['discount_ugx'])) ?></td></tr><?php endif; ?>
            <?php if ((int) $e['discount_ugx'] > 0): ?><tr><td>Coupon</td><td class="num">−<?= esc(ugx((int) $e['discount_ugx'])) ?></td></tr><?php endif; ?>
            <tr><td><strong>Total</strong></td><td class="num"><strong><?= esc(ugx((int) $e['price_ugx'])) ?></strong></td></tr>
            <?php if ($e['access_type'] === 'instalment'): ?><tr><td>Instalments paid</td><td class="num"><?= (int) $e['instalments_paid'] ?> of <?= (int) $e['instalments_total'] ?></td></tr><?php endif; ?>
          <?php endif; ?>
        </tbody></table>
        <p class="small muted" style="margin-top:1rem">Questions about payment: <?= esc(academy_setting('academy_support_email')) ?></p>
      </aside>
    </div>
    <?php
    portal_end();
    exit;
}

// ------------------------------------------------------- step 1: confirm
$course = course_by_slug(get_str('course') ?: post_str('course'));
if (!$course) {
    flash('error', 'Choose a course to enrol in.');
    redirect('explore');
}
$intakes = course_open_intakes((int) $course['id'], 3);
$intakeId = is_post() ? post_int('intake') : get_int('intake');
$intake = null;
foreach ($intakes as $in) {
    if ((int) $in['id'] === $intakeId) {
        $intake = $in;
    }
}
$intake ??= $intakes[0] ?? null;
$plan = (is_post() ? post_str('plan') : get_str('plan')) === 'instalment' ? 'instalment' : 'full';
$existing = enrolment_for($uid, (int) $course['id']);
if ($existing && in_array($existing['status'], ['active', 'completed'], true) && enrolment_has_access($existing)) {
    redirect('course?id=' . (int) $course['id']);
}

if (is_post() && post_str('action') === 'enrol') {
    portal_require_post_csrf();
    $res = enrol_begin($me, $course, (int) ($intake['id'] ?? 0), $plan, post_str('coupon'));
    if ($res['error']) {
        $error = $res['error'];
    } elseif ($res['active']) {
        flash('success', 'You are enrolled. Welcome to ' . $course['title'] . '.');
        redirect('course?id=' . (int) $course['id']);
    } else {
        redirect('checkout?enrolment=' . $res['id']);
    }
}

$price = course_price($course, $intake);
portal_start(['title' => 'Enrol', 'me' => $me, 'lead' => 'Check the details, then pay by mobile money or bank.',
    'crumbs' => [['label' => 'Explore', 'href' => 'explore'], ['label' => $course['title'], 'href' => 'explore_course?slug=' . rawurlencode($course['slug'])], ['label' => 'Enrol']]]);
?>
<?php if ($error): ?><div class="flash flash--error" role="alert"><?= esc($error) ?></div><?php endif; ?>
<form method="post" class="cols">
  <?= csrf_field() ?><input type="hidden" name="action" value="enrol"><input type="hidden" name="course" value="<?= esc($course['slug']) ?>">
  <section class="panel">
    <div class="panel__head"><h2><?= esc($course['title']) ?></h2></div>
    <?php if (!$intakes): ?>
      <p>No intake is open right now. <a class="tlink" href="explore_course?slug=<?= esc(rawurlencode($course['slug'])) ?>">Back to the course</a></p>
    <?php else: ?>
      <fieldset style="border:0;padding:0;margin:0">
        <legend class="lbl" style="font-weight:600;color:var(--ink);margin-bottom:.6rem">Intake</legend>
        <?php foreach ($intakes as $in): ?>
          <label class="opt"><input type="radio" name="intake" value="<?= (int) $in['id'] ?>"<?= $intake && (int) $intake['id'] === (int) $in['id'] ? ' checked' : '' ?><?= $in['seats_left'] <= 0 ? ' disabled' : '' ?>>
            <span class="opt__box"><span class="opt__main"><?= esc(intake_label($in)) ?><small><?= $in['state'] === 'running' ? 'Running · join this week' : 'Starts ' . esc(relative_day($in['starts_on'])) ?></small></span>
              <span class="opt__side"><?= $in['seats_left'] <= 0 ? 'Full' : plural($in['seats_left'], 'seat') . ' left' ?></span></span></label>
        <?php endforeach; ?>
      </fieldset>
      <?php if ($price['model'] === 'one_off' && $price['instalments'] > 1): ?>
        <fieldset style="border:0;padding:0;margin:1.25rem 0 0">
          <legend class="lbl" style="font-weight:600;color:var(--ink);margin-bottom:.6rem">Payment plan</legend>
          <label class="opt"><input type="radio" name="plan" value="full"<?= $plan === 'full' ? ' checked' : '' ?>><span class="opt__box"><span class="opt__main">Pay in full</span><span class="opt__side"><?= esc(ugx($price['price'])) ?></span></span></label>
          <label class="opt"><input type="radio" name="plan" value="instalment"<?= $plan === 'instalment' ? ' checked' : '' ?>><span class="opt__box"><span class="opt__main"><?= $price['instalments'] ?> instalments<small>The first unlocks the course</small></span><span class="opt__side"><?= esc(ugx(intdiv($price['price'], $price['instalments']))) ?> each</span></span></label>
        </fieldset>
      <?php endif; ?>
      <?php if ($price['model'] === 'one_off'): ?>
        <div class="fld" style="margin-top:1.25rem;max-width:280px"><label for="coupon">Coupon code <span class="muted">(optional)</span></label><input id="coupon" name="coupon" maxlength="40" style="text-transform:uppercase" value="<?= esc(post_str('coupon')) ?>"></div>
      <?php endif; ?>
    <?php endif; ?>
  </section>
  <aside class="panel">
    <div class="panel__head"><h2>Price</h2></div>
    <p class="pricecard__price" style="font-size:1.7rem"><?= esc(price_headline($course, $intake)) ?></p>
    <?php if ($price['early_bird']): ?><p class="pricecard__note">Early-bird price, saves <?= esc(ugx($price['list'] - $price['price'])) ?></p><?php endif; ?>
    <?php if ($intakes): ?><button class="btn btn--block" type="submit" style="margin-top:1.25rem"><?= $price['model'] === 'free' ? 'Enrol now' : 'Continue to payment' ?> <?= icon('arrow-right') ?></button><?php endif; ?>
    <p class="small muted" style="margin-top:1rem">No card needed. You pay by MTN MoMo, Airtel Money or bank transfer, then enter the transaction ID.</p>
  </aside>
</form>
<?php portal_end(); ?>
