<?php
declare(strict_types=1);

$BASE = '../';
require __DIR__ . '/../includes/init.php';
$me = require_instructor('../');
$uid = (int) $me['id'];
$courses = teach_courses($uid);
$courseIds = array_map('intval', array_column($courses, 'id'));

if (is_post()) {
    portal_require_post_csrf();
    $action = post_str('action');

    if ($action === 'intake_link') {
        $in = $courseIds ? db_one('SELECT i.*, c.title AS course_title FROM intakes i JOIN courses c ON c.id = i.course_id WHERE i.id = ? AND i.course_id IN (' . in_list($courseIds) . ')',
            array_merge([post_int('intake')], $courseIds)) : null;
        $url = clean_https_url(post_str('meeting_url'));
        $group = clean_whatsapp_group(post_str('whatsapp_url'));
        if (!$in) {
            flash('error', 'That intake could not be found.');
        } elseif ($url === null) {
            flash('error', 'Paste the full meeting link, starting with https://');
        } elseif ($group === null) {
            flash('error', 'Paste the WhatsApp group invite link, for example https://chat.whatsapp.com/AbC123...');
        } else {
            $hadGroup = (string) ($in['whatsapp_url'] ?? '') !== '';
            db_run('UPDATE intakes SET meeting_url = ?, whatsapp_url = ? WHERE id = ?', [$url ?: null, $group ?: null, $in['id']]);
            if ($group && !$hadGroup) {
                notify_course((int) $in['course_id'], (int) $in['id'], 'announcement', 'Your intake has a WhatsApp group', 'Join it from your course page to chat with your instructor and classmates.', 'course.php?id=' . (int) $in['course_id']);
            }
            flash('success', 'Links saved for ' . $in['name'] . '.' . ($url ? ' Studios open on ' . meeting_service($url) . '.' : '') . ($group && !$hadGroup ? ' Learners were told about the WhatsApp group.' : ''));
        }
        redirect('sessions#links');
    }

    if ($action === 'create') {
        $course = teach_course(post_int('course'), $me);
        $intake = post_int('intake') ? db_one('SELECT * FROM intakes WHERE id = ? AND course_id = ?', [post_int('intake'), $course['id']]) : null;
        $when = DateTimeImmutable::createFromFormat('Y-m-d\TH:i', post_str('starts_at'));
        $link = clean_https_url(post_str('join_url'));
        $title = mb_substr(post_str('title'), 0, 200);
        if (!$when || $when < academy_now()) {
            flash('error', 'Choose a start time in the future.');
        } elseif (mb_strlen($title) < 3) {
            flash('error', 'Give the session a title.');
        } elseif ($link === null) {
            flash('error', 'Paste the full meeting link (Google Meet, Zoom, Teams), starting with https://');
        } else {
            db_run('INSERT INTO live_sessions (course_id, intake_id, title, description, starts_at, duration_minutes, provider, join_url, created_by) VALUES (?, ?, ?, ?, ?, ?, "link", ?, ?)',
                [$course['id'], $intake['id'] ?? null, $title, mb_substr(post_str('description'), 0, 2000) ?: null, $when->format('Y-m-d H:i:00'),
                 max(15, min(300, post_int('duration_minutes', 60))), $link ?: null, $uid]);
            $n = notify_course((int) $course['id'], $intake ? (int) $intake['id'] : null, 'session', 'New live session: ' . $title,
                $when->format('D j M, H:i') . ' EAT', 'session.php?id=' . db_last_id());
            $noLink = !$link && $intake && !$intake['meeting_url'];
            flash('success', 'Session scheduled. ' . plural($n, 'learner') . ' notified.' . ($noLink ? ' Add a meeting link for ' . $intake['name'] . ' before it starts.' : ''));
        }
        redirect('sessions');
    }

    $s = db_one('SELECT s.* FROM live_sessions s JOIN courses c ON c.id = s.course_id WHERE s.id = ? AND c.instructor_id = ?', [post_int('session'), $uid]);
    if ($s && $action === 'update') {
        $rec = clean_https_url(post_str('recording_url'));
        $slides = clean_https_url(post_str('slides_url'));
        $join = clean_https_url(post_str('join_url'));
        if ($rec === null || $slides === null || $join === null) {
            flash('error', 'Links must start with https://');
        } else {
            db_run('UPDATE live_sessions SET recording_url = ?, slides_url = ?, join_url = ? WHERE id = ?',
                [$rec ?: null, $slides ?: null, $join ?: null, $s['id']]);
            if ($rec && !$s['recording_url']) {
                notify_course((int) $s['course_id'], $s['intake_id'] ? (int) $s['intake_id'] : null, 'session', 'Recording posted: ' . $s['title'], 'Watch it any time from the session page.', 'session.php?id=' . (int) $s['id']);
            }
            flash('success', 'Session updated.');
        }
        redirect('sessions#s' . (int) $s['id']);
    }
    if ($s && $action === 'cancel') {
        db_run("UPDATE live_sessions SET status = 'cancelled' WHERE id = ?", [$s['id']]);
        notify_course((int) $s['course_id'], $s['intake_id'] ? (int) $s['intake_id'] : null, 'session', 'Session cancelled: ' . $s['title'], session_when($s['starts_at']), 'sessions.php');
        flash('success', 'Session cancelled and learners notified.');
        redirect('sessions');
    }
    redirect('sessions');
}

$sessions = $courseIds ? db_all(
    'SELECT s.*, c.title AS course_title, i.name AS intake_name, i.meeting_url AS intake_link,
            (SELECT COUNT(*) FROM enrolments e WHERE e.course_id = s.course_id AND (s.intake_id IS NULL OR e.intake_id = s.intake_id) AND e.status IN ("active","completed")) AS audience
     FROM live_sessions s JOIN courses c ON c.id = s.course_id LEFT JOIN intakes i ON i.id = s.intake_id
     WHERE s.course_id IN (' . in_list($courseIds) . ') AND s.starts_at BETWEEN ? AND ? AND s.status = "scheduled"
     HAVING audience > 0
     ORDER BY s.starts_at LIMIT 40',
    array_merge($courseIds, [academy_now()->modify('-21 days')->format('Y-m-d H:i:s'), academy_now()->modify('+21 days')->format('Y-m-d H:i:s')])
) : [];
$intakes = $courseIds ? db_all(
    "SELECT i.id, i.name, i.course_id, i.starts_on, i.ends_on, i.meeting_url, i.whatsapp_url, c.title AS course_title,
            (SELECT COUNT(*) FROM enrolments e WHERE e.intake_id = i.id AND e.status IN ('active','completed')) AS learners,
            (SELECT COUNT(*) FROM live_sessions s WHERE s.intake_id = i.id AND s.status = 'scheduled' AND s.starts_at >= ?) AS upcoming
     FROM intakes i JOIN courses c ON c.id = i.course_id
     WHERE i.course_id IN (" . in_list($courseIds) . ") AND i.ends_on >= ? AND i.status = 'scheduled' ORDER BY i.starts_on LIMIT 30",
    array_merge([now_sql()], $courseIds, [today_sql()])
) : [];
// Intakes that matter now come first: learners enrolled, or starting
// within six weeks. Later intakes sit in a collapsed list.
$soonCut = academy_now()->modify('+42 days')->format('Y-m-d');
$soonIntakes = array_values(array_filter($intakes, static fn(array $i): bool => (int) $i['learners'] > 0 || $i['starts_on'] <= $soonCut));
$laterIntakes = array_values(array_filter($intakes, static fn(array $i): bool => !((int) $i['learners'] > 0 || $i['starts_on'] <= $soonCut)));
$needLinks = count(array_filter($intakes, static fn(array $i): bool => !$i['meeting_url'] && (int) $i['learners'] > 0 && (int) $i['upcoming'] > 0));
$linkRow = static function (array $in): void { ?>
        <form method="post" class="mlink"><?= csrf_field() ?><input type="hidden" name="action" value="intake_link"><input type="hidden" name="intake" value="<?= (int) $in['id'] ?>">
          <div class="mlink__name"><strong><?= esc($in['name']) ?>: <?= esc($in['course_title']) ?></strong>
            <span><?= plural((int) $in['learners'], 'learner') ?> · <?= plural((int) $in['upcoming'], 'upcoming studio') ?><?= $in['meeting_url'] ? ' · ' . esc(meeting_service($in['meeting_url'])) : '' ?></span></div>
          <div class="mlink__fields">
            <div class="fld"><label for="ml<?= (int) $in['id'] ?>">Recurring meeting link</label><input id="ml<?= (int) $in['id'] ?>" name="meeting_url" type="url" inputmode="url" placeholder="https://meet.google.com/abc-defg-hij" value="<?= esc((string) $in['meeting_url']) ?>"></div>
            <div class="fld"><label for="wa<?= (int) $in['id'] ?>"><span class="wa-dot" aria-hidden="true"></span>WhatsApp group invite</label><input id="wa<?= (int) $in['id'] ?>" name="whatsapp_url" type="url" inputmode="url" placeholder="https://chat.whatsapp.com/..." value="<?= esc((string) $in['whatsapp_url']) ?>"></div>
          </div>
          <button class="btn btn--sm<?= $in['meeting_url'] ? ' btn--ghost' : '' ?>" type="submit"><?= $in['meeting_url'] || $in['whatsapp_url'] ? 'Update' : 'Save links' ?></button>
        </form>
<?php };

portal_start(['title' => 'Live sessions', 'area' => 'teach', 'active' => 'sessions', 'me' => $me, 'lead' => 'Studios run on your own Google Meet, Zoom or Teams link. Set one recurring link per intake, or a different link for a single session.']);
?>
<section class="panel" id="links">
  <div class="panel__head"><h2>Intake links</h2>
    <?= $needLinks ? '<span class="chip chip--alert">' . plural($needLinks, 'intake') . ' with learners need a link</span>' : ($intakes ? '<span class="chip chip--real">Learners can join</span>' : '') ?></div>
  <p class="small" style="margin-bottom:1rem">Learners see the Join button 10 minutes before each studio and go straight to the meeting link; use a recurring meeting so it stays the same every week. Add the intake's WhatsApp group and enrolled learners get a Join button on their course page.</p>
  <?php if ($intakes): ?>
    <div class="mlinks">
      <?php foreach ($soonIntakes as $in) { $linkRow($in); } ?>
      <?php if (!$soonIntakes): ?><p class="empty-note">No intakes with learners or starting in the next six weeks.</p><?php endif; ?>
    </div>
    <?php if ($laterIntakes): ?>
      <details class="mlinks__later"><summary><?= plural(count($laterIntakes), 'later intake') ?></summary>
        <div class="mlinks"><?php foreach ($laterIntakes as $in) { $linkRow($in); } ?></div></details>
    <?php endif; ?>
  <?php else: ?><p class="empty-note">No current or upcoming intakes. They appear here once a course is published.</p><?php endif; ?>
</section>

<div class="cols">
  <div>
    <?php foreach ($sessions as $s): ?>
      <?php $past = strtotime($s['starts_at']) < academy_now()->getTimestamp(); ?>
      <section class="panel" id="s<?= (int) $s['id'] ?>">
        <div class="panel__head"><h2><?= esc($s['title']) ?></h2><span class="small muted"><?= esc(session_when($s['starts_at'])) ?></span></div>
        <p class="small"><?= esc($s['course_title']) ?> · <?= esc((string) ($s['intake_name'] ?? 'All intakes')) ?> · <?= plural((int) $s['audience'], 'learner') ?> · <?php
          if ($s['join_url']) { echo esc(meeting_service($s['join_url'])) . ' (own link)'; }
          elseif ($s['intake_link']) { echo esc(meeting_service($s['intake_link'])) . ' (intake link)'; }
          elseif ($s['intake_id'] === null) { echo 'Each intake&rsquo;s link'; }
          else { echo '<span class="chip chip--alert">No meeting link</span>'; } ?></p>
        <div class="factions" style="margin-top:.75rem">
          <a class="btn btn--sm<?= $past ? ' btn--quiet' : '' ?>" href="../session?id=<?= (int) $s['id'] ?>"><?= $past ? 'View' : 'Open session' ?></a>
          <?php if (!$past): ?>
            <form method="post" data-confirm="Cancel this session and notify learners?"><?= csrf_field() ?><input type="hidden" name="action" value="cancel"><input type="hidden" name="session" value="<?= (int) $s['id'] ?>"><button class="btn btn--sm btn--quiet" type="submit">Cancel</button></form>
          <?php endif; ?>
        </div>
        <details style="margin-top:.75rem"><summary class="small" style="cursor:pointer;color:var(--maroon);font-weight:600"><?= $past ? 'Attach recording and slides' : 'Links for this session' ?></summary>
          <form method="post" class="fgrid" style="margin-top:.6rem"><?= csrf_field() ?><input type="hidden" name="action" value="update"><input type="hidden" name="session" value="<?= (int) $s['id'] ?>">
            <div class="fld"><label for="rec<?= (int) $s['id'] ?>">Recording link</label><input id="rec<?= (int) $s['id'] ?>" name="recording_url" type="url" placeholder="https://" value="<?= esc((string) $s['recording_url']) ?>"></div>
            <div class="fld"><label for="sl<?= (int) $s['id'] ?>">Slides / code link</label><input id="sl<?= (int) $s['id'] ?>" name="slides_url" type="url" placeholder="https://" value="<?= esc((string) $s['slides_url']) ?>"></div>
            <div class="fld full"><label for="jl<?= (int) $s['id'] ?>">Meeting link for this session only (leave empty to use the intake link)</label><input id="jl<?= (int) $s['id'] ?>" name="join_url" type="url" placeholder="https://zoom.us/j/…" value="<?= esc((string) $s['join_url']) ?>"></div>
            <div class="full"><button class="btn btn--sm" type="submit">Save</button></div></form></details>
      </section>
    <?php endforeach; ?>
    <?php if (!$sessions): ?><div class="panel"><p class="empty-note">No sessions with enrolled learners in this window.</p></div><?php endif; ?>
  </div>

  <form method="post" class="panel" novalidate>
    <?= csrf_field() ?><input type="hidden" name="action" value="create">
    <div class="panel__head"><h2>Schedule an extra session</h2></div>
    <div class="fgrid fgrid--1">
      <div class="fld"><label for="nc">Course</label><select id="nc" name="course"><?php foreach ($courses as $c): ?><option value="<?= (int) $c['id'] ?>"><?= esc($c['title']) ?></option><?php endforeach; ?></select></div>
      <div class="fld"><label for="ni">Intake</label><select id="ni" name="intake"><option value="">All current intakes</option><?php foreach ($intakes as $in): ?><option value="<?= (int) $in['id'] ?>"><?= esc($in['name']) ?>: <?= esc((string) (array_column($courses, 'title', 'id')[$in['course_id']] ?? '')) ?></option><?php endforeach; ?></select></div>
      <div class="fld"><label for="nt">Title</label><input id="nt" name="title" required maxlength="200" placeholder="e.g. Office hours: debugging your schema"></div>
      <div class="fld"><label for="nw">Starts (EAT)</label><input id="nw" name="starts_at" type="datetime-local" required></div>
      <div class="fld"><label for="nd">Minutes</label><input id="nd" name="duration_minutes" type="number" min="15" max="300" value="60"></div>
      <div class="fld"><label for="nj">Meeting link</label><input id="nj" name="join_url" type="url" inputmode="url" placeholder="https://meet.google.com/..." aria-describedby="nj-h"><small id="nj-h">Optional. Leave empty to use the intake's recurring link.</small></div>
      <div class="fld"><label for="nx">Description</label><textarea id="nx" name="description" rows="3" maxlength="2000"></textarea></div>
      <div><button class="btn" type="submit">Schedule and notify</button></div>
    </div>
  </form>
</div>
<?php portal_end(); ?>
