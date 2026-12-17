<?php
declare(strict_types=1);

require __DIR__ . '/includes/init.php';
$me = require_student();
$uid = (int) $me['id'];

$enrolments = learner_enrolments($uid);
$active = array_values(array_filter($enrolments, static fn(array $e): bool => enrolment_has_access($e) && $e['status'] === 'active'));
$waiting = array_values(array_filter($enrolments, static fn(array $e): bool => in_array($e['status'], ['pending_payment', 'awaiting_confirmation', 'rejected'], true)));
$next = up_next($uid);
$sessions = learner_sessions($uid, true, 4);
$due = array_slice(array_values(array_filter(learner_assignments($uid), static fn(array $a): bool => $a['state'] !== 'submitted')), 0, 5);
$announcements = learner_announcements($uid, 3);
$heat = activity_heatmap($uid, 20);
$streak = activity_streak($heat);
$week = lessons_this_week($uid);
$goal = max(1, (int) $me['weekly_goal']);

$hour = (int) academy_now()->format('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');

portal_start(['title' => 'Dashboard', 'active' => 'dashboard', 'me' => $me, 'nohead' => true]);
?>
<div class="hello">
  <div>
    <h1><?= esc($greeting) ?>, <?= esc(strtok($me['name'], ' ')) ?>.</h1>
    <p><?= esc(academy_now()->format('l j F')) ?><?= $active ? ' · ' . plural(count($active), 'active course') : '' ?></p>
  </div>
  <a class="btn btn--ghost btn--sm" href="explore">Explore courses</a>
</div>

<?php foreach ($waiting as $w): ?>
  <div class="flash flash--info">
    <?php if ($w['status'] === 'awaiting_confirmation'): ?>
      <strong><?= esc($w['title']) ?>:</strong> your payment is being confirmed<?= $w['hold_expires_at'] ? ', seat held until ' . esc(date('D j M, H:i', strtotime($w['hold_expires_at']))) : '' ?>.
    <?php elseif ($w['status'] === 'rejected'): ?>
      <strong><?= esc($w['title']) ?>:</strong> the last payment could not be confirmed. <a class="tlink" href="checkout?enrolment=<?= (int) $w['id'] ?>">Resubmit details</a>
    <?php else: ?>
      <strong><?= esc($w['title']) ?>:</strong> payment needed to unlock the course. <a class="tlink" href="checkout?enrolment=<?= (int) $w['id'] ?>">Complete checkout</a>
    <?php endif; ?>
  </div>
<?php endforeach; ?>

<?php if ($next): ?>
  <?php $it = $next['item']; $e = $next['enrolment']; ?>
  <section class="upnext" aria-label="Up next">
    <div class="upnext__cover"><?= course_cover($e) ?></div>
    <div>
      <p class="upnext__eyebrow">Up next · <?= esc($e['course_title']) ?></p>
      <h2><?= esc($it['title']) ?></h2>
      <p class="upnext__meta">
        <?= esc($it['module_title']) ?> ·
        <?= $it['type'] === 'lesson' ? (int) $it['duration_minutes'] . ' min ' . esc($it['kind']) : (!empty($it['is_capstone']) ? 'Capstone project' : 'Assignment') ?>
      </p>
      <a class="btn" href="<?= $it['type'] === 'lesson' ? 'lesson?id=' . (int) $it['id'] : 'assignment?id=' . (int) $it['id'] ?>">
        <?= $it['type'] === 'lesson' ? 'Continue lesson' : 'Open assignment' ?> <?= icon('arrow-right') ?></a>
    </div>
  </section>
<?php elseif (!$enrolments): ?>
  <section class="upnext" aria-label="Get started">
    <div class="upnext__cover" style="background:var(--maroon-wash);display:grid;place-items:center"><?= route_strip([3, 4, 3, 2], 'route') ?></div>
    <div>
      <p class="upnext__eyebrow">Start here</p>
      <h2>Pick your first course.</h2>
      <p class="upnext__meta">Intakes start every few weeks. Choose one with seats left and you will see it here.</p>
      <a class="btn" href="explore">Explore courses <?= icon('arrow-right') ?></a>
    </div>
  </section>
<?php endif; ?>

<div class="stats" aria-label="Momentum">
  <div class="stat"><?= progress_ring(min(100, (int) round($week * 100 / $goal)), 52, $week . ' of ' . $goal . ' lessons this week') ?>
    <div><div class="stat__value"><?= $week ?><span class="muted" style="font-size:1rem">/<?= $goal ?></span></div><div class="stat__label">Lessons this week · <a class="tlink" href="profile#goal" style="font-size:.78rem">goal</a></div></div></div>
  <div class="stat"><div><div class="stat__value"><?= $streak ?></div><div class="stat__label"><?= $streak === 1 ? 'day streak' : 'day streak' ?><?= $streak === 0 ? ' · learn today to start one' : '' ?></div>
    <div class="goal" aria-hidden="true"><?php for ($d = 6; $d >= 0; $d--): $day = academy_now()->modify("-{$d} days")->format('Y-m-d'); ?><span class="<?= isset($heat[$day]) ? 'is-on' : '' ?>"></span><?php endfor; ?></div></div></div>
  <div class="stat"><div><div class="stat__value"><?= count(array_filter($enrolments, static fn($e) => $e['status'] === 'completed')) ?></div><div class="stat__label">Courses completed · <a class="tlink" href="certificates" style="font-size:.78rem">certificates</a></div></div></div>
</div>

<div class="cols">
  <div>
    <section class="panel">
      <div class="panel__head"><h2>My courses</h2><a href="courses">All</a></div>
      <?php if ($active): ?>
        <ul class="course-rows">
          <?php foreach (array_slice($active, 0, 4) as $e): ?>
            <li>
              <?= progress_ring((int) $e['progress_pct'], 46) ?>
              <div><a href="course?id=<?= (int) $e['course_id'] ?>"><strong><?= esc($e['title']) ?></strong></a>
                <span><?= $e['starts_on'] ? 'Week ' . intake_week(['starts_on' => $e['starts_on']], (int) $e['duration_weeks']) . ' of ' . (int) $e['duration_weeks'] . ' · ' : '' ?><?= esc($e['instructor_name']) ?></span></div>
              <a class="btn btn--quiet btn--sm" href="course?id=<?= (int) $e['course_id'] ?>">Open</a>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php else: ?>
        <p class="empty-note">No active courses yet. <a href="explore">Find one that fits</a>.</p>
      <?php endif; ?>
    </section>

    <section class="panel">
      <div class="panel__head"><h2>Work due</h2><a href="assignments">All assignments</a></div>
      <?php if ($due): ?>
        <ul class="list">
          <?php foreach ($due as $a): ?>
            <?php $overdue = $a['due_at'] && $a['due_at'] < now_sql(); ?>
            <li>
              <span class="list__date"><b><?= $a['due_at'] ? esc(date('j', strtotime($a['due_at']))) : '·' ?></b><?= $a['due_at'] ? esc(date('M', strtotime($a['due_at']))) : '' ?></span>
              <span class="list__main"><a href="assignment?id=<?= (int) $a['id'] ?>"><strong><?= esc($a['title']) ?></strong></a>
                <span><?= esc($a['course_title']) ?> · <?= $a['due_at'] ? ($overdue ? 'was due ' : 'due ') . esc(relative_day($a['due_at'])) : 'no due date' ?></span></span>
              <?= $a['state'] === 'revise' ? status_chip('revise') : ($overdue ? '<span class="chip chip--alert">Overdue</span>' : '') ?>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php else: ?>
        <p class="empty-note">Nothing due. Submitted work waiting for a grade shows on the assignments page.</p>
      <?php endif; ?>
    </section>
  </div>

  <div>
    <section class="panel">
      <div class="panel__head"><h2>Live studios</h2><a href="sessions">Schedule</a></div>
      <?php if ($sessions): ?>
        <ul class="list">
          <?php foreach ($sessions as $s): ?>
            <li>
              <span class="list__date"><b><?= esc(date('j', strtotime($s['starts_at']))) ?></b><?= esc(date('M', strtotime($s['starts_at']))) ?></span>
              <span class="list__main"><a href="session?id=<?= (int) $s['id'] ?>"><strong><?= esc($s['title']) ?></strong></a>
                <span><?= esc(date('D H:i', strtotime($s['starts_at']))) ?> · <?= esc($s['course_title']) ?></span></span>
              <?php if (session_join_open($s)): ?><a class="btn btn--sm" href="session?id=<?= (int) $s['id'] ?>">Join</a><?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php else: ?>
        <p class="empty-note">No sessions scheduled for your courses.</p>
      <?php endif; ?>
    </section>

    <section class="panel">
      <div class="panel__head"><h2>Momentum</h2><span class="small muted"><?= array_sum($heat) ?> actions · 20 weeks</span></div>
      <?= heatmap_svg($heat, 20) ?>
    </section>

    <?php if ($announcements): ?>
    <section class="panel">
      <div class="panel__head"><h2>Announcements</h2></div>
      <?php foreach ($announcements as $a): ?>
        <article class="ann">
          <strong><?= esc($a['title']) ?></strong>
          <time datetime="<?= esc($a['published_at']) ?>"><?= esc($a['course_title'] ?: 'Academy') ?> · <?= esc(time_ago($a['published_at'])) ?></time>
          <p><?= esc(excerpt_text($a['body'], 220)) ?></p>
        </article>
      <?php endforeach; ?>
    </section>
    <?php endif; ?>
  </div>
</div>
<?php portal_end(); ?>
