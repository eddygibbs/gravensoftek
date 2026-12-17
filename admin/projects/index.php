<?php
$ADMIN_BASE = '../';
require __DIR__ . '/../includes/bootstrap.php';
require_login($ADMIN_BASE);

$search = get_str('q');
$status = get_str('status');
$nature = get_str('nature');

$where = [];
$params = [];

if ($search !== '') {
    $where[] = '(p.name LIKE ? OR p.short_description LIKE ? OR p.technology LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like);
}
if (in_array($status, ['draft', 'published'], true)) {
    $where[] = 'p.status = ?';
    $params[] = $status;
}
if (in_array($nature, ['demo', 'concept', 'real'], true)) {
    $where[] = 'p.nature = ?';
    $params[] = $nature;
}
$clause = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$projects = db_all(
    "SELECT p.*, c.name AS category_name
     FROM projects p LEFT JOIN categories c ON c.id = p.category_id
     {$clause}
     ORDER BY p.display_order ASC, p.id ASC",
    $params
);

$total = count($projects);

$admin_title = 'Projects';
$admin_lead  = $total . ' project' . ($total === 1 ? '' : 's') . '. Display order controls the sequence on the public page.';
$crumbs = [['label' => 'Projects']];
$header_actions = '<a href="create" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>New project</a>';

require __DIR__ . '/../includes/header.php';
?>

<section class="a-card">

  <form class="a-toolbar" method="get" action="./">
    <div class="input-group" style="max-width:280px">
      <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
      <input type="search" class="form-control" name="q" value="<?= esc($search) ?>"
             placeholder="Search name, description, tech" aria-label="Search projects">
    </div>

    <select class="form-select" name="status" data-autosubmit aria-label="Filter by status">
      <option value="">All statuses</option>
      <option value="published" <?= $status === 'published' ? 'selected' : '' ?>>Published</option>
      <option value="draft" <?= $status === 'draft' ? 'selected' : '' ?>>Draft</option>
    </select>

    <select class="form-select" name="nature" data-autosubmit aria-label="Filter by kind">
      <option value="">All origins</option>
      <option value="real" <?= $nature === 'real' ? 'selected' : '' ?>>Client projects</option>
      <option value="demo" <?= $nature === 'demo' ? 'selected' : '' ?>>In-house builds</option>
      <option value="concept" <?= $nature === 'concept' ? 'selected' : '' ?>>Design studies</option>
    </select>

    <button type="submit" class="btn btn-outline-secondary btn-sm">Apply</button>
    <?php if ($search !== '' || $status !== '' || $nature !== ''): ?>
      <a href="./" class="btn btn-link btn-sm">Clear</a>
    <?php endif; ?>
  </form>

  <?php if ($projects): ?>
    <div class="table-responsive">
      <table class="table a-table align-middle">
        <thead>
          <tr>
            <th style="width:60px">Order</th>
            <th>Project</th>
            <th>Kind</th>
            <th>Stage</th>
            <th>Filters</th>
            <th>Status</th>
            <th class="text-end">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($projects as $p): ?>
            <tr>
              <td><span class="a-table__sub"><?= (int) $p['display_order'] ?></span></td>
              <td>
                <a href="edit?id=<?= (int) $p['id'] ?>" class="a-table__title"><?= esc($p['name']) ?></a>
                <span class="a-table__sub">
                  <?= esc($p['project_type'] ?: 'Project') ?>
                  <?php if ($p['category_name']): ?> &middot; <?= esc($p['category_name']) ?><?php endif; ?>
                  <?php if ((int) $p['featured'] === 1): ?> &middot; <span class="badge badge-maroon">Featured</span><?php endif; ?>
                </span>
              </td>
              <td><?= nature_badge($p['nature']) ?></td>
              <td><span class="a-table__sub"><?= esc(ucfirst(str_replace('_', ' ', $p['stage']))) ?></span></td>
              <td><span class="a-table__sub"><?= esc($p['filters'] ?: 'Not set') ?></span></td>
              <td><?= status_badge($p['status']) ?></td>
              <td>
                <div class="a-table__actions">
                  <?php if ($p['status'] === 'published'): ?>
                    <a href="<?= esc($SITE_BASE) ?>project?slug=<?= urlencode($p['slug']) ?>"
                       class="btn btn-outline-secondary" target="_blank" rel="noopener" title="View on the site">
                      <i class="bi bi-box-arrow-up-right"></i>
                    </a>
                  <?php endif; ?>
                  <a href="edit?id=<?= (int) $p['id'] ?>" class="btn btn-outline-secondary">Edit</a>
                  <form method="post" action="delete" class="d-inline"
                        data-confirm="Delete &quot;<?= esc($p['name']) ?>&quot; and its gallery images? This cannot be undone.">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                    <button type="submit" class="btn btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <div class="a-empty">
      <i class="bi bi-grid-1x2"></i>
      <?php if ($search !== '' || $status !== '' || $nature !== ''): ?>
        <p>No projects match those filters.</p>
        <a href="./" class="btn btn-outline-secondary btn-sm">Clear filters</a>
      <?php else: ?>
        <p>No projects yet. The Projects page fills itself from here.</p>
        <a href="create" class="btn btn-primary btn-sm">Add the first project</a>
      <?php endif; ?>
    </div>
  <?php endif; ?>

</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
