<?php
declare(strict_types=1);

require __DIR__ . '/includes/init.php';
$me = require_student();
$certs = db_all('SELECT * FROM certificates WHERE learner_id = ? ORDER BY issued_at DESC', [(int) $me['id']]);

portal_start(['title' => 'Certificates', 'active' => 'certificates', 'me' => $me, 'lead' => 'Issued when you finish every lesson and pass every assignment, including the capstone.']);
?>
<?php if ($certs): ?>
  <div class="panel"><ul class="list">
    <?php foreach ($certs as $c): ?>
      <li><span class="list__main"><strong><?= esc($c['course_title']) ?></strong><span>Issued <?= esc(date('j M Y', strtotime($c['issued_at']))) ?> · <span style="font-family:var(--mono)"><?= esc($c['code']) ?></span></span></span>
        <a class="btn btn--sm" href="certificate?code=<?= urlencode($c['code']) ?>">View</a></li>
    <?php endforeach; ?>
  </ul></div>
<?php else: ?>
  <div class="panel"><p class="empty-note">No certificates yet. Finish a course's Path (every lesson, every assignment and the capstone) and yours appears here, with a code anyone can verify.</p></div>
<?php endif; ?>
<?php portal_end(); ?>
