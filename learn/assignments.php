<?php
declare(strict_types=1);

require __DIR__ . '/includes/init.php';
$me = require_student();
$all = learner_assignments((int) $me['id'], false);

portal_start(['title' => 'Assignments', 'active' => 'assignments', 'me' => $me, 'lead' => 'Every assignment across your courses, by due date.']);
?>
<?php if (!$all): ?>
  <div class="panel"><p class="empty-note">Assignments appear here once you are enrolled in a course.</p></div>
<?php else: ?>
  <div class="panel panel--flush"><div class="table-wrap">
    <table class="tbl tbl--cards">
      <thead><tr><th>Assignment</th><th>Due</th><th>Status</th><th class="num">Grade</th></tr></thead>
      <tbody>
        <?php foreach ($all as $a): ?>
          <?php $overdue = $a['state'] === 'todo' && $a['due_at'] && $a['due_at'] < now_sql(); ?>
          <tr>
            <td><a class="strong" href="assignment?id=<?= (int) $a['id'] ?>"><?= esc($a['title']) ?></a><?= (int) $a['is_capstone'] ? ' <span class="chip chip--progress">Capstone</span>' : '' ?><br><span class="small muted"><?= esc($a['course_title']) ?></span></td>
            <td class="small" data-label="Due"><?= $a['due_at'] ? esc(date('D j M', strtotime($a['due_at']))) : 'No deadline' ?><?= $overdue ? '<br><span class="chip chip--alert">Overdue</span>' : '' ?></td>
            <td data-label="Status"><?= status_chip($a['state']) ?></td>
            <td class="num" data-label="Grade"><?= $a['grade'] !== null ? (int) $a['grade'] . '/' . (int) $a['max_points'] : 'Not graded' ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div></div>
<?php endif; ?>
<?php portal_end(); ?>
