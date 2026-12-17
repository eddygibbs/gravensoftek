<?php
$ADMIN_BASE = '../';
require __DIR__ . '/../includes/bootstrap.php';
require_admin($ADMIN_BASE);
require __DIR__ . '/../includes/academy.php';
$admin = academy_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $e = db_one('SELECT * FROM enrolments WHERE id = ?', [post_int('enrolment')]);
    if ($e && post_str('action') === 'move') {
        $in = db_one('SELECT id, name FROM intakes WHERE id = ? AND course_id = ?', [post_int('intake'), $e['course_id']]);
        if ($in) {
            db_run('UPDATE enrolments SET intake_id = ? WHERE id = ?', [$in['id'], $e['id']]);
            notify((int) $e['learner_id'], 'enrolled', 'Your intake changed', 'You are now in the ' . $in['name'] . '.', 'course.php?id=' . (int) $e['course_id']);
            audit('admin', $admin['id'], $admin['name'], 'enrolment.moved', 'enrolment', (int) $e['id'], $in['name']);
            flash('success', 'Learner moved to ' . $in['name'] . '.');
        }
    }
    redirect('enrolments?' . http_build_query(array_filter(['status' => get_str('status'), 'course' => get_str('course')])));
}

$status = array_key_exists(get_str('status'), ENROLMENT_LABELS) ? get_str('status') : '';
$courseId = get_int('course');
$where = ['1=1'];
$params = [];
if ($status) { $where[] = 'e.status = ?'; $params[] = $status; }
if ($courseId) { $where[] = 'e.course_id = ?'; $params[] = $courseId; }
$clause = implode(' AND ', $where);
$total = (int) db_value("SELECT COUNT(*) FROM enrolments e WHERE {$clause}", $params, 0);
$page = paginate($total, 30, (int) (get_str('page') ?: 1));
$rows = db_all(
    "SELECT e.*, l.name, l.email, c.title, i.name AS intake_name FROM enrolments e JOIN learners l ON l.id = e.learner_id JOIN courses c ON c.id = e.course_id
     LEFT JOIN intakes i ON i.id = e.intake_id WHERE {$clause} ORDER BY e.updated_at DESC LIMIT 30 OFFSET " . (int) $page['offset'],
    $params
);
$courses = db_all('SELECT id, title FROM courses ORDER BY title');
$intakesByCourse = [];
foreach (db_all("SELECT id, course_id, name FROM intakes WHERE status = 'scheduled' AND ends_on >= ? ORDER BY starts_on", [today_sql()]) as $in) {
    $intakesByCourse[(int) $in['course_id']][] = $in;
}

$admin_title = 'Enrolments';
$admin_lead = $total . ' enrolment' . ($total === 1 ? '' : 's') . '. Grant scholarships from a learner\'s page.';
$crumbs = [['label' => 'Academy', 'href' => './'], ['label' => 'Enrolments']];
require __DIR__ . '/../includes/header.php';
?>
<section class="a-card">
  <form class="a-toolbar" method="get">
    <select class="form-select form-select-sm" name="course" data-autosubmit style="max-width:280px" aria-label="Course"><option value="">All courses</option><?php foreach ($courses as $c): ?><option value="<?= (int) $c['id'] ?>"<?= $courseId === (int) $c['id'] ? ' selected' : '' ?>><?= esc($c['title']) ?></option><?php endforeach; ?></select>
    <select class="form-select form-select-sm" name="status" data-autosubmit style="max-width:220px" aria-label="Status"><option value="">All statuses</option><?php foreach (ENROLMENT_LABELS as $k => $l): ?><option value="<?= $k ?>"<?= $status === $k ? ' selected' : '' ?>><?= esc($l) ?></option><?php endforeach; ?></select>
    <button class="btn btn-outline-secondary btn-sm" type="submit">Apply</button>
  </form>
  <div class="table-responsive"><table class="table a-table align-middle">
    <thead><tr><th>Learner</th><th>Course</th><th>Status</th><th>Access</th><th class="text-end">Progress</th><th>Move intake</th></tr></thead>
    <tbody><?php foreach ($rows as $e): ?>
      <tr>
        <td><a class="a-table__title" href="learner?id=<?= (int) $e['learner_id'] ?>"><?= esc($e['name']) ?></a><span class="a-table__sub"><?= esc($e['email']) ?></span></td>
        <td><?= esc($e['title']) ?><span class="a-table__sub"><?= esc((string) $e['intake_name']) ?></span></td>
        <td><?= academy_badge($e['status']) ?></td>
        <td class="small"><?= esc(ucfirst($e['access_type'])) ?> · <?= esc(ugx((int) $e['price_ugx'], false)) ?><?= $e['access_type'] === 'instalment' ? ' · ' . (int) $e['instalments_paid'] . '/' . (int) $e['instalments_total'] : '' ?></td>
        <td class="text-end"><?= (int) $e['progress_pct'] ?>%</td>
        <td><?php if (!empty($intakesByCourse[(int) $e['course_id']])): ?><form method="post" class="d-flex gap-1"><?= csrf_field() ?><input type="hidden" name="action" value="move"><input type="hidden" name="enrolment" value="<?= (int) $e['id'] ?>">
          <select class="form-select form-select-sm" name="intake" aria-label="New intake"><?php foreach ($intakesByCourse[(int) $e['course_id']] as $in): ?><option value="<?= (int) $in['id'] ?>"<?= (int) $in['id'] === (int) $e['intake_id'] ? ' selected' : '' ?>><?= esc($in['name']) ?></option><?php endforeach; ?></select>
          <button class="btn btn-sm btn-outline-secondary" type="submit">Move</button></form><?php endif; ?></td>
      </tr>
    <?php endforeach; ?></tbody>
  </table></div>
  <?php if (!$rows): ?><div class="a-empty"><i class="bi bi-person-check"></i><p>No enrolments match.</p></div><?php endif; ?>
  <?php if ($page['pages'] > 1): ?><div class="a-card__foot small">Page <?= $page['page'] ?> of <?= $page['pages'] ?> ·
    <a href="?<?= esc(http_build_query(['status' => $status, 'course' => $courseId ?: null, 'page' => max(1, $page['page'] - 1)])) ?>">Previous</a> ·
    <a href="?<?= esc(http_build_query(['status' => $status, 'course' => $courseId ?: null, 'page' => min($page['pages'], $page['page'] + 1)])) ?>">Next</a></div><?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
