<?php
$ADMIN_BASE = '../';
require __DIR__ . '/../includes/bootstrap.php';
require_login($ADMIN_BASE);

$search = get_str('q');
$status = get_str('status');

$where  = [];
$params = [];

if ($search !== '') {
    $where[] = '(name LIKE ? OR email LIKE ? OR company LIKE ? OR message LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like, $like);
}
if (in_array($status, ['unread', 'read', 'contacted', 'archived'], true)) {
    $where[] = 'status = ?';
    $params[] = $status;
} else {
    // Default view hides archived enquiries so the inbox stays current.
    $where[] = 'status <> "archived"';
}
$clause = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$total = (int) db_value("SELECT COUNT(*) c FROM contact_messages{$clause}", $params, 0);
$page  = paginate($total, 25, (int) (get_str('page') ?: 1));

$messages = db_all(
    "SELECT * FROM contact_messages{$clause} ORDER BY created_at DESC LIMIT 25 OFFSET " . (int) $page['offset'],
    $params
);

$admin_title = 'Messages';
$admin_lead  = $total . ' enquir' . ($total === 1 ? 'y' : 'ies') . ($status === '' ? ' (archived hidden)' : '') . '.';
$crumbs = [['label' => 'Messages']];

require __DIR__ . '/../includes/header.php';
?>

<section class="a-card">

  <form class="a-toolbar" method="get" action="./">
    <div class="input-group" style="max-width:280px">
      <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
      <input type="search" class="form-control" name="q" value="<?= esc($search) ?>"
             placeholder="Search name, email, message" aria-label="Search enquiries">
    </div>

    <select class="form-select" name="status" data-autosubmit aria-label="Filter by status">
      <option value="">Active (not archived)</option>
      <option value="unread" <?= $status === 'unread' ? 'selected' : '' ?>>Unread</option>
      <option value="read" <?= $status === 'read' ? 'selected' : '' ?>>Read</option>
      <option value="contacted" <?= $status === 'contacted' ? 'selected' : '' ?>>Contacted</option>
      <option value="archived" <?= $status === 'archived' ? 'selected' : '' ?>>Archived</option>
    </select>

    <button type="submit" class="btn btn-outline-secondary btn-sm">Apply</button>
    <?php if ($search !== '' || $status !== ''): ?>
      <a href="./" class="btn btn-link btn-sm">Clear</a>
    <?php endif; ?>
  </form>

  <?php if ($messages): ?>
    <div class="table-responsive">
      <table class="table a-table align-middle">
        <thead>
          <tr>
            <th>From</th>
            <th>Project type</th>
            <th>Budget</th>
            <th>Received</th>
            <th>Status</th>
            <th class="text-end">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($messages as $m): ?>
            <tr<?= $m['status'] === 'unread' ? ' style="font-weight:600"' : '' ?>>
              <td>
                <a href="view?id=<?= (int) $m['id'] ?>" class="a-table__title"><?= esc($m['name']) ?></a>
                <span class="a-table__sub" style="font-weight:400"><?= esc($m['email']) ?><?= $m['company'] ? ' · ' . esc($m['company']) : '' ?></span>
              </td>
              <td><span class="a-table__sub" style="font-weight:400"><?= esc($m['project_type'] ?: 'Not set') ?></span></td>
              <td><span class="a-table__sub" style="font-weight:400"><?= esc($m['budget'] ?: 'Not set') ?></span></td>
              <td><span class="a-table__sub" style="font-weight:400" title="<?= esc(format_date($m['created_at'], 'j F Y, H:i')) ?>"><?= esc(time_ago($m['created_at'])) ?></span></td>
              <td><?= status_badge($m['status']) ?></td>
              <td>
                <div class="a-table__actions">
                  <a href="view?id=<?= (int) $m['id'] ?>" class="btn btn-outline-secondary">Open</a>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <?php if ($page['pages'] > 1): ?>
      <div class="a-card__foot d-flex justify-content-between align-items-center">
        <span class="a-table__sub">Page <?= $page['page'] ?> of <?= $page['pages'] ?></span>
        <div class="btn-group btn-group-sm">
          <?php
          $qs = static fn(int $n): string => 'index.php?' . http_build_query(array_filter(['q' => $search, 'status' => $status, 'page' => $n]));
          ?>
          <a class="btn btn-outline-secondary <?= $page['page'] <= 1 ? 'disabled' : '' ?>" href="<?= esc($qs($page['page'] - 1)) ?>">Previous</a>
          <a class="btn btn-outline-secondary <?= $page['page'] >= $page['pages'] ? 'disabled' : '' ?>" href="<?= esc($qs($page['page'] + 1)) ?>">Next</a>
        </div>
      </div>
    <?php endif; ?>

  <?php else: ?>
    <div class="a-empty">
      <i class="bi bi-inbox"></i>
      <?php if ($search !== '' || $status !== ''): ?>
        <p>No enquiries match those filters.</p>
        <a href="./" class="btn btn-outline-secondary btn-sm">Clear filters</a>
      <?php else: ?>
        <p>No enquiries yet. Submissions from the contact page will appear here.</p>
      <?php endif; ?>
    </div>
  <?php endif; ?>

</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
