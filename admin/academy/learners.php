<?php
$ADMIN_BASE = '../';
require __DIR__ . '/../includes/bootstrap.php';
require_admin($ADMIN_BASE);
require __DIR__ . '/../includes/academy.php';

$q = get_str('q');
$filter = in_array(get_str('filter'), ['students', 'instructors', 'disabled'], true) ? get_str('filter') : '';
$where = ['1=1'];
$params = [];
if ($q !== '') {
    $where[] = '(l.name LIKE ? OR l.email LIKE ? OR l.phone LIKE ?)';
    $like = '%' . addcslashes($q, '%_\\') . '%';
    array_push($params, $like, $like, $like);
}
$where[] = match ($filter) {
    'students' => "l.role = 'student'",
    'instructors' => "l.role = 'instructor'",
    'disabled' => "l.status = 'disabled'",
    default => '1=1',
};
$clause = implode(' AND ', $where);
$total = (int) db_value("SELECT COUNT(*) FROM learners l WHERE {$clause}", $params, 0);
$page = paginate($total, 30, (int) (get_str('page') ?: 1));
$rows = db_all(
    "SELECT l.*, (SELECT COUNT(*) FROM enrolments e WHERE e.learner_id = l.id AND e.status IN ('active','completed')) AS courses
     FROM learners l WHERE {$clause} ORDER BY l.created_at DESC LIMIT 30 OFFSET " . (int) $page['offset'],
    $params
);

$admin_title = 'Learners';
$admin_lead = $total . ' account' . ($total === 1 ? '' : 's') . '.';
$crumbs = [['label' => 'Academy', 'href' => './'], ['label' => 'Learners']];
require __DIR__ . '/../includes/header.php';
?>
<section class="a-card">
  <form class="a-toolbar" method="get">
    <input type="search" class="form-control form-control-sm" style="max-width:260px" name="q" value="<?= esc($q) ?>" placeholder="Name, email or phone" aria-label="Search accounts">
    <select class="form-select form-select-sm" name="filter" data-autosubmit aria-label="Filter" style="max-width:220px">
      <?php foreach (['' => 'Everyone', 'students' => 'Students', 'instructors' => 'Instructors', 'disabled' => 'Disabled'] as $k => $l): ?><option value="<?= $k ?>"<?= $filter === $k ? ' selected' : '' ?>><?= $l ?></option><?php endforeach; ?>
    </select>
    <button class="btn btn-outline-secondary btn-sm" type="submit">Apply</button>
  </form>
  <div class="table-responsive"><table class="table a-table align-middle">
    <thead><tr><th>Name</th><th>Role</th><th>Status</th><th class="text-end">Courses</th><th>Joined</th><th class="text-end">Actions</th></tr></thead>
    <tbody><?php foreach ($rows as $l): ?>
      <tr>
        <td><a class="a-table__title" href="learner?id=<?= (int) $l['id'] ?>"><?= esc($l['name']) ?></a><span class="a-table__sub"><?= esc($l['email']) ?><?= $l['phone'] ? ' · ' . esc($l['phone']) : '' ?></span></td>
        <td><?= $l['role'] === 'instructor' ? '<span class="badge badge-info">Instructor</span>' : '<span class="badge badge-secondary">Student</span>' ?></td>
        <td><?= academy_badge($l['status']) ?></td>
        <td class="text-end"><?= (int) $l['courses'] ?></td>
        <td><span class="a-table__sub"><?= esc(format_date($l['created_at'], 'j M Y')) ?></span></td>
        <td><div class="a-table__actions"><a class="btn btn-outline-secondary" href="learner?id=<?= (int) $l['id'] ?>">Open</a></div></td>
      </tr>
    <?php endforeach; ?></tbody>
  </table></div>
  <?php if (!$rows): ?><div class="a-empty"><i class="bi bi-people"></i><p>No accounts match.</p></div><?php endif; ?>
  <?php if ($page['pages'] > 1): ?><div class="a-card__foot small">Page <?= $page['page'] ?> of <?= $page['pages'] ?> ·
    <a href="?<?= esc(http_build_query(['q' => $q, 'filter' => $filter, 'page' => max(1, $page['page'] - 1)])) ?>">Previous</a> ·
    <a href="?<?= esc(http_build_query(['q' => $q, 'filter' => $filter, 'page' => min($page['pages'], $page['page'] + 1)])) ?>">Next</a></div><?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
