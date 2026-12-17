<?php
$ADMIN_BASE = '../';
require __DIR__ . '/../includes/bootstrap.php';
require_admin($ADMIN_BASE);
require __DIR__ . '/../includes/academy.php';
$admin = academy_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = post_str('action');
    if ($action === 'create') {
        $code = strtoupper(preg_replace('/[^A-Za-z0-9-]/', '', post_str('code')) ?? '');
        $kind = post_enum('kind', ['percent', 'fixed'], 'percent');
        $value = post_int('value');
        if (strlen($code) < 3) {
            flash('error', 'Codes need at least 3 letters or numbers.');
        } elseif ($value <= 0 || ($kind === 'percent' && $value > 100)) {
            flash('error', 'Enter a percentage from 1 to 100, or a fixed amount in UGX.');
        } elseif (db_value('SELECT id FROM coupons WHERE code = ?', [$code])) {
            flash('error', 'That code already exists.');
        } else {
            $from = post_str('valid_from');
            $until = post_str('valid_until');
            db_run('INSERT INTO coupons (code, description, kind, value, course_id, max_uses, valid_from, valid_until) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [$code, mb_substr(post_str('description'), 0, 200) ?: null, $kind, $value, post_int('course') ?: null, post_int('max_uses') ?: null,
                 preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) ? $from : null, preg_match('/^\d{4}-\d{2}-\d{2}$/', $until) ? $until : null]);
            audit('admin', $admin['id'], $admin['name'], 'coupon.created', 'coupon', db_last_id(), $code);
            flash('success', 'Coupon ' . $code . ' created.');
        }
    } elseif ($action === 'toggle') {
        db_run('UPDATE coupons SET active = 1 - active WHERE id = ?', [post_int('coupon')]);
        flash('success', 'Coupon updated.');
    }
    redirect('coupons');
}

$coupons = db_all('SELECT k.*, c.title FROM coupons k LEFT JOIN courses c ON c.id = k.course_id ORDER BY k.active DESC, k.created_at DESC');
$courses = db_all("SELECT id, title FROM courses WHERE status = 'published' ORDER BY title");

$admin_title = 'Coupons';
$admin_lead = 'Discount codes for one-off course fees. Early-bird prices are set per course by the instructor.';
$crumbs = [['label' => 'Academy', 'href' => './'], ['label' => 'Coupons']];
require __DIR__ . '/../includes/header.php';
?>
<div class="row g-3">
  <div class="col-lg-8"><section class="a-card">
    <div class="table-responsive"><table class="table a-table align-middle">
      <thead><tr><th>Code</th><th>Discount</th><th>Applies to</th><th>Used</th><th>Valid</th><th class="text-end"></th></tr></thead>
      <tbody><?php foreach ($coupons as $k): ?>
        <tr><td><code><?= esc($k['code']) ?></code><span class="a-table__sub"><?= esc((string) $k['description']) ?></span></td>
          <td><?= $k['kind'] === 'percent' ? (int) $k['value'] . '%' : esc(ugx((int) $k['value'])) ?></td>
          <td class="small"><?= esc($k['title'] ?? 'All courses') ?></td>
          <td><?= (int) $k['used_count'] ?><?= $k['max_uses'] ? ' / ' . (int) $k['max_uses'] : '' ?></td>
          <td class="small"><?= esc($k['valid_from'] ? format_date($k['valid_from'], 'j M Y') : 'Any time') ?> to <?= esc($k['valid_until'] ? format_date($k['valid_until'], 'j M Y') : 'no end') ?></td>
          <td class="text-end"><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="coupon" value="<?= (int) $k['id'] ?>"><button class="btn btn-sm btn-outline-secondary" type="submit"><?= (int) $k['active'] ? 'Deactivate' : 'Activate' ?></button></form></td></tr>
      <?php endforeach; ?></tbody>
    </table></div>
    <?php if (!$coupons): ?><div class="a-empty"><i class="bi bi-ticket-perforated"></i><p>No coupons yet.</p></div><?php endif; ?>
  </section></div>
  <div class="col-lg-4"><section class="a-card"><div class="a-card__head"><h2>New coupon</h2></div>
    <form class="a-card__body" method="post"><?= csrf_field() ?><input type="hidden" name="action" value="create">
      <label class="form-label small" for="cc">Code</label><input class="form-control mb-2" id="cc" name="code" required maxlength="40" style="text-transform:uppercase">
      <label class="form-label small" for="cd">Description</label><input class="form-control mb-2" id="cd" name="description" maxlength="200">
      <div class="row g-2 mb-2"><div class="col-6"><label class="form-label small" for="ck">Type</label><select class="form-select" id="ck" name="kind"><option value="percent">Percent</option><option value="fixed">Fixed UGX</option></select></div>
        <div class="col-6"><label class="form-label small" for="cv">Value</label><input class="form-control" id="cv" name="value" type="number" min="1" required></div></div>
      <label class="form-label small" for="cco">Course</label><select class="form-select mb-2" id="cco" name="course"><option value="">All courses</option><?php foreach ($courses as $c): ?><option value="<?= (int) $c['id'] ?>"><?= esc($c['title']) ?></option><?php endforeach; ?></select>
      <label class="form-label small" for="cm">Maximum uses (blank = unlimited)</label><input class="form-control mb-2" id="cm" name="max_uses" type="number" min="1">
      <div class="row g-2 mb-3"><div class="col-6"><label class="form-label small" for="cf">From</label><input class="form-control" id="cf" name="valid_from" type="date"></div><div class="col-6"><label class="form-label small" for="cu">Until</label><input class="form-control" id="cu" name="valid_until" type="date"></div></div>
      <button class="btn btn-primary w-100" type="submit">Create coupon</button></form></section></div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
