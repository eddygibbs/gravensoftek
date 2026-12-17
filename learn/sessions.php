<?php
declare(strict_types=1);

require __DIR__ . '/includes/init.php';
$me = require_student();
$upcoming = learner_sessions((int) $me['id'], true, 30);
$past = learner_sessions((int) $me['id'], false, 20);

$next = $upcoming[0] ?? null;
array_shift($upcoming);

portal_start(['title' => 'Live sessions', 'active' => 'sessions', 'me' => $me, 'lead' => 'A live studio with your instructor every week on Google Meet or Zoom, and every session is recorded.']);
?>
<?php if ($next): ?>
  <?php $nStart = new DateTimeImmutable($next['starts_at']); $nOpen = session_join_open($next); ?>
  <section class="lnext">
    <div class="lnext__when">
      <span class="lnext__day"><?= esc($nStart->format('D')) ?></span>
      <b><?= esc($nStart->format('j')) ?></b>
      <span><?= esc($nStart->format('M')) ?></span>
    </div>
    <div class="lnext__main">
      <p class="lnext__kicker"><?= $nOpen ? 'Open now' : 'Your next studio' ?></p>
      <h2><?= esc($next['title']) ?></h2>
      <p class="lnext__meta"><?= esc($next['course_title']) ?> · <?= esc($nStart->format('H:i')) ?> EAT · <?= (int) $next['duration_minutes'] ?> minutes · <?= esc(($svc = meeting_service(session_meeting_url($next, isset($next['learner_intake']) ? (int) $next['learner_intake'] : null))) === 'the meeting' ? 'meeting link from your instructor' : 'on ' . $svc) ?></p>
      <?php if (!$nOpen): ?>
        <p class="lnext__count" data-countdown="<?= esc($nStart->format(DATE_ATOM)) ?>" aria-live="off">Starts <?= esc(relative_day($next['starts_at'])) ?></p>
      <?php endif; ?>
    </div>
    <div class="lnext__act">
      <?php if ($nOpen): ?>
        <a class="btn" href="session?id=<?= (int) $next['id'] ?>">Join now <?= icon('arrow-right') ?></a>
      <?php else: ?>
        <a class="btn btn--on-ink" href="session?id=<?= (int) $next['id'] ?>">Session details <?= icon('arrow-right') ?></a>
        <a class="lnext__cal" href="session?id=<?= (int) $next['id'] ?>&amp;ics=1">Add to calendar</a>
      <?php endif; ?>
    </div>
  </section>
<?php endif; ?>

<ol class="lhow" aria-label="How live studios work">
  <li><b>Scheduled for your intake</b><span>Each course has one studio a week. Your dates appear here as soon as you enrol.</span></li>
  <li><b>Reminders</b><span>Add it to your calendar; you also get a notification the day before.</span></li>
  <li><b>Join 10 minutes early</b><span>The Join button opens 10 minutes before the start and takes you straight into the meeting.</span></li>
  <li><b>Recording and slides</b><span>Posted on the session page within a day, if you missed it or want to rewatch.</span></li>
</ol>

<div class="cols">
  <section class="panel">
    <div class="panel__head"><h2>Later this course</h2></div>
    <?php if ($upcoming): ?>
      <ul class="list">
        <?php foreach ($upcoming as $s): ?>
          <li>
            <span class="list__date"><b><?= esc(date('j', strtotime($s['starts_at']))) ?></b><?= esc(date('M', strtotime($s['starts_at']))) ?></span>
            <span class="list__main"><a href="session?id=<?= (int) $s['id'] ?>"><strong><?= esc($s['title']) ?></strong></a>
              <span><?= esc(date('D H:i', strtotime($s['starts_at']))) ?> · <?= (int) $s['duration_minutes'] ?> min · <?= esc($s['course_title']) ?></span></span>
            <?php if (session_join_open($s)): ?><a class="btn btn--sm" href="session?id=<?= (int) $s['id'] ?>">Join</a>
            <?php else: ?><a class="btn btn--sm btn--quiet" href="session?id=<?= (int) $s['id'] ?>&amp;ics=1" aria-label="Add <?= esc($s['title']) ?> to calendar">Add to calendar</a><?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php else: ?><p class="empty-note"><?= $next ? 'Nothing else scheduled yet.' : 'No upcoming sessions. Studios appear here once you are enrolled in an intake.' ?></p><?php endif; ?>
  </section>
  <section class="panel">
    <div class="panel__head"><h2>Recordings</h2></div>
    <?php if ($past): ?>
      <ul class="list">
        <?php foreach ($past as $s): ?>
          <li><span class="list__main"><a href="session?id=<?= (int) $s['id'] ?>"><strong><?= esc($s['title']) ?></strong></a>
            <span><?= esc(date('j M', strtotime($s['starts_at']))) ?> · <?= $s['recording_url'] ? 'Recording available' : (strtotime($s['starts_at']) > academy_now()->modify('-3 days')->getTimestamp() ? 'Recording to follow' : 'No recording posted') ?></span></span></li>
        <?php endforeach; ?>
      </ul>
    <?php else: ?><p class="empty-note">Past sessions and their recordings appear here.</p><?php endif; ?>
  </section>
</div>
<?php portal_end(); ?>
