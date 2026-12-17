<?php
declare(strict_types=1);

require __DIR__ . '/includes/init.php';
$me = require_student();
$enrolments = learner_enrolments((int) $me['id']);

portal_start(['title' => 'My courses', 'active' => 'courses', 'me' => $me,
    'actions' => '<a class="btn btn--sm" href="explore">Explore courses</a>']);
?>
<?php if (!$enrolments): ?>
  <div class="panel"><p class="empty-note">You have not enrolled in a course yet. <a href="explore">See what is starting soon</a>.</p></div>
<?php else: ?>
  <div class="panel panel--flush">
    <div class="table-wrap">
      <table class="tbl tbl--cards">
        <thead><tr><th>Course</th><th>Intake</th><th>Status</th><th>Progress</th><th><span class="sr-only">Action</span></th></tr></thead>
        <tbody>
          <?php foreach ($enrolments as $e): ?>
            <?php $access = enrolment_has_access($e); ?>
            <tr>
              <td><strong><?= esc($e['title']) ?></strong><br><span class="small muted"><?= esc($e['instructor_name']) ?> · <?= esc(level_label($e['level'])) ?></span></td>
              <td class="small" data-label="Intake"><?= $e['starts_on'] ? esc(date('j M Y', strtotime($e['starts_on']))) . ' to ' . esc(date('j M Y', strtotime($e['ends_on']))) : 'Self-paced' ?>
                <?php if ($e['access_type'] === 'subscription' && $e['access_until']): ?><br><span class="muted">Access until <?= esc(date('j M Y', strtotime($e['access_until']))) ?></span><?php endif; ?></td>
              <td data-label="Status"><?= status_chip($e['status']) ?></td>
              <td data-label="Progress"><?= $access || $e['status'] === 'completed' ? progress_ring((int) $e['progress_pct'], 40) : '<span class="muted small">Not started</span>' ?></td>
              <td class="num act">
                <?php if ($access): ?>
                  <a class="btn btn--sm" href="course?id=<?= (int) $e['course_id'] ?>">Open</a>
                <?php elseif (payment_needed($e) && $e['status'] !== 'awaiting_confirmation'): ?>
                  <a class="btn btn--sm btn--ghost" href="checkout?enrolment=<?= (int) $e['id'] ?>"><?= $e['status'] === 'expired' ? 'Renew' : 'Pay' ?></a>
                <?php else: ?>
                  <a class="btn btn--sm btn--quiet" href="billing">Billing</a>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>
<?php portal_end(); ?>
