<?php
declare(strict_types=1);

$BASE = '../';
require __DIR__ . '/../includes/init.php';
$me = require_instructor('../');
$all = get_str('show') === 'all';

$threads = db_all(
    "SELECT t.*, c.title AS course_title, l.title AS lesson_title, u.name, u.avatar_path
     FROM discussion_threads t JOIN courses c ON c.id = t.course_id JOIN lessons l ON l.id = t.lesson_id JOIN learners u ON u.id = t.learner_id
     WHERE c.instructor_id = ?" . ($all ? '' : ' AND t.is_answered = 0') . ' ORDER BY t.is_answered, t.last_activity_at DESC LIMIT 100',
    [(int) $me['id']]
);

portal_start(['title' => 'Questions', 'area' => 'teach', 'active' => 'questions', 'me' => $me, 'lead' => 'Questions learners asked on your lessons. Reply on the lesson page and pin the answer.']);
?>
<nav class="seg" aria-label="Question filter"><a href="questions"<?= $all ? '' : ' aria-current="page"' ?>>Unanswered</a><a href="questions?show=all"<?= $all ? ' aria-current="page"' : '' ?>>All questions</a></nav>
<?php if ($threads): ?>
  <div class="queue">
    <?php foreach ($threads as $t): ?>
      <article class="qcard">
        <?= avatar($t, 'avatar') ?>
        <div class="qcard__main">
          <strong><a href="../lesson?id=<?= (int) $t['lesson_id'] ?>#thread-<?= (int) $t['id'] ?>"><?= esc($t['title']) ?></a></strong>
          <span><?= esc($t['name']) ?> · <?= esc($t['lesson_title']) ?> · <?= esc($t['course_title']) ?></span>
          <div class="qcard__tags"><?= (int) $t['is_answered'] ? '<span class="chip chip--real">Answered</span>' : '<span class="chip chip--progress">Open</span>' ?><span class="chip chip--neutral"><?= esc(time_ago($t['last_activity_at'])) ?></span></div>
        </div>
        <div class="qcard__act"><a class="btn btn--sm<?= (int) $t['is_answered'] ? ' btn--quiet' : '' ?>" href="../lesson?id=<?= (int) $t['lesson_id'] ?>#thread-<?= (int) $t['id'] ?>"><?= (int) $t['is_answered'] ? 'View' : 'Answer' ?> <?= icon('arrow-right') ?></a></div>
      </article>
    <?php endforeach; ?>
  </div>
<?php else: ?><div class="panel"><p class="empty-note">No open questions. Learners ask on lesson pages; new ones appear here.</p></div><?php endif; ?>
<?php portal_end(); ?>
