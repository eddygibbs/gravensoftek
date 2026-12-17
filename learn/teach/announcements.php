<?php
declare(strict_types=1);

$BASE = '../';
require __DIR__ . '/../includes/init.php';
$me = require_instructor('../');
$uid = (int) $me['id'];
$courses = array_values(array_filter(teach_courses($uid), static fn($c) => $c['status'] === 'published'));

if (is_post()) {
    portal_require_post_csrf();
    $course = teach_course(post_int('course'), $me);
    $intake = post_int('intake') ? db_one('SELECT id FROM intakes WHERE id = ? AND course_id = ?', [post_int('intake'), $course['id']]) : null;
    $title = mb_substr(post_str('title'), 0, 200);
    $body = mb_substr(post_str('body'), 0, 5000);
    if (mb_strlen($title) < 3 || mb_strlen($body) < 10) {
        flash('error', 'Add a title and a message.');
    } elseif (!rate_limit_hit('announce:' . $uid, 20, 3600)) {
        flash('error', 'Too many announcements in the last hour.');
    } else {
        db_run("INSERT INTO announcements (scope, course_id, intake_id, author_learner, title, body, published_at) VALUES ('course', ?, ?, ?, ?, ?, ?)",
            [$course['id'], $intake['id'] ?? null, $uid, $title, $body, now_sql()]);
        $n = notify_course((int) $course['id'], $intake ? (int) $intake['id'] : null, 'announcement', $title, excerpt_text($body, 140), 'course.php?id=' . (int) $course['id']);
        flash('success', 'Posted. ' . plural($n, 'learner') . ' notified.');
    }
    redirect('announcements');
}

$ids = array_map('intval', array_column($courses, 'id'));
$posted = $ids ? db_all('SELECT a.*, c.title AS course_title, i.name AS intake_name FROM announcements a JOIN courses c ON c.id = a.course_id LEFT JOIN intakes i ON i.id = a.intake_id
                        WHERE a.course_id IN (' . in_list($ids) . ') ORDER BY a.published_at DESC LIMIT 30', $ids) : [];
$intakes = $ids ? db_all('SELECT id, name, course_id FROM intakes WHERE course_id IN (' . in_list($ids) . ') AND ends_on >= ? AND status = "scheduled" ORDER BY starts_on', array_merge($ids, [today_sql()])) : [];
$titles = array_column($courses, 'title', 'id');

portal_start(['title' => 'Announcements', 'area' => 'teach', 'active' => 'announcements', 'me' => $me, 'lead' => 'Messages to a whole course or one intake. Learners get a notification.']);
?>
<div class="cols">
  <div class="panel">
    <div class="panel__head"><h2>Posted</h2><span class="small muted"><?= plural(count($posted), 'announcement') ?></span></div>
    <?php if ($posted): foreach ($posted as $a): ?>
      <article class="ann ann--card"><div class="ann__tags"><span class="chip chip--neutral"><?= esc($a['course_title']) ?></span><?php if ($a['intake_name']): ?><span class="chip chip--neutral"><?= esc($a['intake_name']) ?></span><?php endif; ?></div><strong><?= esc($a['title']) ?></strong><time datetime="<?= esc($a['published_at']) ?>">Posted <?= esc(time_ago($a['published_at'])) ?></time><p style="white-space:pre-line"><?= esc($a['body']) ?></p></article>
    <?php endforeach; else: ?><p class="empty-note">Nothing posted yet.</p><?php endif; ?>
  </div>
  <?php if ($courses): ?>
  <form method="post" class="panel">
    <?= csrf_field() ?>
    <div class="panel__head"><h2>New announcement</h2></div>
    <div class="fgrid fgrid--1">
      <div class="fld"><label for="ac">Course</label><select id="ac" name="course"><?php foreach ($courses as $c): ?><option value="<?= (int) $c['id'] ?>"><?= esc($c['title']) ?></option><?php endforeach; ?></select></div>
      <div class="fld"><label for="ai">Intake</label><select id="ai" name="intake"><option value="">Everyone in the course</option><?php foreach ($intakes as $in): ?><option value="<?= (int) $in['id'] ?>"><?= esc($in['name']) ?>: <?= esc((string) ($titles[$in['course_id']] ?? '')) ?></option><?php endforeach; ?></select></div>
      <div class="fld"><label for="at">Title</label><input id="at" name="title" required maxlength="200"></div>
      <div class="fld"><label for="ab">Message</label><textarea id="ab" name="body" rows="6" required maxlength="5000"></textarea></div>
      <div><button class="btn" type="submit">Post and notify</button></div>
    </div>
  </form>
  <?php endif; ?>
</div>
<?php portal_end(); ?>
