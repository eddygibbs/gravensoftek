<?php
$ADMIN_BASE = '../';
require __DIR__ . '/../includes/bootstrap.php';
require_login($ADMIN_BASE);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && post_str('action') === 'reorder') {
    require_csrf();
    foreach ((array) ($_POST['order'] ?? []) as $memberId => $position) {
        db_run('UPDATE team_members SET display_order = ? WHERE id = ?', [(int) $position, (int) $memberId]);
    }
    flash('success', 'Team order updated.');
    redirect('./');
}

$team = db_all('SELECT * FROM team_members ORDER BY display_order ASC, id ASC');

$admin_title = 'Team';
$admin_lead  = 'People and open roles shown on the Team page and in the About page summary.';
$crumbs = [['label' => 'Team']];
$header_actions = '<a href="create" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>New team member</a>';

require __DIR__ . '/../includes/header.php';
?>

<section class="a-card">
  <?php if ($team): ?>
    <form method="post" action="./">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="reorder">

      <div class="table-responsive">
        <table class="table a-table align-middle">
          <thead>
            <tr>
              <th style="width:96px">Order</th>
              <th style="width:60px">Photo</th>
              <th>Person</th>
              <th>Role</th>
              <th>Status</th>
              <th class="text-end">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($team as $m): ?>
              <?php $isOpen = (int) $m['is_placeholder'] === 1 || trim((string) $m['name']) === ''; ?>
              <tr>
                <td>
                  <input type="number" class="form-control form-control-sm" style="width:74px"
                         name="order[<?= (int) $m['id'] ?>]" value="<?= (int) $m['display_order'] ?>"
                         min="0" max="999" aria-label="Display order for <?= esc($m['role']) ?>">
                </td>
                <td>
                  <?php if ($m['photo']): ?>
                    <img src="<?= esc($SITE_BASE . $m['photo']) ?>" alt="" class="a-table__thumb" style="border-radius:50%;width:42px;height:42px">
                  <?php else: ?>
                    <span class="a-table__thumb d-inline-grid" style="place-items:center;border-radius:50%;width:42px;height:42px">
                      <i class="bi bi-person" style="color:var(--a-ink-3)"></i>
                    </span>
                  <?php endif; ?>
                </td>
                <td>
                  <a href="edit?id=<?= (int) $m['id'] ?>" class="a-table__title">
                    <?= $isOpen ? '<span class="text-muted fst-italic">Open role</span>' : esc($m['name']) ?>
                  </a>
                  <span class="a-table__sub"><?= esc($m['role']) ?></span>
                </td>
                <td>
                  <?= $isOpen
                        ? '<span class="badge badge-secondary">Unfilled</span>'
                        : '<span class="badge badge-success">Named</span>' ?>
                </td>
                <td><?= status_badge($m['status']) ?></td>
                <td>
                  <div class="a-table__actions">
                    <a href="edit?id=<?= (int) $m['id'] ?>" class="btn btn-outline-secondary">Edit</a>
                    <button type="submit" form="del-team-<?= (int) $m['id'] ?>"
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
        <span class="a-table__sub">This is the order people appear in on the Team page.</span>
      </div>
    </form>

    <?php foreach ($team as $m): ?>
      <form method="post" action="delete" id="del-team-<?= (int) $m['id'] ?>" class="d-none"
            data-confirm="Remove &quot;<?= esc($m['name'] ?: $m['role']) ?>&quot; from the team? This cannot be undone.">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
      </form>
    <?php endforeach; ?>

  <?php else: ?>
    <div class="a-empty">
      <i class="bi bi-people"></i>
      <p>No team members yet. Add people as their details are confirmed.</p>
      <a href="create" class="btn btn-primary btn-sm">Add the first person</a>
    </div>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
