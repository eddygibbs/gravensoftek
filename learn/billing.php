<?php
declare(strict_types=1);

require __DIR__ . '/includes/init.php';
$me = require_student();
$uid = (int) $me['id'];

$enrolments = array_values(array_filter(learner_enrolments($uid), static fn(array $e): bool => $e['access_type'] !== 'free'));
$payments = db_all(
    'SELECT p.*, c.title AS course_title, r.id AS receipt_id, r.number AS receipt_number
     FROM payments p JOIN courses c ON c.id = p.course_id LEFT JOIN receipts r ON r.payment_id = p.id
     WHERE p.learner_id = ? ORDER BY p.created_at DESC LIMIT 100',
    [$uid]
);

// Figures for the summary strip, all from real records.
$paid = $awaiting = 0;
$receipts = 0;
foreach ($payments as $p) {
    if ($p['status'] === 'approved') {
        $paid += (int) $p['amount_ugx'];
    } elseif ($p['status'] === 'awaiting') {
        $awaiting += (int) $p['amount_ugx'];
    }
    $receipts += $p['receipt_id'] ? 1 : 0;
}
$outstanding = 0;
$nextDue = null;
foreach ($enrolments as &$e) {
    $e['_due'] = amount_due($e);
    $e['_can_pay'] = payment_needed($e) && $e['status'] !== 'awaiting_confirmation' && !payment_awaiting((int) $e['id']) && $e['_due']['amount'] > 0;
    if ($e['access_type'] === 'instalment') {
        $per = intdiv((int) $e['price_ugx'], max(1, (int) $e['instalments_total']));
        $outstanding += max(0, (int) $e['price_ugx'] - $per * (int) $e['instalments_paid']);
    } elseif (in_array($e['status'], ['pending_payment', 'rejected'], true)) {
        $outstanding += $e['_due']['amount'];
    }
    if ($e['_can_pay'] && !$nextDue) {
        $nextDue = $e;
    }
}
unset($e);

portal_start(['title' => 'Billing', 'active' => 'billing', 'me' => $me, 'lead' => 'Payments, receipts, instalments and subscriptions. Every confirmed payment comes with a signed receipt.']);
?>
<section class="bsum" aria-label="Summary">
  <div class="bsum__tile bsum__tile--lead">
    <span>Total paid</span>
    <strong><?= esc(ugx($paid)) ?></strong>
    <small><?= plural($receipts, 'receipt') ?> issued</small>
  </div>
  <div class="bsum__tile">
    <span>Being confirmed</span>
    <strong><?= esc(ugx($awaiting)) ?></strong>
    <small><?= $awaiting ? 'Usually within one working day' : 'Nothing waiting' ?></small>
  </div>
  <div class="bsum__tile">
    <span>Still to pay</span>
    <strong><?= esc(ugx($outstanding)) ?></strong>
    <small><?= $outstanding ? 'Across your instalment plans' : 'You are fully paid up' ?></small>
  </div>
  <div class="bsum__tile bsum__tile--action">
    <?php if ($nextDue): ?>
      <span>Next payment</span>
      <strong><?= esc(ugx($nextDue['_due']['amount'])) ?></strong>
      <small><?= esc($nextDue['title']) ?></small>
      <a class="btn btn--sm" href="checkout?enrolment=<?= (int) $nextDue['id'] ?>">Pay now <?= icon('arrow-right') ?></a>
    <?php else: ?>
      <span>Next payment</span>
      <strong>None due</strong>
      <small>We will remind you a week before a renewal.</small>
    <?php endif; ?>
  </div>
</section>

<?php if ($enrolments): ?>
<section class="bplans" aria-label="Your plans">
  <h2 class="bh">Your plans</h2>
  <div class="bplans__grid">
    <?php foreach ($enrolments as $e): ?>
      <article class="bplan">
        <div class="bplan__cover"><?= course_cover($e, 'bplan__img') ?></div>
        <div class="bplan__body">
          <div class="bplan__head"><h3><?= esc($e['title']) ?></h3><?= status_chip($e['status']) ?></div>
          <?php if ($e['access_type'] === 'instalment'): ?>
            <?php $n = max(1, (int) $e['instalments_total']); $k = (int) $e['instalments_paid']; ?>
            <p class="bplan__type">Instalments · <?= $k ?> of <?= $n ?> paid · total <?= esc(ugx((int) $e['price_ugx'])) ?></p>
            <div class="bplan__steps" role="img" aria-label="<?= $k ?> of <?= $n ?> instalments paid">
              <?php for ($i = 1; $i <= $n; $i++): ?><span class="<?= $i <= $k ? 'is-paid' : '' ?>"></span><?php endfor; ?>
            </div>
          <?php elseif ($e['access_type'] === 'subscription'): ?>
            <p class="bplan__type">Monthly · <?= esc(ugx((int) $e['price_ugx'])) ?> a month<?= $e['access_until'] ? ' · access until ' . esc(date('j M Y', strtotime($e['access_until']))) : '' ?></p>
          <?php elseif (in_array($e['access_type'], ['scholarship', 'complimentary'], true)): ?>
            <p class="bplan__type"><?= esc(ucfirst($e['access_type'])) ?> access, nothing to pay</p>
          <?php else: ?>
            <p class="bplan__type">One payment · <?= esc(ugx((int) $e['price_ugx'])) ?></p>
          <?php endif; ?>
          <?php if ($e['_can_pay']): ?>
            <a class="btn btn--sm" href="checkout?enrolment=<?= (int) $e['id'] ?>"><?= $e['access_type'] === 'subscription' && in_array($e['status'], ['active', 'completed'], true) ? 'Renew' : 'Pay ' . esc(ugx_short($e['_due']['amount'])) ?> <?= icon('arrow-right') ?></a>
          <?php elseif ($e['status'] === 'awaiting_confirmation'): ?>
            <p class="bplan__note">Your payment is being confirmed. The course unlocks as soon as it is.</p>
          <?php endif; ?>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<section class="panel panel--flush bhist">
  <div class="panel__head" style="padding:1.25rem 1.25rem 0"><h2>Payment history</h2></div>
  <?php if ($payments): ?>
    <ul class="bpay">
      <?php foreach ($payments as $p): ?>
        <li class="bpay__row">
          <span class="bpay__date"><b><?= esc(date('j', strtotime($p['created_at']))) ?></b><?= esc(date('M Y', strtotime($p['created_at']))) ?></span>
          <span class="bpay__main">
            <strong><?= esc($p['course_title']) ?></strong>
            <span><?= esc($p['purpose'] === 'instalment' ? 'Instalment ' . (int) $p['instalment_no'] : ($p['purpose'] === 'subscription' ? plural((int) $p['period_months'], 'month') : 'Course fee')) ?> · <?= esc(pay_method_label($p['method'])) ?><?= $p['txn_ref'] ? ' · <span class="bpay__ref">' . esc((string) $p['txn_ref']) . '</span>' : '' ?></span>
            <?php if ($p['status'] === 'rejected' && $p['reject_reason']): ?><span class="bpay__why"><?= esc($p['reject_reason']) ?></span><?php endif; ?>
          </span>
          <span class="bpay__status"><?= status_chip($p['status']) ?></span>
          <span class="bpay__amount"><?= esc(ugx((int) $p['amount_ugx'])) ?></span>
          <span class="bpay__doc">
            <?php if ($p['receipt_id']): ?>
              <a class="btn btn--sm btn--ghost" href="receipt?id=<?= (int) $p['receipt_id'] ?>"><?= icon('layers') ?> Receipt</a>
            <?php else: ?>
              <span class="small muted"><?= $p['status'] === 'awaiting' ? 'Receipt after confirmation' : '' ?></span>
            <?php endif; ?>
          </span>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php else: ?><p class="empty-note" style="padding:0 1.25rem 1.25rem">No payments yet. When you pay for a course, the receipt appears here.</p><?php endif; ?>
</section>
<?php portal_end(); ?>
