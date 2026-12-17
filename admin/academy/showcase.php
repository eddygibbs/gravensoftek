<?php
$ADMIN_BASE = '../';
require __DIR__ . '/../includes/bootstrap.php';
require_admin($ADMIN_BASE);
require __DIR__ . '/../includes/academy.php';
$admin = academy_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $it = db_one('SELECT * FROM showcase_items WHERE id = ?', [post_int('item')]);
    $action = post_str('action');
    if ($it) {
        if (in_array($action, ['approved', 'hidden', 'rejected'], true)) {
            db_run('UPDATE showcase_items SET status = ?, approved_at = IF(? = "approved", COALESCE(approved_at, ?), approved_at), moderated_by = ? WHERE id = ?',
                [$action, $action, now_sql(), $admin['id'], $it['id']]);
            audit('admin', $admin['id'], $admin['name'], 'showcase.' . $action, 'showcase', (int) $it['id'], $it['title']);
        } elseif ($action === 'feature') {
            db_run('UPDATE showcase_items SET featured = 1 - featured WHERE id = ?', [$it['id']]);
        }
        flash('success', 'Showcase updated.');
    }
    redirect('showcase' . (get_str('status') ? '?status=' . urlencode(get_str('status')) : ''));
}

$status = in_array(get_str('status'), ['pending', 'approved', 'hidden', 'rejected'], true) ? get_str('status') : 'pending';
$items = db_all('SELECT s.*, c.title AS course_title, l.name FROM showcase_items s JOIN courses c ON c.id = s.course_id JOIN learners l ON l.id = s.learner_id WHERE s.status = ? ORDER BY s.created_at DESC LIMIT 100', [$status]);

$admin_title = 'Showcase';
$admin_lead = 'Instructors approve capstones for publication; you can hide, feature or approve anything here.';
$crumbs = [['label' => 'Academy', 'href' => './'], ['label' => 'Showcase']];
require __DIR__ . '/../includes/header.php';
?>
<section class="a-card">
  <div class="a-toolbar"><div class="btn-group btn-group-sm"><?php foreach (['pending' => 'Pending', 'approved' => 'Published', 'hidden' => 'Hidden', 'rejected' => 'Declined'] as $k => $l): ?><a class="btn btn-outline-secondary<?= $status === $k ? ' active' : '' ?>" href="showcase?status=<?= $k ?>"><?= $l ?></a><?php endforeach; ?></div></div>
  <div class="table-responsive"><table class="table a-table align-middle">
    <thead><tr><th>Project</th><th>Learner</th><th class="text-end">Actions</th></tr></thead>
    <tbody><?php foreach ($items as $it): ?>
      <tr><td><span class="a-table__title"><?= esc($it['title']) ?><?= (int) $it['featured'] ? ' <span class="badge badge-info">Featured</span>' : '' ?></span><span class="a-table__sub"><?= esc($it['course_title']) ?> · <?= esc(excerpt_text($it['summary'], 120)) ?></span>
          <?php if ($it['link_url']): ?><a class="small" href="<?= esc($it['link_url']) ?>" target="_blank" rel="noopener nofollow"><?= esc($it['link_url']) ?></a><?php endif; ?></td>
        <td><?= esc($it['name']) ?></td>
        <td><div class="a-table__actions">
          <?php foreach (['approved' => 'Publish', 'hidden' => 'Hide', 'rejected' => 'Decline'] as $k => $l): if ($k === $it['status']) continue; ?>
            <form method="post"><?= csrf_field() ?><input type="hidden" name="item" value="<?= (int) $it['id'] ?>"><input type="hidden" name="action" value="<?= $k ?>"><button class="btn btn-outline-secondary" type="submit"><?= $l ?></button></form>
          <?php endforeach; ?>
          <?php if ($it['status'] === 'approved'): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="item" value="<?= (int) $it['id'] ?>"><input type="hidden" name="action" value="feature"><button class="btn btn-outline-secondary" type="submit"><?= (int) $it['featured'] ? 'Unfeature' : 'Feature' ?></button></form><?php endif; ?>
        </div></td></tr>
    <?php endforeach; ?></tbody>
  </table></div>
  <?php if (!$items): ?><div class="a-empty"><i class="bi bi-easel"></i><p>Nothing here.</p></div><?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
