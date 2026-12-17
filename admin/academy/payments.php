<?php
$ADMIN_BASE = '../';
require __DIR__ . '/../includes/bootstrap.php';
require_admin($ADMIN_BASE);
require __DIR__ . '/../includes/academy.php';
$admin = academy_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = post_str('action');
    $pid = post_int('payment');
    if ($action === 'approve') {
        $err = payment_approve($pid, $admin);
        flash($err ? 'error' : 'success', $err ?: 'Payment approved. The learner has access and a receipt.');
    } elseif ($action === 'reject') {
        $err = payment_reject($pid, $admin, post_str('reason'));
        flash($err ? 'error' : 'success', $err ?: 'Payment rejected. The learner was told why.');
    } elseif ($action === 'record') {
        $e = db_one('SELECT * FROM enrolments WHERE id = ?', [post_int('enrolment')]);
        $err = $e ? payment_record_by_admin($e, post_int('amount'), post_str('method'), post_str('ref'), $admin, max(1, post_int('months', 1))) : 'Choose an enrolment.';
        flash($err ? 'error' : 'success', $err ?: 'Payment recorded and receipt issued.');
    }
    redirect('payments' . (get_str('status') !== '' ? '?status=' . urlencode(get_str('status')) : ''));
}

$status = in_array(get_str('status'), ['awaiting', 'approved', 'rejected'], true) ? get_str('status') : 'awaiting';
$q = get_str('q');
$params = [$status];
$where = 'p.status = ?';
if ($q !== '') {
    $where .= ' AND (l.name LIKE ? OR l.email LIKE ? OR p.txn_ref LIKE ? OR c.title LIKE ?)';
    $like = '%' . addcslashes($q, '%_\\') . '%';
    array_push($params, $like, $like, $like, $like);
}
$total = (int) db_value("SELECT COUNT(*) FROM payments p JOIN learners l ON l.id = p.learner_id JOIN courses c ON c.id = p.course_id WHERE {$where}", $params, 0);
$page = paginate($total, 25, (int) (get_str('page') ?: 1));
$rows = db_all(
    "SELECT p.*, l.name, l.email, l.phone, c.title AS course_title, e.status AS enrolment_status, e.hold_expires_at, e.price_ugx AS enrol_price,
            r.number AS receipt_number,
            (SELECT COUNT(*) FROM payments d WHERE d.txn_ref = p.txn_ref AND d.id <> p.id AND d.txn_ref IS NOT NULL) AS dup_refs
     FROM payments p JOIN learners l ON l.id = p.learner_id JOIN courses c ON c.id = p.course_id JOIN enrolments e ON e.id = p.enrolment_id
     LEFT JOIN receipts r ON r.payment_id = p.id
     WHERE {$where} ORDER BY p.created_at " . ($status === 'awaiting' ? 'ASC' : 'DESC') . ' LIMIT 25 OFFSET ' . (int) $page['offset'],
    $params
);
$open = db_all(
    "SELECT e.id, l.name, l.email, c.title, e.status, e.access_type FROM enrolments e JOIN learners l ON l.id = e.learner_id JOIN courses c ON c.id = e.course_id
     WHERE e.status IN ('pending_payment','awaiting_confirmation','rejected','expired') OR (e.access_type IN ('instalment','subscription') AND e.status IN ('active','completed'))
     ORDER BY l.name LIMIT 300"
);

$admin_title = 'Payments';
$admin_lead = 'Check each reference against the MoMo, Airtel or bank statement before approving. Approval unlocks the course instantly.';
$crumbs = [['label' => 'Academy', 'href' => './'], ['label' => 'Payments']];
require __DIR__ . '/../includes/header.php';
?>
<section class="a-card">
  <form class="a-toolbar" method="get">
    <div class="btn-group btn-group-sm" role="group" aria-label="Status">
      <?php foreach (['awaiting' => 'Awaiting', 'approved' => 'Approved', 'rejected' => 'Rejected'] as $k => $l): ?>
        <a class="btn btn-outline-secondary<?= $status === $k ? ' active' : '' ?>" href="payments?status=<?= $k ?>"><?= $l ?></a>
      <?php endforeach; ?>
    </div>
    <input type="hidden" name="status" value="<?= esc($status) ?>">
    <input type="search" class="form-control form-control-sm" style="max-width:260px" name="q" value="<?= esc($q) ?>" placeholder="Name, email, reference, course" aria-label="Search payments">
    <button class="btn btn-outline-secondary btn-sm" type="submit">Search</button>
  </form>
  <?php if ($rows): ?>
  <div class="table-responsive"><table class="table a-table align-middle">
    <thead><tr><th>Learner</th><th>Course</th><th>Payment</th><th>Submitted</th><th class="text-end">Action</th></tr></thead>
    <tbody>
      <?php foreach ($rows as $p): ?>
        <tr>
          <td><span class="a-table__title"><?= esc($p['name']) ?></span><span class="a-table__sub"><?= esc($p['email']) ?><?= $p['phone'] ? ' · ' . esc($p['phone']) : '' ?></span></td>
          <td><span class="a-table__title" style="font-weight:500"><?= esc($p['course_title']) ?></span><span class="a-table__sub"><?= esc(match ($p['purpose']) { 'instalment' => 'Instalment ' . (int) $p['instalment_no'], 'subscription' => plural((int) $p['period_months'], 'month'), default => 'Full fee' }) ?></span></td>
          <td><strong><?= esc(ugx((int) $p['amount_ugx'])) ?></strong><span class="a-table__sub"><?= esc(pay_method_label($p['method'])) ?> · <code><?= esc((string) $p['txn_ref']) ?></code><?= $p['payer_phone'] ? ' · ' . esc($p['payer_phone']) : '' ?></span>
            <?php if ((int) $p['dup_refs']): ?><span class="badge badge-danger">Reference used before</span><?php endif; ?>
            <?php if ($p['proof_key']): ?><a class="small" href="proof?id=<?= (int) $p['id'] ?>" target="_blank" rel="noopener"><i class="bi bi-paperclip"></i> Proof</a><?php endif; ?>
            <?php if ((int) $p['recorded_by_admin']): ?><span class="badge badge-secondary">Recorded by admin</span><?php endif; ?></td>
          <td><span class="a-table__sub" title="<?= esc($p['created_at']) ?>"><?= esc(time_ago($p['created_at'])) ?></span>
            <?php if ($status === 'awaiting' && $p['hold_expires_at']): ?><span class="a-table__sub">Seat held until <?= esc(date('D H:i', strtotime($p['hold_expires_at']))) ?></span><?php endif; ?></td>
          <td class="text-end">
            <?php if ($p['status'] === 'awaiting'): ?>
              <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="approve"><input type="hidden" name="payment" value="<?= (int) $p['id'] ?>"><button class="btn btn-sm btn-success" type="submit">Approve</button></form>
              <details class="d-inline-block text-start"><summary class="btn btn-sm btn-outline-danger">Reject</summary>
                <form method="post" class="mt-2" style="min-width:240px"><?= csrf_field() ?><input type="hidden" name="action" value="reject"><input type="hidden" name="payment" value="<?= (int) $p['id'] ?>">
                  <label class="form-label small" for="r<?= (int) $p['id'] ?>">Reason the learner will see</label>
                  <input class="form-control form-control-sm mb-2" id="r<?= (int) $p['id'] ?>" name="reason" required minlength="5" placeholder="e.g. Reference not found on the MoMo statement">
                  <button class="btn btn-sm btn-danger" type="submit">Reject payment</button></form></details>
            <?php elseif ($p['status'] === 'approved'): ?>
              <span class="a-table__sub"><?= esc((string) $p['receipt_number']) ?></span>
            <?php else: ?>
              <span class="a-table__sub"><?= esc((string) $p['reject_reason']) ?></span>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php if ($page['pages'] > 1): ?><div class="a-card__foot small">Page <?= $page['page'] ?> of <?= $page['pages'] ?> ·
    <a href="?<?= esc(http_build_query(['status' => $status, 'q' => $q, 'page' => max(1, $page['page'] - 1)])) ?>">Previous</a> ·
    <a href="?<?= esc(http_build_query(['status' => $status, 'q' => $q, 'page' => min($page['pages'], $page['page'] + 1)])) ?>">Next</a></div><?php endif; ?>
  <?php else: ?>
    <div class="a-empty"><i class="bi bi-check2-circle"></i><p><?= $status === 'awaiting' ? 'Nothing waiting. New submissions appear here.' : 'No payments in this view.' ?></p></div>
  <?php endif; ?>
</section>

<section class="a-card mt-3">
  <div class="a-card__head"><h2>Record a cash or bank payment</h2></div>
  <form class="a-card__body row g-2 align-items-end" method="post">
    <?= csrf_field() ?><input type="hidden" name="action" value="record">
    <div class="col-md-4"><label class="form-label" for="re">Enrolment</label><select class="form-select" id="re" name="enrolment" required><option value="">Choose…</option>
      <?php foreach ($open as $o): ?><option value="<?= (int) $o['id'] ?>"><?= esc($o['name'] . ': ' . $o['title'] . ' (' . enrolment_status_label($o['status']) . ')') ?></option><?php endforeach; ?></select></div>
    <div class="col-md-2"><label class="form-label" for="ra">Amount (UGX)</label><input class="form-control" id="ra" name="amount" type="number" min="1000" step="500" required></div>
    <div class="col-md-2"><label class="form-label" for="rm">Method</label><select class="form-select" id="rm" name="method"><?php foreach (PAY_METHODS as $k => $l): ?><option value="<?= $k ?>"<?= $k === 'cash' ? ' selected' : '' ?>><?= esc($l) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-2"><label class="form-label" for="rr">Reference</label><input class="form-control" id="rr" name="ref" maxlength="80"></div>
    <div class="col-md-1"><label class="form-label" for="rmo">Months</label><input class="form-control" id="rmo" name="months" type="number" min="1" max="12" value="1"></div>
    <div class="col-md-1"><button class="btn btn-primary w-100" type="submit">Record</button></div>
    <p class="small text-muted mb-0 mt-2">For subscriptions, "months" sets how much access is added. A receipt is issued straight away.</p>
  </form>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
