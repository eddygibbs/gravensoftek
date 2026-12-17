<?php
declare(strict_types=1);

$BASE = '../';
require __DIR__ . '/../includes/init.php';
$me = require_instructor('../');

$courses = array_values(array_filter(teach_courses((int) $me['id']), static fn($c) => $c['status'] === 'published'));
$cid = get_int('course') ?: (int) ($courses[0]['id'] ?? 0);
$course = $cid ? teach_course($cid, $me) : null;
$intakes = $course ? db_all("SELECT * FROM intakes WHERE course_id = ? AND status = 'scheduled' AND EXISTS (SELECT 1 FROM enrolments e WHERE e.intake_id = intakes.id) ORDER BY starts_on DESC", [$cid]) : [];
$iid = get_int('intake') ?: null;
$rows = $course ? course_roster($cid, $iid, (int) $course['duration_weeks']) : [];
$risky = count(array_filter($rows, static fn($r) => $r['risk']));
$avg = $rows ? (int) round(array_sum(array_column($rows, 'progress_pct')) / count($rows)) : 0;
$weekAgo = academy_now()->modify('-7 days')->getTimestamp();
$activeWeek = count(array_filter($rows, static fn($r) => $r['last_active'] && strtotime($r['last_active']) >= $weekAgo));
$done = count(array_filter($rows, static fn($r) => $r['status'] === 'completed'));

portal_start(['title' => 'Learners', 'area' => 'teach', 'active' => 'roster', 'me' => $me, 'lead' => 'Progress for every learner, with an early warning for anyone falling behind.']);
?>
<?php if (!$courses): ?>
  <div class="panel"><p class="empty-note">Rosters appear once a course is published and learners enrol.</p></div>
<?php else: ?>
  <form method="get" class="toolbar">
    <label class="sr-only" for="rc">Course</label>
    <select id="rc" name="course" data-autosubmit><?php foreach ($courses as $c): ?><option value="<?= (int) $c['id'] ?>"<?= (int) $c['id'] === $cid ? ' selected' : '' ?>><?= esc($c['title']) ?></option><?php endforeach; ?></select>
    <label class="sr-only" for="ri">Intake</label>
    <select id="ri" name="intake" data-autosubmit><option value="">All intakes</option><?php foreach ($intakes as $in): ?><option value="<?= (int) $in['id'] ?>"<?= (int) $in['id'] === $iid ? ' selected' : '' ?>><?= esc($in['name']) ?></option><?php endforeach; ?></select>
    <noscript><button class="btn btn--sm" type="submit">Show</button></noscript>
  </form>

  <div class="kpis">
    <div class="kpi kpi--green"><span class="kpi__top"><span class="kpi__icon"><?= icon('users') ?></span></span><span class="kpi__value"><?= count($rows) ?></span><span class="kpi__label">Learners</span><span class="kpi__sub"><?= $done ? '<b>' . $done . '</b> completed' : 'In this selection' ?></span></div>
    <div class="kpi kpi--ink"><span class="kpi__top"><span class="kpi__icon"><?= icon('chart') ?></span></span><span class="kpi__value"><?= $avg ?><small>%</small></span><span class="kpi__label">Average progress</span><span class="kpi__sub">Lessons and assignments</span></div>
    <div class="kpi kpi--amber"><span class="kpi__top"><span class="kpi__icon"><?= icon('clock') ?></span></span><span class="kpi__value"><?= $activeWeek ?></span><span class="kpi__label">Active this week</span><span class="kpi__sub"><?= count($rows) - $activeWeek ?> quiet for 7 days</span></div>
    <div class="kpi"><span class="kpi__top"><span class="kpi__icon"><?= icon('signal') ?></span></span><span class="kpi__value"><?= $risky ?></span><span class="kpi__label">At risk</span><span class="kpi__sub"><?= $risky ? 'Worth a message this week' : 'Nobody falling behind' ?></span></div>
  </div>

  <div class="panel panel--flush"><div class="table-wrap"><table class="tbl tbl--cards">
    <thead><tr><th>Learner</th><th>Intake</th><th>Status</th><th>Progress</th><th>Last active</th><th>Flag</th></tr></thead>
    <tbody>
      <?php foreach ($rows as $r): ?>
        <?php $p = (int) $r['progress_pct']; ?>
        <tr>
          <td><div class="who"><?= avatar($r, 'avatar') ?><span><strong><?= esc($r['name']) ?></strong><small><a href="mailto:<?= esc($r['email']) ?>"><?= esc($r['email']) ?></a><?= $r['phone'] ? ' · ' . esc($r['phone']) : '' ?></small></span></div></td>
          <td class="small" data-label="Intake"><?= esc((string) $r['intake_name']) ?></td>
          <td data-label="Status"><?= status_chip($r['status']) ?></td>
          <td class="full" data-label="Progress"><div class="pcell"><div class="bar<?= $p < 25 ? ' bar--low' : ($p < 50 ? ' bar--warn' : '') ?>"><i style="width:<?= $p ?>%"></i></div><b><?= $p ?>%</b></div></td>
          <td class="small" data-label="Last active"><?= $r['last_active'] ? esc(time_ago($r['last_active'])) : 'Never' ?></td>
          <td<?= $r['risk'] ? ' data-label="Flag"' : '' ?>><?= $r['risk'] ? '<span class="chip chip--alert">At risk</span><br><span class="small muted">' . esc(implode(', ', $r['risk'])) . '</span>' : '' ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="6" class="muted">No learners in this selection yet.</td></tr><?php endif; ?>
    </tbody>
  </table></div></div>
<?php endif; ?>
<?php portal_end(); ?>
