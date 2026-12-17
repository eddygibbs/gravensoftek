<?php
$ADMIN_BASE = '../';
require __DIR__ . '/../includes/bootstrap.php';
require_admin($ADMIN_BASE);
require __DIR__ . '/../includes/academy.php';

$q = get_str('q');
$params = [];
$clause = '1=1';
if ($q !== '') {
    $clause = '(action LIKE ? OR actor_name LIKE ? OR details LIKE ?)';
    $like = '%' . addcslashes($q, '%_\\') . '%';
    $params = [$like, $like, $like];
}
$total = (int) db_value("SELECT COUNT(*) FROM audit_log WHERE {$clause}", $params, 0);
$page = paginate($total, 50, (int) (get_str('page') ?: 1));
$rows = db_all("SELECT * FROM audit_log WHERE {$clause} ORDER BY id DESC LIMIT 50 OFFSET " . (int) $page['offset'], $params);

$admin_title = 'Audit log';
$admin_lead = 'Every payment decision, approval, grant and account change, newest first. Entries cannot be edited.';
$crumbs = [['label' => 'Academy', 'href' => './'], ['label' => 'Audit log']];
require __DIR__ . '/../includes/header.php';
?>
<section class="a-card">
  <form class="a-toolbar" method="get"><input type="search" class="form-control form-control-sm" style="max-width:300px" name="q" value="<?= esc($q) ?>" placeholder="Action, person or detail" aria-label="Search the audit log"><button class="btn btn-outline-secondary btn-sm" type="submit">Search</button></form>
  <div class="table-responsive"><table class="table a-table align-middle">
    <thead><tr><th>When</th><th>Who</th><th>Action</th><th>Target</th><th>Details</th><th>IP</th></tr></thead>
    <tbody><?php foreach ($rows as $r): ?>
      <tr><td class="small text-nowrap"><?= esc(format_date($r['created_at'], 'j M Y H:i')) ?></td>
        <td><span class="a-table__title" style="font-weight:500"><?= esc((string) $r['actor_name']) ?></span><span class="a-table__sub"><?= esc($r['actor_type']) ?></span></td>
        <td><code><?= esc($r['action']) ?></code></td>
        <td class="small"><?= esc((string) $r['target_type']) ?><?= $r['target_id'] ? ' #' . (int) $r['target_id'] : '' ?></td>
        <td class="small"><?= esc((string) $r['details']) ?></td>
        <td class="small text-muted"><?= esc((string) $r['ip_address']) ?></td></tr>
    <?php endforeach; ?></tbody>
  </table></div>
  <?php if (!$rows): ?><div class="a-empty"><i class="bi bi-shield-check"></i><p>No entries.</p></div><?php endif; ?>
  <?php if ($page['pages'] > 1): ?><div class="a-card__foot small">Page <?= $page['page'] ?> of <?= $page['pages'] ?> ·
    <a href="?<?= esc(http_build_query(['q' => $q, 'page' => max(1, $page['page'] - 1)])) ?>">Newer</a> ·
    <a href="?<?= esc(http_build_query(['q' => $q, 'page' => min($page['pages'], $page['page'] + 1)])) ?>">Older</a></div><?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
