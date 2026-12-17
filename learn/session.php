<?php
declare(strict_types=1);

require __DIR__ . '/includes/init.php';
$me = require_learner();
$uid = (int) $me['id'];

$s = db_one('SELECT * FROM live_sessions WHERE id = ?', [get_int('id')]);
$course = $s ? course_by_id((int) $s['course_id']) : null;
if (!$s || !$course) {
    http_response_code(404);
    flash('error', 'That session could not be found.');
    redirect('sessions');
}
[$allowed, $enrolment, $role] = course_access($me, $course);
// Learners only see sessions for their own intake.
if ($allowed && $role === 'learner' && $s['intake_id'] !== null && (int) $s['intake_id'] !== (int) ($enrolment['intake_id'] ?? 0)) {
    $allowed = false;
}
if (!$allowed) {
    http_response_code(403);
    flash('error', 'That session belongs to a course or intake you are not enrolled in.');
    redirect('sessions');
}

$start = new DateTimeImmutable($s['starts_at']);
$end = $start->modify('+' . (int) $s['duration_minutes'] . ' minutes');
$title = $s['title'] . ': ' . $course['title'];
$open = session_join_open($s);
$over = academy_now() > $end;
$sid = (int) $s['id'];

// ---- Add to calendar (.ics)
if (get_str('ics') === '1') {
    $utc = new DateTimeZone('UTC');
    $fmt = static fn(DateTimeImmutable $d): string => $d->setTimezone($utc)->format('Ymd\THis\Z');
    $escape = static fn(string $v): string => str_replace(["\\", ';', ',', "\r", "\n"], ["\\\\", '\;', '\,', '', '\n'], $v);
    $url = site_url('learn/session.php?id=' . $sid);
    $ics = "BEGIN:VCALENDAR\r\nVERSION:2.0\r\nPRODID:-//Gravensoft Academy//Live studio//EN\r\nCALSCALE:GREGORIAN\r\nMETHOD:PUBLISH\r\n"
        . "BEGIN:VEVENT\r\nUID:session-{$sid}@gravensoft-academy\r\nDTSTAMP:" . $fmt(academy_now()) . "\r\n"
        . 'DTSTART:' . $fmt($start) . "\r\nDTEND:" . $fmt($end) . "\r\n"
        . 'SUMMARY:' . $escape($title) . "\r\nDESCRIPTION:" . $escape('Join from your Academy portal: ' . $url) . "\r\n"
        . 'URL:' . $url . "\r\nLOCATION:" . $escape('Online | Gravensoft Academy') . "\r\n"
        . "BEGIN:VALARM\r\nTRIGGER:-PT15M\r\nACTION:DISPLAY\r\nDESCRIPTION:Studio starts in 15 minutes\r\nEND:VALARM\r\nEND:VEVENT\r\nEND:VCALENDAR\r\n";
    header('Content-Type: text/calendar; charset=UTF-8');
    header('Content-Disposition: attachment; filename="gravensoft-studio-' . $sid . '.ics"');
    echo $ics;
    exit;
}

// The meeting link: the session's own, else its intake's. Sessions for
// all intakes use the learner's own intake link.
$link = session_meeting_url($s, $role === 'learner' && !empty($enrolment['intake_id']) ? (int) $enrolment['intake_id'] : null);
$service = meeting_service($link);
$joinLabel = $service === 'the meeting' ? 'Join the meeting' : 'Join on ' . $service;

// ---- Join: record attendance, then hand off to the meeting. The CSP's
// form-action 'self' also covers redirects after a POST, so the jump to
// the external service happens from a same-origin page (go=1).
if (is_post() && post_str('action') === 'join') {
    portal_require_post_csrf();
    if ($open && $link && $s['status'] !== 'cancelled') {
        $already = db_value("SELECT id FROM activity_log WHERE learner_id = ? AND kind = 'session' AND ref_id = ? LIMIT 1", [$uid, $sid]);
        if (!$already) {
            activity_record($uid, 'session', (int) $course['id'], $sid);
        }
        redirect('session?id=' . $sid . '&go=1');
    }
    redirect('session?id=' . $sid);
}
$handoff = $open && $link && $s['status'] !== 'cancelled' && get_str('go') === '1';

$gcal = 'https://calendar.google.com/calendar/render?' . http_build_query([
    'action' => 'TEMPLATE', 'text' => $title,
    'dates' => $start->setTimezone(new DateTimeZone('UTC'))->format('Ymd\THis\Z') . '/' . $end->setTimezone(new DateTimeZone('UTC'))->format('Ymd\THis\Z'),
    'details' => 'Join from your Gravensoft Academy portal: ' . site_url('learn/session.php?id=' . $sid),
    'location' => 'Online | Gravensoft Academy',
]);

portal_start(['title' => $s['title'], 'active' => 'sessions', 'me' => $me,
    'lead' => $course['title'] . ' · ' . $start->format('l j F, H:i') . ' to ' . $end->format('H:i') . ' EAT',
    'crumbs' => [['label' => 'Live sessions', 'href' => $role === 'instructor' ? 'teach/sessions' : 'sessions'], ['label' => $s['title']]]]);
?>
<?php if ($s['status'] === 'cancelled'): ?>
  <div class="flash flash--error">This session was cancelled.</div>
<?php endif; ?>

<?php if ($handoff): ?>
  <section class="handoff" aria-live="polite">
    <div>
      <p class="handoff__kicker">Attendance recorded</p>
      <h2>Opening <?= esc($service) ?>…</h2>
      <p>If nothing happens in a moment, use the button. Come back to this page afterwards for the recording and slides.</p>
    </div>
    <a class="btn btn--on-ink" href="<?= esc($link) ?>" rel="noopener noreferrer" data-handoff><?= esc($service === 'the meeting' ? 'Open the meeting' : 'Open ' . $service) ?> <?= icon('arrow-up-right') ?></a>
  </section>
<?php endif; ?>

<div class="cols">
  <section class="panel">
    <div class="panel__head"><h2>Session</h2>
      <?= $over ? '<span class="chip chip--neutral">Finished</span>' : ($open ? '<span class="chip chip--real">Open now</span>' : '<span class="chip chip--progress">' . esc(relative_day($s['starts_at'])) . '</span>') ?></div>
    <?php if ($s['description']): ?><p style="white-space:pre-line"><?= esc($s['description']) ?></p><?php endif; ?>

    <div class="factions">
      <?php if ($s['status'] === 'cancelled'): ?>
      <?php elseif ($role === 'instructor'): ?>
        <?php if ($link): ?><a class="btn" href="<?= esc($link) ?>" target="_blank" rel="noopener noreferrer">Start on <?= esc($service === 'the meeting' ? 'your meeting link' : $service) ?> <?= icon('arrow-up-right') ?></a><?php endif; ?>
      <?php elseif ($open && $link): ?>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="join">
          <button class="btn" type="submit"><?= esc($joinLabel) ?> <?= icon('arrow-right') ?></button></form>
      <?php elseif ($open): ?>
        <button class="btn" type="button" disabled>Meeting link coming</button>
      <?php elseif (!$over): ?>
        <button class="btn" type="button" disabled>Join opens 10 minutes before the start</button>
      <?php endif; ?>
      <?php if (!$over && $s['status'] !== 'cancelled'): ?>
        <a class="btn btn--ghost btn--sm" href="session?id=<?= $sid ?>&amp;ics=1">Download .ics</a>
        <a class="tlink small" href="<?= esc($gcal) ?>" target="_blank" rel="noopener">Add to Google Calendar <?= icon('arrow-up-right') ?></a>
      <?php endif; ?>
    </div>
    <?php if ($s['status'] !== 'cancelled' && !$over): ?>
      <?php if ($role === 'instructor'): ?>
        <p class="small muted" style="margin-top:1rem"><?php if ($link): ?>Learners join on <?= esc($service) ?>. You host it from your own account, so open it a few minutes early to let people in.<?php elseif ($s['intake_id'] === null): ?>This session uses each intake's own meeting link.<?php else: ?>No meeting link yet.<?php endif; ?>
          <a class="tlink" href="teach/sessions#s<?= $sid ?>">Manage links</a></p>
      <?php elseif ($open && !$link): ?>
        <p class="small muted" style="margin-top:1rem">Your instructor has not added the meeting link yet. Refresh this page in a minute; the Join button appears as soon as it is in.</p>
      <?php elseif (!$open): ?>
        <p class="small muted" style="margin-top:1rem"><?= $link ? 'You will join on ' . esc($service) . '. ' : 'The meeting link appears here before the start. ' ?>Joining from this page records your attendance.</p>
      <?php endif; ?>
    <?php endif; ?>
  </section>

  <aside class="panel">
    <div class="panel__head"><h2>After the session</h2></div>
    <?php if ($s['recording_url'] || $s['slides_url']): ?>
      <ul class="list">
        <?php if ($s['recording_url']): ?><li><span class="list__main"><a class="tlink" href="<?= esc($s['recording_url']) ?>" target="_blank" rel="noopener nofollow">Watch the recording <?= icon('arrow-up-right') ?></a></span></li><?php endif; ?>
        <?php if ($s['slides_url']): ?><li><span class="list__main"><a class="tlink" href="<?= esc($s['slides_url']) ?>" target="_blank" rel="noopener nofollow">Slides and code <?= icon('arrow-up-right') ?></a></span></li><?php endif; ?>
      </ul>
    <?php else: ?>
      <p class="small">The recording, slides and code are attached here within a day of the session.</p>
    <?php endif; ?>
  </aside>
</div>
<?php portal_end(); ?>
