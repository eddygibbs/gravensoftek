<?php
declare(strict_types=1);

require __DIR__ . '/includes/init.php';
$me = require_learner();
$uid = (int) $me['id'];

$course = course_by_id(get_int('id'));
if (!$course || ($course['status'] !== 'published' && (int) $course['instructor_id'] !== $uid)) {
    http_response_code(404);
    flash('error', 'That course could not be found.');
    redirect('courses');
}
[$allowed, $enrolment, $role] = course_access($me, $course);
if (!$allowed) {
    if ($enrolment && payment_needed($enrolment)) {
        flash('info', 'Complete payment to unlock ' . $course['title'] . '.');
        redirect('checkout?enrolment=' . (int) $enrolment['id']);
    }
    if ($enrolment && $enrolment['status'] === 'awaiting_confirmation') {
        flash('info', 'Your payment for ' . $course['title'] . ' is still being confirmed.');
        redirect('billing');
    }
    redirect('explore_course?slug=' . rawurlencode($course['slug']));
}

$cid = (int) $course['id'];
$path = course_path($cid);
$state = learner_course_state($uid, $cid);
$flat = course_path_flat($path);
$intake = $enrolment && $enrolment['intake_id'] ? db_one('SELECT * FROM intakes WHERE id = ?', [$enrolment['intake_id']]) : null;

// First unfinished stop = "you are here".
$here = null;
foreach ($flat as $it) {
    if (!path_item_done($it, $state) && !($it['type'] === 'assignment' && assignment_state($it, $state) === 'submitted')) {
        $here = $it;
        break;
    }
}
$sessions = $intake ? db_all("SELECT * FROM live_sessions WHERE course_id = ? AND intake_id = ? AND status = 'scheduled' ORDER BY starts_at", [$cid, $intake['id']]) : [];
$nextSession = null;
foreach ($sessions as $s) {
    if (strtotime($s['starts_at']) + (int) $s['duration_minutes'] * 60 >= academy_now()->getTimestamp()) {
        $nextSession = $s;
        break;
    }
}
$announcements = db_all(
    "SELECT * FROM announcements WHERE scope = 'course' AND course_id = ? AND (intake_id IS NULL OR intake_id = ?) AND published_at <= ? ORDER BY published_at DESC LIMIT 3",
    [$cid, $intake['id'] ?? 0, now_sql()]
);
$pct = $enrolment ? (int) $enrolment['progress_pct'] : 0;
$link = static fn(array $it): string => ($it['type'] === 'lesson' ? 'lesson.php?id=' : 'assignment.php?id=') . (int) $it['id'];

portal_start(['title' => $course['title'], 'active' => 'courses', 'me' => $me, 'nohead' => true,
    'crumbs' => [['label' => 'My courses', 'href' => is_instructor($me) ? 'teach/courses' : 'courses'], ['label' => $course['title']]]]);
?>
<header class="cspace__head">
  <?= progress_ring($pct, 72, $pct . '% of the course complete') ?>
  <div>
    <h1><?= esc($course['title']) ?></h1>
    <p>
      <?php if ($role === 'instructor'): ?>Instructor preview · learners see their own progress here
      <?php elseif ($intake): ?><?= esc($intake['name']) ?> · week <?= intake_week($intake, (int) $course['duration_weeks']) ?> of <?= (int) $course['duration_weeks'] ?> · ends <?= esc(date('j M Y', strtotime($intake['ends_on']))) ?>
      <?php endif; ?>
      <?php if ($enrolment && $enrolment['access_type'] === 'subscription' && $enrolment['access_until']): ?> · access until <?= esc(date('j M', strtotime($enrolment['access_until']))) ?><?php endif; ?>
    </p>
  </div>
  <div>
    <?php if ($here): ?><a class="btn" href="<?= esc($link($here)) ?>"><?= $pct > 0 ? 'Continue' : 'Start' ?> <?= icon('arrow-right') ?></a>
    <?php elseif ($enrolment && $enrolment['status'] === 'completed'): ?><a class="btn" href="certificates">Your certificate <?= icon('arrow-right') ?></a><?php endif; ?>
  </div>
</header>

<?php if ($enrolment && $enrolment['access_type'] === 'instalment' && (int) $enrolment['instalments_paid'] < (int) $enrolment['instalments_total']): ?>
  <div class="flash flash--info">Instalment <?= (int) $enrolment['instalments_paid'] + 1 ?> of <?= (int) $enrolment['instalments_total'] ?> is due before your capstone is graded. <a class="tlink" href="checkout?enrolment=<?= (int) $enrolment['id'] ?>">Pay now</a></div>
<?php endif; ?>

<div class="cspace">
  <section class="panel" aria-label="The Path">
    <div class="panel__head"><h2>The Path</h2><span class="small muted"><?= count(array_filter($flat, static fn($it) => path_item_done($it, $state))) ?> of <?= count($flat) ?> stops</span></div>
    <?= path_map($path, $state, ['link' => $link, 'sessions' => $sessions, 'here' => $here ? $here['type'] . ':' . $here['id'] : null]) ?>
  </section>

  <aside class="cspace__aside">
    <?php if ($role === 'learner' && $intake && !empty($intake['whatsapp_url'])): ?>
      <?php $mates = (int) db_value("SELECT COUNT(*) FROM enrolments WHERE intake_id = ? AND status IN ('active','completed') AND learner_id <> ?", [$intake['id'], $uid], 0); ?>
      <section class="wacard" aria-label="Intake WhatsApp group">
        <span class="wacard__icon"><?= icon('whatsapp') ?></span>
        <div class="wacard__body">
          <p class="wacard__kicker"><?= esc($intake['name']) ?></p>
          <h2>Your intake's WhatsApp group</h2>
          <p>Chat with <?= esc(strtok((string) $course['instructor_name'], ' ')) ?><?= $mates ? ' and ' . plural($mates, 'classmate') : '' ?> between studios: questions, reminders and quick help.</p>
        </div>
        <a class="wacard__btn" href="<?= esc($intake['whatsapp_url']) ?>" target="_blank" rel="noopener noreferrer">Join the group <?= icon('arrow-up-right') ?></a>
      </section>
    <?php endif; ?>
    <?php if ($nextSession): ?>
    <section class="panel">
      <div class="panel__head"><h2>Next studio</h2></div>
      <p><strong style="color:var(--ink)"><?= esc($nextSession['title']) ?></strong></p>
      <p class="small" style="margin-top:.3rem"><?= esc(session_when($nextSession['starts_at'])) ?> · <?= (int) $nextSession['duration_minutes'] ?> min</p>
      <div class="factions" style="margin-top:1rem">
        <a class="btn btn--sm<?= session_join_open($nextSession) ? '' : ' btn--ghost' ?>" href="session?id=<?= (int) $nextSession['id'] ?>"><?= session_join_open($nextSession) ? 'Join now' : 'Details' ?></a>
        <a class="tlink small" href="session?id=<?= (int) $nextSession['id'] ?>&amp;ics=1">Add to calendar</a>
      </div>
    </section>
    <?php endif; ?>

    <section class="panel">
      <div class="panel__head"><h2>Instructor</h2></div>
      <div style="display:flex;gap:.8rem;align-items:center">
        <?= avatar(['name' => $course['instructor_name']], 'avatar') ?>
        <div><strong style="color:var(--ink)"><?= esc($course['instructor_name']) ?></strong><br><span class="small muted">Answers questions on each lesson page</span></div>
      </div>
    </section>

    <?php if ($announcements): ?>
    <section class="panel">
      <div class="panel__head"><h2>From your instructor</h2></div>
      <?php foreach ($announcements as $a): ?>
        <article class="ann"><strong><?= esc($a['title']) ?></strong><time datetime="<?= esc($a['published_at']) ?>"><?= esc(time_ago($a['published_at'])) ?></time><p style="white-space:pre-line"><?= esc($a['body']) ?></p></article>
      <?php endforeach; ?>
    </section>
    <?php endif; ?>

    <section class="panel">
      <div class="panel__head"><h2>Key</h2></div>
      <ul class="small" style="display:grid;gap:.5rem">
        <li>● Lesson &nbsp; ◆ Assignment &nbsp; ■ Capstone</li>
        <li><span style="color:var(--acc-amber)">◌</span> Live studio · <span style="color:var(--green)">●</span> done</li>
      </ul>
    </section>
  </aside>
</div>
<?php portal_end(); ?>
