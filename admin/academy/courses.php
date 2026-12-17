<?php
$ADMIN_BASE = '../';
require __DIR__ . '/../includes/bootstrap.php';
require_admin($ADMIN_BASE);
require __DIR__ . '/../includes/academy.php';
$admin = academy_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $c = db_one('SELECT * FROM courses WHERE id = ?', [post_int('course')]);
    $action = post_str('action');
    if ($c) {
        if ($action === 'publish') {
            db_run("UPDATE courses SET status = 'published', published_at = COALESCE(published_at, ?), review_note = NULL WHERE id = ?", [now_sql(), $c['id']]);
            intakes_roll_forward((int) $c['id']);
            notify((int) $c['instructor_id'], 'course', 'Published: ' . $c['title'], 'Your course is live in the catalogue and open for enrolment.', 'teach/builder.php?id=' . (int) $c['id']);
            audit('admin', $admin['id'], $admin['name'], 'course.published', 'course', (int) $c['id'], $c['title']);
            flash('success', 'Published. Intakes were scheduled automatically.');
        } elseif ($action === 'return') {
            $note = trim(post_str('note'));
            if (mb_strlen($note) < 10) {
                flash('error', 'Write a note so the instructor knows what to change.');
            } else {
                db_run("UPDATE courses SET status = 'draft', review_note = ? WHERE id = ?", [mb_substr($note, 0, 3000), $c['id']]);
                notify((int) $c['instructor_id'], 'course', 'Changes requested: ' . $c['title'], excerpt_text($note, 160), 'teach/builder.php?id=' . (int) $c['id']);
                audit('admin', $admin['id'], $admin['name'], 'course.returned', 'course', (int) $c['id'], $note);
                flash('success', 'Sent back to the instructor with your notes.');
            }
        } elseif ($action === 'feature') {
            db_run('UPDATE courses SET featured = 1 - featured WHERE id = ?', [$c['id']]);
            flash('success', 'Featured setting updated.');
        } elseif ($action === 'archive') {
            db_run("UPDATE courses SET status = IF(status = 'archived', 'draft', 'archived') WHERE id = ?", [$c['id']]);
            audit('admin', $admin['id'], $admin['name'], 'course.archive_toggled', 'course', (int) $c['id'], $c['title']);
            flash('success', $c['status'] === 'archived' ? 'Restored as a draft.' : 'Archived. It no longer appears in the catalogue; enrolled learners keep access.');
        } elseif ($action === 'order') {
            db_run('UPDATE courses SET display_order = ? WHERE id = ?', [max(0, min(999, post_int('display_order'))), $c['id']]);
        }
    }
    redirect('courses' . (post_int('back_review') ? '?review=' . (int) $c['id'] : ''));
}

$review = get_int('review') ? db_one('SELECT c.*, l.name AS instructor_name, l.email AS instructor_email, cat.name AS category_name FROM courses c JOIN learners l ON l.id = c.instructor_id LEFT JOIN course_categories cat ON cat.id = c.category_id WHERE c.id = ?', [get_int('review')]) : null;
$filter = in_array(get_str('status'), ['review', 'draft', 'published', 'archived'], true) ? get_str('status') : '';
$rows = db_all(
    'SELECT c.*, l.name AS instructor_name, cat.name AS category_name,
            (SELECT COUNT(*) FROM enrolments e WHERE e.course_id = c.id AND e.status IN ("active","completed")) AS learners
     FROM courses c JOIN learners l ON l.id = c.instructor_id LEFT JOIN course_categories cat ON cat.id = c.category_id'
    . ($filter ? ' WHERE c.status = ?' : '') . ' ORDER BY FIELD(c.status, "review", "published", "draft", "archived"), c.display_order, c.title',
    $filter ? [$filter] : []
);

$admin_title = $review ? 'Review: ' . $review['title'] : 'Courses';
$admin_lead = $review ? 'By ' . $review['instructor_name'] : 'Courses submitted by instructors appear first. Publishing makes a course live and schedules its intakes.';
$crumbs = [['label' => 'Academy', 'href' => './'], ['label' => 'Courses', 'href' => $review ? 'courses.php' : null]];
require __DIR__ . '/../includes/header.php';
?>
<?php if ($review): ?>
  <?php $checks = course_readiness($review); $path = course_path((int) $review['id']); ?>
  <div class="row g-3">
    <div class="col-lg-8">
      <section class="a-card"><div class="a-card__head"><h2>Course</h2><?= academy_badge($review['status']) ?></div><div class="a-card__body">
        <p class="lead mb-2"><?= esc($review['subtitle']) ?></p>
        <p><?= esc($review['summary']) ?></p>
        <p class="small text-muted mb-0"><?= esc($review['category_name'] ?? 'No category') ?> · <?= esc(level_label($review['level'])) ?> · <?= (int) $review['duration_weeks'] ?> weeks · <?= esc(price_headline($review)) ?><?= $review['early_bird_price_ugx'] ? ' · early bird ' . esc(ugx((int) $review['early_bird_price_ugx'])) : '' ?><?= (int) $review['instalments'] > 1 ? ' · ' . (int) $review['instalments'] . ' instalments' : '' ?></p>
      </div></section>
      <section class="a-card mt-3"><div class="a-card__head"><h2>The Path</h2></div><div class="a-card__body">
        <?php foreach ($path as $i => $p): ?>
          <h3 class="h6 mt-2">Module <?= $i + 1 ?>: <?= esc($p['module']['title']) ?></h3>
          <ul class="small mb-2"><?php foreach ($p['items'] as $it): ?><li><?= $it['type'] === 'lesson' ? 'Lesson' : (!empty($it['is_capstone']) ? '<strong>Capstone</strong>' : 'Assignment') ?>: <?= esc($it['title']) ?></li><?php endforeach; ?></ul>
        <?php endforeach; ?>
        <?php if (!$path): ?><p class="text-muted small mb-0">No modules yet.</p><?php endif; ?>
      </div></section>
    </div>
    <div class="col-lg-4">
      <section class="a-card"><div class="a-card__head"><h2>Checklist</h2></div><div class="a-card__body small">
        <?php foreach ($checks as $label => $ok): ?><div class="mb-1"><i class="bi bi-<?= $ok ? 'check-circle text-success' : 'x-circle text-danger' ?> me-1"></i><?= esc($label) ?></div><?php endforeach; ?>
      </div></section>
      <section class="a-card mt-3"><div class="a-card__head"><h2>Decision</h2></div><div class="a-card__body">
        <?php if ($review['status'] !== 'published'): ?>
          <form method="post" class="mb-3"><?= csrf_field() ?><input type="hidden" name="course" value="<?= (int) $review['id'] ?>"><input type="hidden" name="action" value="publish"><input type="hidden" name="back_review" value="1">
            <button class="btn btn-success w-100" type="submit"<?= in_array(false, $checks, true) ? ' disabled' : '' ?>>Publish course</button></form>
          <form method="post"><?= csrf_field() ?><input type="hidden" name="course" value="<?= (int) $review['id'] ?>"><input type="hidden" name="action" value="return"><input type="hidden" name="back_review" value="1">
            <label class="form-label small" for="note">Notes for the instructor</label><textarea class="form-control mb-2" id="note" name="note" rows="4" required></textarea>
            <button class="btn btn-outline-secondary w-100" type="submit">Send back with notes</button></form>
        <?php else: ?>
          <p class="small">Live since <?= esc(format_date($review['published_at'], 'j M Y')) ?>. <a href="<?= esc($SITE_BASE) ?>course?slug=<?= esc($review['slug']) ?>" target="_blank" rel="noopener">Public page</a></p>
        <?php endif; ?>
      </div></section>
    </div>
  </div>
<?php else: ?>
<section class="a-card">
  <div class="a-toolbar">
    <div class="btn-group btn-group-sm"><?php foreach (['' => 'All', 'review' => 'In review', 'published' => 'Published', 'draft' => 'Drafts', 'archived' => 'Archived'] as $k => $l): ?><a class="btn btn-outline-secondary<?= $filter === $k ? ' active' : '' ?>" href="courses.php<?= $k ? '?status=' . $k : '' ?>"><?= $l ?></a><?php endforeach; ?></div>
  </div>
  <div class="table-responsive"><table class="table a-table align-middle">
    <thead><tr><th>Course</th><th>Status</th><th class="text-end">Learners</th><th>Order</th><th class="text-end">Actions</th></tr></thead>
    <tbody><?php foreach ($rows as $c): ?>
      <tr>
        <td><a class="a-table__title" href="courses?review=<?= (int) $c['id'] ?>"><?= esc($c['title']) ?></a><span class="a-table__sub"><?= esc($c['instructor_name']) ?> · <?= esc($c['category_name'] ?? 'Uncategorised') ?> · <?= esc(price_headline($c)) ?></span></td>
        <td><?= academy_badge($c['status']) ?><?= (int) $c['featured'] ? ' <span class="badge badge-info">Featured</span>' : '' ?></td>
        <td class="text-end"><?= (int) $c['learners'] ?></td>
        <td><form method="post" class="d-flex gap-1"><?= csrf_field() ?><input type="hidden" name="course" value="<?= (int) $c['id'] ?>"><input type="hidden" name="action" value="order"><input class="form-control form-control-sm" style="width:70px" type="number" name="display_order" value="<?= (int) $c['display_order'] ?>" aria-label="Display order"><button class="btn btn-sm btn-outline-secondary" type="submit">Set</button></form></td>
        <td><div class="a-table__actions">
          <a class="btn btn-outline-secondary" href="courses?review=<?= (int) $c['id'] ?>"><?= $c['status'] === 'review' ? 'Review' : 'Open' ?></a>
          <form method="post"><?= csrf_field() ?><input type="hidden" name="course" value="<?= (int) $c['id'] ?>"><input type="hidden" name="action" value="feature"><button class="btn btn-outline-secondary" type="submit"><?= (int) $c['featured'] ? 'Unfeature' : 'Feature' ?></button></form>
          <form method="post" data-confirm="<?= $c['status'] === 'archived' ? 'Restore this course as a draft?' : 'Archive this course? It leaves the catalogue; enrolled learners keep access.' ?>"><?= csrf_field() ?><input type="hidden" name="course" value="<?= (int) $c['id'] ?>"><input type="hidden" name="action" value="archive"><button class="btn btn-outline-secondary" type="submit"><?= $c['status'] === 'archived' ? 'Restore' : 'Archive' ?></button></form>
        </div></td>
      </tr>
    <?php endforeach; ?></tbody>
  </table></div>
</section>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
