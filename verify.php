<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/academy/bootstrap.php';

$page_title       = 'Verify a certificate | Gravensoft Academy';
$page_description = 'Check that a Gravensoft Academy certificate or payment receipt is genuine.';
$page_path        = 'verify.php';
$meta_robots      = 'noindex, follow';
$extra_css        = ['assets/css/academy.css'];

$ready = academy_ready();
if ($ready) {
    academy_send_headers(false);
}

$code = strtoupper(mb_substr(get_str('code'), 0, 24));
$receiptNo = strtoupper(mb_substr(get_str('receipt'), 0, 30));
$seal = doc_seal_normalise(get_str('seal'));
$cert = null;
$receipt = null;
$sealOk = null;
$checked = false;
$limited = false;
if ($ready && ($code !== '' || $receiptNo !== '')) {
    $checked = true;
    // Throttle lookups so codes cannot be enumerated.
    if (!rate_limit_hit('verify:' . client_ip(), 60, 3600)) {
        $limited = true;
    } elseif ($code !== '') {
        $cert = certificate_by_code($code);
        if ($cert && $seal !== '') {
            $sealOk = hash_equals(certificate_seal($cert), $seal);
        }
    } elseif ($seal !== '') {
        // Receipts hold payment details, so they open only with number AND seal.
        $row = db_one(
            'SELECT r.*, p.method, p.txn_ref, p.purpose, p.instalment_no, p.period_months, p.created_at AS paid_at, p.reviewed_at,
                    c.title AS course_title, l.name AS learner_name, e.instalments_total
               FROM receipts r JOIN payments p ON p.id = r.payment_id JOIN courses c ON c.id = p.course_id
               JOIN learners l ON l.id = r.learner_id JOIN enrolments e ON e.id = p.enrolment_id
              WHERE r.number = ? LIMIT 1',
            [$receiptNo]
        );
        $receipt = ($row && hash_equals(receipt_seal($row), $seal)) ? $row : null;
    }
}

require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>
<main id="main" class="academy">
  <section class="phero">
    <div class="wrap">
      <nav class="crumbs" aria-label="Breadcrumb">
        <a href="./">Home</a> <?= icon('chevron-right') ?> <a href="academy">Academy</a> <?= icon('chevron-right') ?> <span aria-current="page">Verify a certificate</span>
      </nav>
      <div class="verify">
        <h1 class="d2">Verify a certificate.</h1>
        <p class="lede" style="margin-top:1rem">Every Gravensoft Academy certificate carries a code in the form <code style="font-family:var(--mono)">GSA-XXXX-XXXX-XX</code>, a 16-character seal and a QR link to this page. Enter the seal too and we confirm the printed details have not been changed.</p>
        <form method="get" action="verify">
          <label class="sr-only" for="code">Certificate code</label>
          <input id="code" name="code" value="<?= esc($code) ?>" placeholder="GSA-XXXX-XXXX-XX" maxlength="24" autocomplete="off" spellcheck="false" required>
          <label class="sr-only" for="seal">Seal (optional)</label>
          <input id="seal" name="seal" value="<?= esc($seal) ?>" placeholder="Seal (optional)" maxlength="22" autocomplete="off" spellcheck="false">
          <button class="btn" type="submit">Verify</button>
        </form>

        <?php if ($limited): ?>
          <div class="vresult vresult--bad" role="status"><span class="vresult__status"><?= icon('close') ?> Too many checks from this connection. Please try again in an hour.</span></div>
        <?php elseif ($checked && $cert && !$cert['revoked_at'] && $sealOk !== false): ?>
          <div class="vresult vresult--ok" role="status">
            <span class="vresult__status"><?= icon('check') ?> Genuine certificate<?= $sealOk ? ', seal matches' : '' ?></span>
            <dl>
              <dt>Awarded to</dt><dd><?= esc($cert['learner_name']) ?></dd>
              <dt>Course</dt><dd><a class="tlink" href="course?slug=<?= urlencode($cert['course_slug']) ?>"><?= esc($cert['course_title']) ?></a></dd>
              <?php if ($cert['starts_on']): ?><dt>Cohort</dt><dd><?= esc(date('j M Y', strtotime($cert['starts_on']))) ?> to <?= esc(date('j M Y', strtotime($cert['ends_on']))) ?></dd><?php endif; ?>
              <dt>Workload</dt><dd><?= (int) $cert['duration_weeks'] ?> weeks · about <?= (int) $cert['duration_weeks'] * (int) $cert['hours_per_week'] ?> hours</dd>
              <dt>Instructor</dt><dd><?= esc($cert['instructor_name']) ?></dd>
              <dt>Issued</dt><dd><?= esc(date('j F Y', strtotime($cert['issued_at']))) ?></dd>
              <dt>Code</dt><dd style="font-family:var(--mono)"><?= esc($cert['code']) ?></dd>
              <dt>Seal</dt><dd style="font-family:var(--mono)"><?= esc(certificate_seal($cert)) ?></dd>
            </dl>
            <p class="vresult__note">The certificate you were shown must match this record exactly: the name, the course, the dates and the seal. Below is the certificate as issued.</p>
          </div>
          <div class="vdoc"><?= certificate_document($cert, site_url('verify.php?code=' . $cert['code']), '') ?></div>
        <?php elseif ($checked && $cert && $sealOk === false): ?>
          <div class="vresult vresult--bad" role="status"><span class="vresult__status"><?= icon('close') ?> The seal does not match this certificate.</span>
            <p style="margin-top:.75rem;font-size:.93rem">The code exists, but the seal printed on the document you have does not belong to it. The details may have been altered.</p></div>
        <?php elseif ($checked && $cert): ?>
          <div class="vresult vresult--bad" role="status"><span class="vresult__status"><?= icon('close') ?> This certificate has been revoked.</span></div>
        <?php elseif ($checked && $receipt): ?>
          <div class="vresult vresult--ok" role="status">
            <span class="vresult__status"><?= icon('check') ?> Genuine receipt, seal matches</span>
            <dl>
              <dt>Receipt</dt><dd style="font-family:var(--mono)"><?= esc($receipt['number']) ?></dd>
              <dt>Received from</dt><dd><?= esc($receipt['learner_name']) ?></dd>
              <dt>For</dt><dd><?= esc($receipt['course_title']) ?></dd>
              <dt>Amount</dt><dd><?= esc(ugx((int) $receipt['amount_ugx'])) ?></dd>
              <dt>Issued</dt><dd><?= esc(date('j F Y', strtotime($receipt['issued_at']))) ?></dd>
            </dl>
          </div>
        <?php elseif ($checked && $receiptNo !== ''): ?>
          <div class="vresult vresult--bad" role="status"><span class="vresult__status"><?= icon('close') ?> No receipt matches that number and seal.</span>
            <p style="margin-top:.75rem;font-size:.93rem">Receipts are checked with both the receipt number and the 16-character seal printed beside the QR code.</p></div>
        <?php elseif ($checked): ?>
          <div class="vresult vresult--bad" role="status"><span class="vresult__status"><?= icon('close') ?> No certificate matches that code.</span>
            <p style="margin-top:.75rem;font-size:.93rem">Check the characters and try again. Codes use letters and numbers only (no O, I, 0 or 1).</p></div>
        <?php endif; ?>
      </div>
    </div>
  </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
