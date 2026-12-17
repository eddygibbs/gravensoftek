<?php
$ADMIN_BASE = '../';
require __DIR__ . '/../includes/bootstrap.php';
require_admin($ADMIN_BASE);
require __DIR__ . '/../includes/academy.php';
$admin = academy_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    if (post_str('action') === 'create') {
        $title = mb_substr(post_str('title'), 0, 200);
        $body = mb_substr(post_str('body'), 0, 5000);
        if (mb_strlen($title) < 3 || mb_strlen($body) < 10) {
            flash('error', 'Add a title and a message.');
        } else {
            db_run("INSERT INTO announcements (scope, author_user, title, body, published_at) VALUES ('platform', ?, ?, ?, ?)", [$admin['id'], $title, $body, now_sql()]);
            if (isset($_POST['notify'])) {
                $ids = array_map('intval', array_column(db_all("SELECT DISTINCT learner_id FROM enrolments WHERE status = 'active'"), 'learner_id'));
                foreach ($ids as $id) {
                    notify($id, 'announcement', $title, excerpt_text($body, 140), 'index.php');
                }
            }
            audit('admin', $admin['id'], $admin['name'], 'announcement.posted', 'announcement', db_last_id(), $title);
            flash('success', 'Announcement posted.');
        }
    } elseif (post_str('action') === 'delete') {
        db_run("DELETE FROM announcements WHERE id = ? AND scope = 'platform'", [post_int('announcement')]);
        flash('success', 'Announcement removed.');
    }
    redirect('announcements');
}
$rows = db_all("SELECT * FROM announcements WHERE scope = 'platform' ORDER BY published_at DESC LIMIT 50");

$admin_title = 'Announcements';
$admin_lead = 'Platform-wide messages on every learner\'s dashboard. Instructors post course announcements from the studio.';
$crumbs = [['label' => 'Academy', 'href' => './'], ['label' => 'Announcements']];
require __DIR__ . '/../includes/header.php';
?>
<div class="row g-3">
  <div class="col-lg-7"><section class="a-card"><div class="a-card__body">
    <?php foreach ($rows as $a): ?>
      <article class="border-bottom pb-3 mb-3"><div class="d-flex justify-content-between gap-2"><strong><?= esc($a['title']) ?></strong>
        <form method="post" data-confirm="Remove this announcement?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="announcement" value="<?= (int) $a['id'] ?>"><button class="btn btn-sm btn-link text-danger p-0" type="submit">Remove</button></form></div>
        <p class="small text-muted mb-1"><?= esc(format_date($a['published_at'], 'j M Y, H:i')) ?></p><p class="mb-0" style="white-space:pre-line"><?= esc($a['body']) ?></p></article>
    <?php endforeach; ?>
    <?php if (!$rows): ?><p class="text-muted mb-0">No announcements.</p><?php endif; ?>
  </div></section></div>
  <div class="col-lg-5"><section class="a-card"><div class="a-card__head"><h2>New announcement</h2></div>
    <form class="a-card__body" method="post"><?= csrf_field() ?><input type="hidden" name="action" value="create">
      <label class="form-label small" for="t">Title</label><input class="form-control mb-2" id="t" name="title" required maxlength="200">
      <label class="form-label small" for="b">Message</label><textarea class="form-control mb-2" id="b" name="body" rows="6" required></textarea>
      <div class="form-check mb-3"><input class="form-check-input" type="checkbox" id="n" name="notify" value="1"><label class="form-check-label small" for="n">Also send a notification to every active learner</label></div>
      <button class="btn btn-primary w-100" type="submit">Post</button></form></section></div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
