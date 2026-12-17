<?php
$ADMIN_BASE = '../';
require __DIR__ . '/../includes/bootstrap.php';
require_admin($ADMIN_BASE);
require __DIR__ . '/../includes/academy.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = post_str('action');
    $name = mb_substr(post_str('name'), 0, 120);
    $accent = post_enum('accent', ['maroon', 'green', 'amber', 'ink'], 'maroon');
    if ($action === 'create' || $action === 'update') {
        if (mb_strlen($name) < 2) {
            flash('error', 'Enter a category name.');
            redirect('categories');
        }
        $id = post_int('category');
        $slug = slugify(post_str('slug') ?: $name);
        if (db_value('SELECT id FROM course_categories WHERE slug = ? AND id <> ?', [$slug, $id])) {
            $slug .= '-' . substr(bin2hex(random_bytes(2)), 0, 3);
        }
        if ($action === 'create') {
            db_run('INSERT INTO course_categories (name, slug, description, accent, display_order) VALUES (?, ?, ?, ?, ?)',
                [$name, $slug, mb_substr(post_str('description'), 0, 300) ?: null, $accent, post_int('display_order')]);
        } else {
            db_run('UPDATE course_categories SET name = ?, slug = ?, description = ?, accent = ?, display_order = ? WHERE id = ?',
                [$name, $slug, mb_substr(post_str('description'), 0, 300) ?: null, $accent, post_int('display_order'), $id]);
        }
        flash('success', 'Category saved.');
    } elseif ($action === 'delete') {
        db_run('DELETE FROM course_categories WHERE id = ?', [post_int('category')]);
        flash('success', 'Category deleted. Its courses are now uncategorised.');
    }
    redirect('categories');
}
$cats = db_all('SELECT k.*, (SELECT COUNT(*) FROM courses c WHERE c.category_id = k.id) AS courses FROM course_categories k ORDER BY display_order, name');
$accents = ['maroon' => 'Maroon', 'green' => 'Green', 'amber' => 'Amber', 'ink' => 'Ink'];

$admin_title = 'Course categories';
$admin_lead = 'Categories drive the catalogue filters and the colour of generated covers.';
$crumbs = [['label' => 'Academy', 'href' => './'], ['label' => 'Categories']];
require __DIR__ . '/../includes/header.php';
?>
<section class="a-card">
  <div class="table-responsive"><table class="table a-table align-middle">
    <thead><tr><th>Name</th><th>Slug</th><th>Description</th><th>Accent</th><th>Order</th><th class="text-end"></th></tr></thead>
    <tbody>
      <?php foreach ($cats as $k): ?>
        <?php $fid = 'cat' . (int) $k['id']; ?>
        <tr>
          <td><form id="<?= $fid ?>" method="post"><?= csrf_field() ?><input type="hidden" name="action" value="update"><input type="hidden" name="category" value="<?= (int) $k['id'] ?>"></form>
            <input form="<?= $fid ?>" class="form-control form-control-sm" name="name" value="<?= esc($k['name']) ?>" aria-label="Name"><span class="a-table__sub"><?= plural((int) $k['courses'], 'course') ?></span></td>
          <td><input form="<?= $fid ?>" class="form-control form-control-sm" name="slug" value="<?= esc($k['slug']) ?>" aria-label="Slug"></td>
          <td><input form="<?= $fid ?>" class="form-control form-control-sm" name="description" value="<?= esc((string) $k['description']) ?>" aria-label="Description"></td>
          <td><select form="<?= $fid ?>" class="form-select form-select-sm" name="accent" aria-label="Accent"><?php foreach ($accents as $a => $l): ?><option value="<?= $a ?>"<?= $k['accent'] === $a ? ' selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></td>
          <td><input form="<?= $fid ?>" class="form-control form-control-sm" style="width:70px" type="number" name="display_order" value="<?= (int) $k['display_order'] ?>" aria-label="Order"></td>
          <td class="text-end text-nowrap"><button form="<?= $fid ?>" class="btn btn-sm btn-outline-secondary" type="submit">Save</button>
            <form method="post" class="d-inline" data-confirm="Delete this category?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="category" value="<?= (int) $k['id'] ?>"><button class="btn btn-sm btn-outline-danger" type="submit">Delete</button></form></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table></div>
</section>
<section class="a-card mt-3"><div class="a-card__head"><h2>Add a category</h2></div>
  <form class="a-card__body row g-2 align-items-end" method="post"><?= csrf_field() ?><input type="hidden" name="action" value="create">
    <div class="col-md-3"><label class="form-label small" for="nn">Name</label><input class="form-control" id="nn" name="name" required></div>
    <div class="col-md-5"><label class="form-label small" for="nd">Description</label><input class="form-control" id="nd" name="description"></div>
    <div class="col-md-2"><label class="form-label small" for="na">Accent</label><select class="form-select" id="na" name="accent"><?php foreach ($accents as $a => $l): ?><option value="<?= $a ?>"><?= $l ?></option><?php endforeach; ?></select></div>
    <div class="col-md-1"><label class="form-label small" for="no">Order</label><input class="form-control" id="no" name="display_order" type="number" value="<?= count($cats) + 1 ?>"></div>
    <div class="col-md-1"><button class="btn btn-primary w-100" type="submit">Add</button></div>
  </form></section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
