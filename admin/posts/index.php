<?php
$ADMIN_BASE = '../';
require __DIR__ . '/../includes/bootstrap.php';
require_login($ADMIN_BASE);

$search   = get_str('q');
$status   = get_str('status');
$category = (int) get_str('category');

$where  = [];
$params = [];

if ($search !== '') {
    $where[] = '(p.title LIKE ? OR p.excerpt LIKE ? OR p.tags LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like);
}
if (in_array($status, ['draft', 'published'], true)) {
    $where[] = 'p.status = ?';
    $params[] = $status;
}
if ($category > 0) {
    $where[] = 'p.category_id = ?';
    $params[] = $category;
}
$clause = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$total = (int) db_value("SELECT COUNT(*) c FROM posts p{$clause}", $params, 0);
$page  = paginate($total, 20, (int) (get_str('page') ?: 1));

$posts = db_all(
    "SELECT p.*, c.name AS category_name
     FROM posts p LEFT JOIN categories c ON c.id = p.category_id
     {$clause}
     ORDER BY COALESCE(p.published_at, p.created_at) DESC, p.id DESC
     LIMIT 20 OFFSET " . (int) $page['offset'],
    $params
);

$categories = get_categories('post');

$admin_title = 'Insights';
$admin_lead  = $total . ' article' . ($total === 1 ? '' : 's') . ' in the system.';
$crumbs = [['label' => 'Insights']];
$header_actions = '<a href="create" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>New article</a>';

require __DIR__ . '/../includes/header.php';
?>

<section class="a-card">

  <form class="a-toolbar" method="get" action="./">
    <div class="input-group" style="max-width:280px">
      <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
      <input type="search" class="form-control" name="q" value="<?= esc($search) ?>"
             placeholder="Search titles, excerpts, tags" aria-label="Search articles">
    </div>

    <select class="form-select" name="status" data-autosubmit aria-label="Filter by status">
      <option value="">All statuses</option>
      <option value="published" <?= $status === 'published' ? 'selected' : '' ?>>Published</option>
      <option value="draft" <?= $status === 'draft' ? 'selected' : '' ?>>Draft</option>
    </select>

    <select class="form-select" name="category" data-autosubmit aria-label="Filter by category">
      <option value="">All categories</option>
      <?php foreach ($categories as $cat): ?>
        <option value="<?= (int) $cat['id'] ?>" <?= $category === (int) $cat['id'] ? 'selected' : '' ?>>
          <?= esc($cat['name']) ?>
        </option>
      <?php endforeach; ?>
    </select>

    <button type="submit" class="btn btn-outline-secondary btn-sm">Apply</button>
    <?php if ($search !== '' || $status !== '' || $category > 0): ?>
      <a href="./" class="btn btn-link btn-sm">Clear</a>
    <?php endif; ?>
  </form>

  <?php if ($posts): ?>
    <div class="table-responsive">
      <table class="table a-table align-middle">
        <thead>
          <tr>
            <th style="width:80px">Visual</th>
            <th>Article</th>
            <th>Category</th>
            <th>Published</th>
            <th>Status</th>
            <th class="text-end">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($posts as $p): ?>
            <tr>
              <td>
                <?php if ($p['featured_image']): ?>
                  <img src="<?= esc($SITE_BASE . $p['featured_image']) ?>" alt="" class="a-table__thumb">
                <?php else: ?>
                  <span class="a-table__thumb d-inline-grid" style="place-items:center">
                    <i class="bi bi-image" style="color:var(--a-ink-3)"></i>
                  </span>
                <?php endif; ?>
              </td>
              <td>
                <a href="edit?id=<?= (int) $p['id'] ?>" class="a-table__title"><?= esc($p['title']) ?></a>
                <span class="a-table__sub">
                  /<?= esc($p['slug']) ?>
                  <?php if ((int) $p['featured'] === 1): ?>
                    &middot; <span class="badge badge-maroon">Featured</span>
                  <?php endif; ?>
                </span>
              </td>
              <td><span class="a-table__sub"><?= esc($p['category_name'] ?: 'Not set') ?></span></td>
              <td><span class="a-table__sub"><?= esc($p['published_at'] ? format_date($p['published_at'], 'j M Y') : 'Not published') ?></span></td>
              <td><?= status_badge($p['status']) ?></td>
              <td>
                <div class="a-table__actions">
                  <?php if ($p['status'] === 'published'): ?>
                    <a href="<?= esc($SITE_BASE) ?>blog-post?slug=<?= urlencode($p['slug']) ?>"
                       class="btn btn-outline-secondary" target="_blank" rel="noopener" title="View on the site">
                      <i class="bi bi-box-arrow-up-right"></i>
                    </a>
                  <?php endif; ?>
                  <a href="edit?id=<?= (int) $p['id'] ?>" class="btn btn-outline-secondary">Edit</a>
                  <form method="post" action="delete" class="d-inline"
                        data-confirm="Delete &quot;<?= esc($p['title']) ?>&quot;? This cannot be undone.">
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

    <?php if ($page['pages'] > 1): ?>
      <div class="a-card__foot d-flex justify-content-between align-items-center">
        <span class="a-table__sub">Page <?= $page['page'] ?> of <?= $page['pages'] ?></span>
        <div class="btn-group btn-group-sm">
          <?php
          $qs = static function (int $n) use ($search, $status, $category): string {
              return 'index.php?' . http_build_query(array_filter([
                  'q' => $search, 'status' => $status,
                  'category' => $category ?: '', 'page' => $n,
              ]));
          };
          ?>
          <a class="btn btn-outline-secondary <?= $page['page'] <= 1 ? 'disabled' : '' ?>" href="<?= esc($qs($page['page'] - 1)) ?>">Previous</a>
          <a class="btn btn-outline-secondary <?= $page['page'] >= $page['pages'] ? 'disabled' : '' ?>" href="<?= esc($qs($page['page'] + 1)) ?>">Next</a>
        </div>
      </div>
    <?php endif; ?>

  <?php else: ?>
    <div class="a-empty">
      <i class="bi bi-journal-text"></i>
      <?php if ($search !== '' || $status !== '' || $category > 0): ?>
        <p>No articles match those filters.</p>
        <a href="./" class="btn btn-outline-secondary btn-sm">Clear filters</a>
      <?php else: ?>
        <p>No articles yet. The Insights page fills itself from here.</p>
        <a href="create" class="btn btn-primary btn-sm">Write the first one</a>
      <?php endif; ?>
    </div>
  <?php endif; ?>

</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
