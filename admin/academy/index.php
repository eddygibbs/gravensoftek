<?php
$ADMIN_BASE = '../';
require __DIR__ . '/../includes/bootstrap.php';
require_admin($ADMIN_BASE);
require __DIR__ . '/../includes/academy.php';
require_once APP_ROOT . '/includes/academy/migrations.php';

// Run pending migrations from the browser (for hosts without SSH).
if ($_SERVER['REQUEST_METHOD'] === 'POST' && post_str('action') === 'migrate') {
    require_csrf();
    $res = migrations_run(db());
    audit('admin', academy_admin()['id'], academy_admin()['name'], 'system.migrate', null, null, implode(', ', $res['applied']) ?: 'nothing pending');
    flash($res['error'] ? 'error' : 'success', $res['error'] ?: ($res['applied'] ? 'Applied: ' . implode(', ', $res['applied']) : 'Database is up to date.'));
    redirect('./');
}
$pending = db() ? migrations_pending(db()) : [];

if (!academy_ready()) {
    $admin_title = 'Academy';
    $admin_lead = 'The Academy tables have not been created yet.';
    require __DIR__ . '/../includes/header.php';
    echo '<section class="a-card"><div class="a-card__body"><p>Run the migrations to set up the Academy.</p><form method="post">' . csrf_field()
       . '<input type="hidden" name="action" value="migrate"><button class="btn btn-primary">Run migrations</button></form></div></section>';
    require __DIR__ . '/../includes/footer.php';
    exit;
}
academy_run_jobs();

$kpi = db_one(
    "SELECT (SELECT COUNT(DISTINCT learner_id) FROM enrolments WHERE status = 'active') AS learners,
            (SELECT COUNT(*) FROM enrolments WHERE status = 'active') AS active,
            (SELECT COALESCE(SUM(amount_ugx),0) FROM payments WHERE status = 'approved' AND reviewed_at >= ?) AS month_revenue,
            (SELECT COUNT(*) FROM payments WHERE status = 'awaiting') AS awaiting,
            (SELECT COALESCE(SUM(amount_ugx),0) FROM payments WHERE status = 'awaiting') AS awaiting_sum,
            (SELECT COUNT(*) FROM learners WHERE created_at >= ?) AS signups",
    [academy_now()->format('Y-m-01 00:00:00'), academy_now()->modify('-30 days')->format('Y-m-d H:i:s')]
);
$from = academy_now()->modify('first day of -5 months')->format('Y-m-01');
$byMonth = [];
for ($i = 5; $i >= 0; $i--) {
    $byMonth[academy_now()->modify("first day of -{$i} months")->format('Y-m')] = ['enrol' => 0, 'rev' => 0];
}
foreach (db_all("SELECT DATE_FORMAT(activated_at, '%Y-%m') m, COUNT(*) n FROM enrolments WHERE activated_at >= ? GROUP BY m", [$from]) as $r) {
    if (isset($byMonth[$r['m']])) $byMonth[$r['m']]['enrol'] = (int) $r['n'];
}
foreach (db_all("SELECT DATE_FORMAT(reviewed_at, '%Y-%m') m, SUM(amount_ugx) s FROM payments WHERE status = 'approved' AND reviewed_at >= ? GROUP BY m", [$from]) as $r) {
    if (isset($byMonth[$r['m']])) $byMonth[$r['m']]['rev'] = (int) $r['s'];
}
$maxEnrol = max(1, max(array_column($byMonth, 'enrol')));
$maxRev = max(1, max(array_column($byMonth, 'rev')));

$top = db_all(
    "SELECT c.id, c.title, c.status, COUNT(DISTINCT e.id) AS learners,
            (SELECT COALESCE(SUM(p.amount_ugx),0) FROM payments p WHERE p.course_id = c.id AND p.status = 'approved') AS revenue
     FROM courses c LEFT JOIN enrolments e ON e.course_id = c.id AND e.status IN ('active','completed')
     GROUP BY c.id ORDER BY learners DESC, revenue DESC LIMIT 8"
);
$intakes = db_all(
    "SELECT i.name, i.starts_on, i.ends_on, c.title, COUNT(e.id) AS enrolled, SUM(e.status = 'completed') AS completed, ROUND(AVG(e.progress_pct)) AS avg_progress
     FROM intakes i JOIN courses c ON c.id = i.course_id JOIN enrolments e ON e.intake_id = i.id AND e.status IN ('active','completed','expired')
     WHERE i.starts_on <= ? GROUP BY i.id ORDER BY i.starts_on DESC LIMIT 10",
    [today_sql()]
);

$admin_title = 'Academy';
$admin_lead = 'Enrolments, revenue and completion across every course.';
$crumbs = [['label' => 'Academy']];
$header_actions = '<a class="btn btn-primary btn-sm" href="payments"><i class="bi bi-cash-coin me-1"></i>Payments queue' . ($kpi['awaiting'] ? ' (' . (int) $kpi['awaiting'] . ')' : '') . '</a>';
require __DIR__ . '/../includes/header.php';
?>
<?php if ($pending): ?>
  <div class="alert alert-warning d-flex justify-content-between align-items-center">
    <span><i class="bi bi-database-exclamation me-2"></i><?= count($pending) ?> database migration(s) pending: <?= esc(implode(', ', $pending)) ?></span>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="migrate"><button class="btn btn-sm btn-primary">Run now</button></form>
  </div>
<?php endif; ?>

<div class="a-stats">
  <a href="enrolments?status=active" class="a-stat"><span class="a-stat__label"><i class="bi bi-people"></i> Active learners</span><span class="a-stat__value"><?= (int) $kpi['learners'] ?></span><span class="a-stat__note"><?= (int) $kpi['active'] ?> active enrolments</span></a>
  <a href="payments?status=approved" class="a-stat"><span class="a-stat__label"><i class="bi bi-graph-up"></i> Revenue this month</span><span class="a-stat__value"><?= esc(ugx_short((int) $kpi['month_revenue'])) ?></span><span class="a-stat__note"><?= esc(ugx((int) $kpi['month_revenue'])) ?> confirmed</span></a>
  <a href="payments" class="a-stat<?= $kpi['awaiting'] ? ' a-stat--alert' : '' ?>"><span class="a-stat__label"><i class="bi bi-hourglass-split"></i> Awaiting confirmation</span><span class="a-stat__value"><?= (int) $kpi['awaiting'] ?></span><span class="a-stat__note"><?= esc(ugx((int) $kpi['awaiting_sum'])) ?> to verify</span></a>
  <a href="learners" class="a-stat"><span class="a-stat__label"><i class="bi bi-person-plus"></i> New accounts</span><span class="a-stat__value"><?= (int) $kpi['signups'] ?></span><span class="a-stat__note">in the last 30 days</span></a>
</div>

<div class="row g-3 mt-1">
  <div class="col-lg-6">
    <section class="a-card h-100"><div class="a-card__head"><h2>Enrolments activated</h2></div><div class="a-card__body">
      <?php foreach ($byMonth as $m => $v): ?>
        <div class="d-flex align-items-center gap-2 mb-2 small"><span style="width:64px"><?= esc(date('M Y', strtotime($m . '-01'))) ?></span>
          <span class="flex-grow-1" style="background:#F1EEEA;border-radius:4px;height:14px"><span style="display:block;height:14px;border-radius:4px;background:#147045;width:<?= round($v['enrol'] * 100 / $maxEnrol) ?>%"></span></span>
          <span style="width:36px;text-align:right"><?= $v['enrol'] ?></span></div>
      <?php endforeach; ?>
    </div></section>
  </div>
  <div class="col-lg-6">
    <section class="a-card h-100"><div class="a-card__head"><h2>Confirmed revenue (UGX)</h2></div><div class="a-card__body">
      <?php foreach ($byMonth as $m => $v): ?>
        <div class="d-flex align-items-center gap-2 mb-2 small"><span style="width:64px"><?= esc(date('M Y', strtotime($m . '-01'))) ?></span>
          <span class="flex-grow-1" style="background:#F1EEEA;border-radius:4px;height:14px"><span style="display:block;height:14px;border-radius:4px;background:#7A1728;width:<?= round($v['rev'] * 100 / $maxRev) ?>%"></span></span>
          <span style="width:64px;text-align:right"><?= esc(ugx_short($v['rev'])) ?></span></div>
      <?php endforeach; ?>
    </div></section>
  </div>
  <div class="col-lg-6">
    <section class="a-card"><div class="a-card__head"><h2>Top courses</h2></div>
      <div class="table-responsive"><table class="table a-table align-middle mb-0"><thead><tr><th>Course</th><th class="text-end">Learners</th><th class="text-end">Revenue</th></tr></thead><tbody>
        <?php foreach ($top as $t): ?><tr><td><a class="a-table__title" href="courses?review=<?= (int) $t['id'] ?>"><?= esc($t['title']) ?></a><span class="a-table__sub"><?= academy_badge($t['status']) ?></span></td><td class="text-end"><?= (int) $t['learners'] ?></td><td class="text-end"><?= esc(ugx((int) $t['revenue'], false)) ?></td></tr><?php endforeach; ?>
      </tbody></table></div></section>
  </div>
  <div class="col-lg-6">
    <section class="a-card"><div class="a-card__head"><h2>Completion by intake</h2></div>
      <?php if ($intakes): ?><div class="table-responsive"><table class="table a-table align-middle mb-0"><thead><tr><th>Intake</th><th class="text-end">Enrolled</th><th class="text-end">Completed</th><th class="text-end">Avg progress</th></tr></thead><tbody>
        <?php foreach ($intakes as $i): ?><tr><td><span class="a-table__title"><?= esc($i['title']) ?></span><span class="a-table__sub"><?= esc($i['name']) ?> · ends <?= esc(date('j M', strtotime($i['ends_on']))) ?></span></td><td class="text-end"><?= (int) $i['enrolled'] ?></td><td class="text-end"><?= (int) $i['completed'] ?></td><td class="text-end"><?= (int) $i['avg_progress'] ?>%</td></tr><?php endforeach; ?>
      </tbody></table></div><?php else: ?><div class="a-card__body text-muted small">No intakes have started yet.</div><?php endif; ?></section>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
