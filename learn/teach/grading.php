<?php
declare(strict_types=1);

$BASE = '../';
require __DIR__ . '/../includes/init.php';
$me = require_instructor('../');
$uid = (int) $me['id'];
$tab = get_str('tab') === 'showcase' ? 'showcase' : (get_str('tab') === 'done' ? 'done' : 'queue');

if (is_post()) {
    portal_require_post_csrf();
    $item = db_one('SELECT s.*, c.instructor_id FROM showcase_items s JOIN courses c ON c.id = s.course_id WHERE s.id = ?', [post_int('item')]);
    if ($item && (int) $item['instructor_id'] === $uid) {
        $approve = post_str('decision') === 'approve';
        db_run('UPDATE showcase_items SET status = ?, approved_at = ? WHERE id = ?', [$approve ? 'approved' : 'rejected', $approve ? now_sql() : null, $item['id']]);
        notify((int) $item['learner_id'], 'showcase', $approve ? 'Your capstone is in the Showcase' : 'Showcase request not approved',
            $approve ? '"' . $item['title'] . '" is now public.' : 'Your instructor left it unpublished for now. You can update and resend it.', 'certificates.php');
        audit('instructor', $uid, $me['name'], $approve ? 'showcase.approved' : 'showcase.rejected', 'showcase', (int) $item['id'], $item['title']);
        flash('success', $approve ? 'Published to the Showcase.' : 'Request declined.');
    }
    redirect('grading?tab=showcase');
}

$queue = db_all(
    "SELECT s.id, s.attempt, s.submitted_at, s.graded_at, s.status, s.grade, a.title, a.is_capstone, a.max_points, c.title AS course_title, l.name, l.avatar_path
     FROM submissions s JOIN assignments a ON a.id = s.assignment_id JOIN courses c ON c.id = s.course_id JOIN learners l ON l.id = s.learner_id
     WHERE c.instructor_id = ? AND " . ($tab === 'done' ? "s.status IN ('graded','revise') ORDER BY s.graded_at DESC LIMIT 50" : "s.status = 'submitted' ORDER BY s.submitted_at ASC LIMIT 100"),
    [$uid]
);
$show = db_all(
    "SELECT s.*, c.title AS course_title, l.name FROM showcase_items s JOIN courses c ON c.id = s.course_id JOIN learners l ON l.id = s.learner_id
     WHERE c.instructor_id = ? AND s.status = 'pending' ORDER BY s.created_at",
    [$uid]
);

$waitClass = static function (string $since): string {
    $h = (academy_now()->getTimestamp() - strtotime($since)) / 3600;
    return $h < 24 ? 'wait' : ($h < 72 ? 'wait wait--mid' : 'wait wait--late');
};
$queueTotal = $tab === 'queue' ? count($queue) : teach_queue_count($uid);

portal_start(['title' => 'Grading', 'area' => 'teach', 'active' => 'grading', 'me' => $me, 'lead' => 'Oldest first. Every learner gets written feedback from you.']);
?>
<nav class="seg" aria-label="Grading views">
  <a href="grading"<?= $tab === 'queue' ? ' aria-current="page"' : '' ?>>To grade <b><?= $queueTotal ?></b></a>
  <a href="grading?tab=showcase"<?= $tab === 'showcase' ? ' aria-current="page"' : '' ?>>Showcase <b><?= count($show) ?></b></a>
  <a href="grading?tab=done"<?= $tab === 'done' ? ' aria-current="page"' : '' ?>>Recently graded</a>
</nav>

<?php if ($tab === 'showcase'): ?>
  <?php if ($show): ?><div class="queue"><?php foreach ($show as $it): ?>
    <article class="qcard">
      <?= avatar(['name' => $it['name']], 'avatar') ?>
      <div class="qcard__main"><strong><?= esc($it['title']) ?></strong><span><?= esc($it['name']) ?> · <?= esc($it['course_title']) ?></span>
        <?php if ($it['summary']): ?><p class="small" style="margin-top:.5rem"><?= esc((string) $it['summary']) ?></p><?php endif; ?>
        <?php if ($it['link_url']): ?><p class="small" style="margin-top:.35rem"><a class="tlink" href="<?= esc($it['link_url']) ?>" target="_blank" rel="noopener nofollow"><?= esc($it['link_url']) ?></a></p><?php endif; ?>
        <?php if ($it['image_path']): ?><img src="<?= esc($SITE . $it['image_path']) ?>" alt="" style="max-width:min(100%,320px);border-radius:12px;margin-top:.8rem"><?php endif; ?></div>
      <form method="post" class="qcard__act"><?= csrf_field() ?><input type="hidden" name="item" value="<?= (int) $it['id'] ?>">
        <button class="btn btn--sm" name="decision" value="approve" type="submit">Approve</button>
        <button class="btn btn--sm btn--quiet" name="decision" value="reject" type="submit">Decline</button></form>
    </article>
  <?php endforeach; ?></div>
  <?php else: ?><div class="panel"><p class="empty-note">No showcase requests waiting.</p></div><?php endif; ?>
<?php elseif ($queue): ?>
  <div class="queue">
    <?php foreach ($queue as $q): ?>
      <article class="qcard">
        <?= avatar($q, 'avatar') ?>
        <div class="qcard__main">
          <strong><a href="grade?id=<?= (int) $q['id'] ?>"><?= esc($q['title']) ?></a></strong>
          <span><?= esc($q['name']) ?> · <?= esc($q['course_title']) ?></span>
          <div class="qcard__tags">
            <?php if ($tab === 'done'): ?>
              <?= $q['status'] === 'graded' ? '<span class="chip chip--real">' . (int) $q['grade'] . ' / ' . (int) $q['max_points'] . '</span>' : '<span class="chip chip--progress">Revision requested</span>' ?>
              <?php if ($q['graded_at']): ?><span class="chip chip--neutral">Graded <?= esc(time_ago($q['graded_at'])) ?></span><?php endif; ?>
            <?php else: ?>
              <span class="<?= $waitClass($q['submitted_at']) ?>">Waiting <?= esc(time_ago($q['submitted_at'])) ?></span>
            <?php endif; ?>
            <?= (int) $q['is_capstone'] ? '<span class="chip chip--progress">Capstone</span>' : '' ?>
            <?= (int) $q['attempt'] > 1 ? '<span class="chip chip--neutral">Attempt ' . (int) $q['attempt'] . '</span>' : '' ?>
          </div>
        </div>
        <div class="qcard__act"><a class="btn btn--sm<?= $tab === 'done' ? ' btn--quiet' : '' ?>" href="grade?id=<?= (int) $q['id'] ?>"><?= $tab === 'done' ? 'View' : 'Grade' ?> <?= icon('arrow-right') ?></a></div>
      </article>
    <?php endforeach; ?>
  </div>
<?php else: ?>
  <div class="panel"><p class="empty-note"><?= $tab === 'done' ? 'Nothing graded yet.' : 'The queue is clear. Every submission has feedback.' ?></p></div>
<?php endif; ?>
<?php portal_end(); ?>
