<?php
declare(strict_types=1);

$BASE = '../';
require __DIR__ . '/../includes/init.php';
$me = require_instructor('../');
$uid = (int) $me['id'];

$courses = teach_courses($uid);
$queueCount = teach_queue_count($uid);
$queue = db_all(
    "SELECT s.id, s.attempt, s.submitted_at, a.title, a.is_capstone, c.title AS course_title, l.name, l.avatar_path
     FROM submissions s JOIN assignments a ON a.id = s.assignment_id JOIN courses c ON c.id = s.course_id JOIN learners l ON l.id = s.learner_id
     WHERE c.instructor_id = ? AND s.status = 'submitted' ORDER BY s.submitted_at ASC LIMIT 4",
    [$uid]
);
$sessions = db_all(
    "SELECT s.*, c.title AS course_title, i.name AS intake_name,
            (SELECT COUNT(*) FROM enrolments e WHERE e.course_id = s.course_id AND (s.intake_id IS NULL OR e.intake_id = s.intake_id) AND e.status IN ('active','completed')) AS audience
     FROM live_sessions s JOIN courses c ON c.id = s.course_id LEFT JOIN intakes i ON i.id = s.intake_id
     WHERE c.instructor_id = ? AND s.status = 'scheduled' AND DATE_ADD(s.starts_at, INTERVAL s.duration_minutes MINUTE) >= ?
     HAVING audience > 0 ORDER BY s.starts_at LIMIT 5",
    [$uid, now_sql()]
);
$openCount = (int) db_value('SELECT COUNT(*) FROM discussion_threads t JOIN courses c ON c.id = t.course_id WHERE c.instructor_id = ? AND t.is_answered = 0', [$uid]);
$open = db_all(
    "SELECT t.*, l.title AS lesson_title, u.name, u.avatar_path FROM discussion_threads t JOIN courses c ON c.id = t.course_id JOIN lessons l ON l.id = t.lesson_id JOIN learners u ON u.id = t.learner_id
     WHERE c.instructor_id = ? AND t.is_answered = 0 ORDER BY t.created_at LIMIT 4",
    [$uid]
);

$learners = array_sum(array_map(static fn(array $c): int => (int) $c['learners'], $courses));
$newWeek = array_sum(array_map(static fn(array $c): int => (int) $c['new_week'], $courses));
$avg = $learners ? (int) round(array_sum(array_map(static fn(array $c): float => (float) $c['avg_progress'] * (int) $c['learners'], $courses)) / $learners) : 0;
$live = count(array_filter($courses, static fn(array $c): bool => $c['status'] === 'published'));
$atRisk = 0;
foreach ($courses as $c) {
    if ($c['status'] === 'published' && (int) $c['learners']) {
        foreach (course_roster((int) $c['id'], null, (int) $c['duration_weeks']) as $r) {
            $atRisk += $r['risk'] ? 1 : 0;
        }
    }
}

$waitClass = static function (string $since): string {
    $h = (academy_now()->getTimestamp() - strtotime($since)) / 3600;
    return $h < 24 ? 'wait' : ($h < 72 ? 'wait wait--mid' : 'wait wait--late');
};
$hour = (int) academy_now()->format('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
$next = $sessions[0] ?? null;
$later = array_slice($sessions, 1, 4);

portal_start(['title' => 'Instructor studio', 'area' => 'teach', 'active' => 'studio', 'me' => $me, 'nohead' => true]);
?>
<div class="hello">
  <div>
    <h1><?= esc($greeting) ?>, <?= esc(strtok($me['name'], ' ')) ?>.</h1>
    <p><?= esc(academy_now()->format('l j F')) ?> · <?= plural($live, 'live course') ?> · <?= plural($learners, 'learner') ?></p>
  </div>
  <div class="hello__actions">
    <a class="btn btn--ghost btn--sm" href="sessions">Schedule a session</a>
    <a class="btn btn--sm" href="builder"><?= icon('plus') ?> New course</a>
  </div>
</div>

<?php if ($next): ?>
  <?php $nStart = new DateTimeImmutable($next['starts_at']); $nOpen = session_join_open($next); $link = session_meeting_url($next); ?>
  <section class="lnext" aria-label="Next studio">
    <div class="lnext__when">
      <span class="lnext__day"><?= esc($nStart->format('D')) ?></span>
      <b><?= esc($nStart->format('j')) ?></b>
      <span><?= esc($nStart->format('M')) ?></span>
    </div>
    <div class="lnext__main">
      <p class="lnext__kicker"><?= $nOpen ? 'Live now' : 'Your next studio' ?></p>
      <h2><?= esc($next['title']) ?></h2>
      <p class="lnext__meta"><?= esc($next['course_title']) ?> · <?= esc($nStart->format('H:i')) ?> EAT · <?= plural((int) $next['audience'], 'learner') ?> · <?= $link ? esc(meeting_service($link)) : '<span style="color:#F2C27A">No meeting link yet</span>' ?></p>
      <?php if (!$nOpen): ?><p class="lnext__count" data-countdown="<?= esc($nStart->format(DATE_ATOM)) ?>" aria-live="off">Starts <?= esc(relative_day($next['starts_at'])) ?></p><?php endif; ?>
    </div>
    <div class="lnext__act">
      <?php if ($link && $nOpen): ?>
        <a class="btn" href="<?= esc($link) ?>" target="_blank" rel="noopener noreferrer">Start studio <?= icon('arrow-up-right') ?></a>
      <?php elseif (!$link): ?>
        <a class="btn btn--on-ink" href="sessions#links">Add meeting link <?= icon('arrow-right') ?></a>
      <?php else: ?>
        <a class="btn btn--on-ink" href="../session?id=<?= (int) $next['id'] ?>">Session details <?= icon('arrow-right') ?></a>
      <?php endif; ?>
      <a class="lnext__cal" href="sessions">All sessions</a>
    </div>
  </section>
<?php endif; ?>

<div class="kpis">
  <a class="kpi" href="grading">
    <span class="kpi__top"><span class="kpi__icon"><?= icon('check') ?></span><span class="kpi__go"><?= icon('arrow-up-right') ?></span></span>
    <span class="kpi__value"><?= $queueCount ?></span>
    <span class="kpi__label">To grade</span>
    <span class="kpi__sub"><?= $queue ? 'Oldest waiting <b>' . esc(time_ago($queue[0]['submitted_at'])) . '</b>' : 'The queue is clear' ?></span>
  </a>
  <a class="kpi kpi--amber" href="questions">
    <span class="kpi__top"><span class="kpi__icon"><?= icon('mail') ?></span><span class="kpi__go"><?= icon('arrow-up-right') ?></span></span>
    <span class="kpi__value"><?= $openCount ?></span>
    <span class="kpi__label">Open questions</span>
    <span class="kpi__sub"><?= $open ? 'Oldest asked <b>' . esc(time_ago($open[0]['created_at'])) . '</b>' : 'Every question answered' ?></span>
  </a>
  <a class="kpi kpi--green" href="roster">
    <span class="kpi__top"><span class="kpi__icon"><?= icon('users') ?></span><span class="kpi__go"><?= icon('arrow-up-right') ?></span></span>
    <span class="kpi__value"><?= $learners ?></span>
    <span class="kpi__label">Learners</span>
    <span class="kpi__sub"><?= $newWeek ? '<b>+' . $newWeek . '</b> joined this week' : 'Across ' . plural($live, 'live course') ?></span>
  </a>
  <a class="kpi kpi--ink" href="roster">
    <span class="kpi__top"><span class="kpi__icon"><?= icon('chart') ?></span><span class="kpi__go"><?= icon('arrow-up-right') ?></span></span>
    <span class="kpi__value"><?= $avg ?><small>%</small></span>
    <span class="kpi__label">Average progress</span>
    <span class="kpi__sub"><?= $atRisk ? '<b style="color:#C9475C">' . plural($atRisk, 'learner') . '</b> at risk' : 'Nobody falling behind' ?></span>
  </a>
</div>

<div class="cols">
  <section>
    <div class="shead"><h2>Your courses</h2><a href="courses">All courses</a></div>
    <?php if ($courses): ?>
      <div class="scards scards--two scards--rail">
        <?php foreach (array_slice($courses, 0, 4) as $c): ?>
          <?php $p = (int) $c['avg_progress']; ?>
          <article class="scard">
            <a class="scard__cover" href="builder?id=<?= (int) $c['id'] ?>" tabindex="-1" aria-hidden="true">
              <?= course_cover($c) ?>
              <span class="scard__status scard__status--<?= esc($c['status']) ?>"><i></i><?= esc($c['status'] === 'published' ? 'Live' : ucfirst($c['status'])) ?></span>
              <?php if ((int) $c['to_grade']): ?><span class="scard__flag"><?= (int) $c['to_grade'] ?> to grade</span><?php endif; ?>
            </a>
            <div class="scard__body">
              <div><h3 class="scard__title"><a href="builder?id=<?= (int) $c['id'] ?>"><?= esc($c['title']) ?></a></h3>
                <p class="scard__meta"><?= esc($c['category_name'] ?? 'Uncategorised') ?> · <?= esc(level_label($c['level'])) ?></p></div>
              <div class="scard__nums">
                <div><b><?= (int) $c['learners'] ?></b><span>learners</span></div>
                <div><b><?= (int) $c['lesson_count'] ?></b><span>lessons</span></div>
                <div><b><?= (int) $c['new_week'] ?></b><span>new this week</span></div>
              </div>
              <?php if ((int) $c['learners']): ?>
                <div class="scard__progress"><p><span>Average progress</span><span><?= $p ?>%</span></p><div class="bar"><i style="width:<?= $p ?>%"></i></div></div>
              <?php endif; ?>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <a class="scard scard--new" href="builder"><span class="scard__plus"><?= icon('plus') ?></span><strong>Build your first course</strong><p>The builder walks you through details, The Path, intakes and pricing.</p></a>
    <?php endif; ?>
  </section>

  <div>
    <section class="panel">
      <div class="panel__head"><h2>Grading queue</h2><a href="grading">Open queue</a></div>
      <?php if ($queue): ?>
        <ul class="mini"><?php foreach ($queue as $q): ?>
          <li><?= avatar($q, 'avatar avatar--sm') ?>
            <span class="mini__main"><strong><a href="grade?id=<?= (int) $q['id'] ?>"><?= esc($q['title']) ?></a></strong><span><?= esc($q['name']) ?><?= (int) $q['attempt'] > 1 ? ' · attempt ' . (int) $q['attempt'] : '' ?></span></span>
            <span class="<?= $waitClass($q['submitted_at']) ?>"><?= esc(time_ago($q['submitted_at'])) ?></span></li>
        <?php endforeach; ?></ul>
      <?php else: ?><p class="empty-note">Nothing waiting. Every submission has feedback.</p><?php endif; ?>
    </section>
    <section class="panel">
      <div class="panel__head"><h2>Questions</h2><a href="questions">All</a></div>
      <?php if ($open): ?>
        <ul class="mini"><?php foreach ($open as $t): ?>
          <li><?= avatar($t, 'avatar avatar--sm') ?>
            <span class="mini__main"><strong><a href="../lesson?id=<?= (int) $t['lesson_id'] ?>#thread-<?= (int) $t['id'] ?>"><?= esc($t['title']) ?></a></strong><span><?= esc($t['name']) ?> · <?= esc($t['lesson_title']) ?></span></span>
            <span class="<?= $waitClass($t['created_at']) ?>"><?= esc(time_ago($t['created_at'])) ?></span></li>
        <?php endforeach; ?></ul>
      <?php else: ?><p class="empty-note">Every question has an answer.</p><?php endif; ?>
    </section>
    <?php if ($later): ?>
    <section class="panel">
      <div class="panel__head"><h2>Coming up</h2><a href="sessions">Manage</a></div>
      <ul class="list"><?php foreach ($later as $s): ?>
        <li><span class="list__date"><b><?= esc(date('j', strtotime($s['starts_at']))) ?></b><?= esc(date('M', strtotime($s['starts_at']))) ?></span>
          <span class="list__main"><a href="../session?id=<?= (int) $s['id'] ?>"><strong><?= esc($s['title']) ?></strong></a><span><?= esc(date('D H:i', strtotime($s['starts_at']))) ?> · <?= esc($s['intake_name'] ?? 'All intakes') ?></span></span></li>
      <?php endforeach; ?></ul>
    </section>
    <?php endif; ?>
  </div>
</div>
<?php portal_end(); ?>
