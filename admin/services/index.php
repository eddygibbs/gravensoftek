<?php
$ADMIN_BASE = '../';
require __DIR__ . '/../includes/bootstrap.php';
require_login($ADMIN_BASE);

// Reordering is a small POST rather than a whole edit round trip.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && post_str('action') === 'reorder') {
    require_csrf();
    foreach ((array) ($_POST['order'] ?? []) as $serviceId => $position) {
        db_run('UPDATE services SET display_order = ? WHERE id = ?', [(int) $position, (int) $serviceId]);
    }
    flash('success', 'Service order updated.');
    redirect('./');
}

$services = db_all('SELECT * FROM services ORDER BY display_order ASC, id ASC');
$total = count($services);

$admin_title = 'Services';
$admin_lead  = 'These drive the Services page, the Solutions menu and the footer.';
$crumbs = [['label' => 'Services']];
$header_actions = '<a href="create" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>New service</a>';

require __DIR__ . '/../includes/header.php';
?>

<section class="a-card">
  <?php if ($services): ?>
    <form method="post" action="./">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="reorder">

      <div class="table-responsive">
        <table class="table a-table align-middle">
          <thead>
            <tr>
              <th style="width:96px">Order</th>
              <th>Service</th>
              <th>Category</th>
              <th>Homepage</th>
              <th>Status</th>
              <th class="text-end">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($services as $svc): ?>
              <tr>
                <td>
                  <input type="number" class="form-control form-control-sm" style="width:74px"
                         name="order[<?= (int) $svc['id'] ?>]" value="<?= (int) $svc['display_order'] ?>"
                         min="0" max="999" aria-label="Display order for <?= esc($svc['name']) ?>">
                </td>
                <td>
                  <a href="edit?id=<?= (int) $svc['id'] ?>" class="a-table__title"><?= esc($svc['name']) ?></a>
                  <span class="a-table__sub"><?= esc(excerpt_text($svc['short_description'], 88)) ?></span>
                </td>
                <td><span class="a-table__sub"><?= esc($svc['category'] ?: 'Not set') ?></span></td>
                <td>
                  <?= (int) $svc['featured'] === 1
                        ? '<span class="badge badge-maroon">Featured</span>'
                        : '<span class="a-table__sub">Not set</span>' ?>
                </td>
                <td><?= status_badge($svc['status']) ?></td>
                <td>
                  <div class="a-table__actions">
                    <?php if ($svc['status'] === 'published'): ?>
                      <a href="<?= esc($SITE_BASE) ?>services#<?= esc($svc['slug']) ?>"
                         class="btn btn-outline-secondary" target="_blank" rel="noopener" title="View on the site">
                        <i class="bi bi-box-arrow-up-right"></i>
                      </a>
                    <?php endif; ?>
                    <a href="edit?id=<?= (int) $svc['id'] ?>" class="btn btn-outline-secondary">Edit</a>
                    <button type="submit" form="del-svc-<?= (int) $svc['id'] ?>"
                            class="btn btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <div class="a-card__foot d-flex align-items-center gap-2">
        <button type="submit" class="btn btn-outline-secondary btn-sm">
          <i class="bi bi-arrow-down-up me-1"></i>Save order
        </button>
        <span class="a-table__sub">Lower numbers appear first, on the site and in the menu.</span>
      </div>
    </form>

    <?php // Delete forms live outside the reorder form so the two never nest. ?>
    <?php foreach ($services as $svc): ?>
      <form method="post" action="delete" id="del-svc-<?= (int) $svc['id'] ?>" class="d-none"
            data-confirm="Delete the &quot;<?= esc($svc['name']) ?>&quot; service? It will disappear from the Services page, the menu and the footer.">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int) $svc['id'] ?>">
      </form>
    <?php endforeach; ?>

  <?php else: ?>
    <div class="a-empty">
      <i class="bi bi-stack"></i>
      <p>No services yet. The Services page and the Solutions menu are both built from this list.</p>
      <a href="create" class="btn btn-primary btn-sm">Add the first service</a>
    </div>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
