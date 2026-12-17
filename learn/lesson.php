<?php
declare(strict_types=1);

require __DIR__ . '/includes/init.php';
$me = require_learner();
$uid = (int) $me['id'];

$lesson = db_one('SELECT * FROM lessons WHERE id = ?', [get_int('id')]);
$course = $lesson ? course_by_id((int) $lesson['course_id']) : null;
if (!$lesson || !$course) {
    http_response_code(404);
    flash('error', 'That lesson could not be found.');
    redirect('courses');
}
[$allowed, $enrolment, $role] = course_access($me, $course);
if (!$allowed) {
    http_response_code(403);
    flash('error', 'Enrol in ' . $course['title'] . ' to open its lessons.');
    redirect('explore_course?slug=' . rawurlencode($course['slug']));
}
$isTeacher = $role === 'instructor';
$lid = (int) $lesson['id'];
$cid = (int) $course['id'];
$self = 'lesson.php?id=' . $lid;

// ------------------------------------------------------------------ actions
if (is_post()) {
    $ajax = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch';
    if (!csrf_valid($_POST['csrf_token'] ?? null)) {
        if ($ajax) {
            http_response_code(403);
            header('Content-Type: application/json');
            exit('{"ok":false}');
        }
        portal_require_post_csrf();
    }
    $action = post_str('action');

    if ($action === 'notes') {
        $notes = mb_substr((string) ($_POST['notes'] ?? ''), 0, 20000);
        db_run(
            'INSERT INTO lesson_progress (learner_id, lesson_id, course_id, notes, last_viewed_at) VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE notes = ?, last_viewed_at = ?',
            [$uid, $lid, $cid, $notes, now_sql(), $notes, now_sql()]
        );
        if ($ajax) {
            header('Content-Type: application/json');
            exit('{"ok":true}');
        }
        flash('success', 'Notes saved.');
        redirect($self . '#notes');
    }

    if (($action === 'complete' || $action === 'incomplete') && !$isTeacher) {
        lesson_set_complete($uid, $lesson, $action === 'complete');
        if ($action === 'complete' && post_str('then') !== '') {
            redirect(safe_redirect_target(post_str('then'), $self));
        }
        redirect($self);
    }

    if ($action === 'ask') {
        $title = trim(mb_substr(post_str('title'), 0, 200));
        $body = trim(mb_substr(post_str('body'), 0, 5000));
        if (mb_strlen($title) < 5 || mb_strlen($body) < 10) {
            flash('error', 'Give your question a short title and a little detail.');
        } elseif (!rate_limit_hit('ask:' . $uid, 20, 3600)) {
            flash('error', 'You have asked a lot of questions in the last hour. Please wait a little.');
        } else {
            db_run('INSERT INTO discussion_threads (course_id, lesson_id, learner_id, title, body, last_activity_at, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)',
                [$cid, $lid, $uid, $title, $body, now_sql(), now_sql()]);
            $tid = db_last_id();
            activity_record($uid, 'question', $cid, $tid);
            if (!$isTeacher) {
                notify((int) $course['instructor_id'], 'question', 'New question: ' . $title, $me['name'] . ' asked on "' . $lesson['title'] . '".', 'lesson.php?id=' . $lid);
            }
            flash('success', 'Question posted. Your instructor has been notified.');
        }
        redirect($self . '#qa');
    }

    if ($action === 'reply') {
        $thread = db_one('SELECT * FROM discussion_threads WHERE id = ? AND lesson_id = ?', [post_int('thread'), $lid]);
        $body = trim(mb_substr(post_str('body'), 0, 5000));
        if ($thread && mb_strlen($body) >= 2 && rate_limit_hit('reply:' . $uid, 60, 3600)) {
            db_run('INSERT INTO discussion_replies (thread_id, learner_id, body, is_instructor, is_pinned, created_at) VALUES (?, ?, ?, ?, ?, ?)',
                [$thread['id'], $uid, $body, $isTeacher ? 1 : 0, $isTeacher && isset($_POST['pin']) ? 1 : 0, now_sql()]);
            db_run('UPDATE discussion_threads SET reply_count = reply_count + 1, last_activity_at = ?, is_answered = GREATEST(is_answered, ?) WHERE id = ?',
                [now_sql(), $isTeacher ? 1 : 0, $thread['id']]);
            activity_record($uid, 'reply', $cid, (int) $thread['id']);
            if ((int) $thread['learner_id'] !== $uid) {
                notify((int) $thread['learner_id'], 'answer', ($isTeacher ? 'Your instructor' : $me['name']) . ' replied to your question',
                    '"' . excerpt_text($thread['title'], 80) . '"', 'lesson.php?id=' . $lid);
            }
        }
        redirect($self . '#thread-' . (int) ($thread['id'] ?? 0));
    }

    if ($action === 'pin' && $isTeacher) {
        $reply = db_one('SELECT r.* FROM discussion_replies r JOIN discussion_threads t ON t.id = r.thread_id WHERE r.id = ? AND t.lesson_id = ?', [post_int('reply'), $lid]);
        if ($reply) {
            db_run('UPDATE discussion_replies SET is_pinned = 0 WHERE thread_id = ?', [$reply['thread_id']]);
            db_run('UPDATE discussion_replies SET is_pinned = 1 WHERE id = ?', [$reply['id']]);
            db_run('UPDATE discussion_threads SET is_answered = 1 WHERE id = ?', [$reply['thread_id']]);
        }
        redirect($self . '#qa');
    }
    redirect($self);
}

// ------------------------------------------------------------------ view
lesson_touch($uid, $lesson);
$path = course_path($cid);
$flat = course_path_flat($path);
$state = learner_course_state($uid, $cid);
$pos = 0;
foreach ($flat as $i => $it) {
    if ($it['type'] === 'lesson' && (int) $it['id'] === $lid) {
        $pos = $i;
    }
}
$prev = $flat[$pos - 1] ?? null;
$next = $flat[$pos + 1] ?? null;
$href = static fn(?array $it): ?string => $it ? (($it['type'] === 'lesson' ? 'lesson.php?id=' : 'assignment.php?id=') . (int) $it['id']) : null;
$done = isset($state['lessons'][$lid]);
$notes = (string) db_value('SELECT notes FROM lesson_progress WHERE learner_id = ? AND lesson_id = ?', [$uid, $lid], '');
$resources = db_all('SELECT * FROM resources WHERE lesson_id = ? ORDER BY position, id', [$lid]);
$module = db_one('SELECT title, position FROM modules WHERE id = ?', [$lesson['module_id']]);

$threads = db_all(
    'SELECT t.*, l.name, l.avatar_path FROM discussion_threads t JOIN learners l ON l.id = t.learner_id
     WHERE t.lesson_id = ? ORDER BY t.is_answered ASC, t.last_activity_at DESC LIMIT 30',
    [$lid]
);
$replies = [];
if ($threads) {
    $ids = array_map('intval', array_column($threads, 'id'));
    foreach (db_all('SELECT r.*, l.name, l.avatar_path FROM discussion_replies r JOIN learners l ON l.id = r.learner_id
                     WHERE r.thread_id IN (' . in_list($ids) . ') ORDER BY r.is_pinned DESC, r.created_at ASC', $ids) as $r) {
        $replies[(int) $r['thread_id']][] = $r;
    }
}

portal_start(['title' => $lesson['title'], 'active' => 'courses', 'me' => $me, 'nohead' => true, 'wide' => true,
    'crumbs' => [['label' => $course['title'], 'href' => 'course?id=' . $cid], ['label' => $module['title'] ?? 'Lesson']]]);
?>
<button class="btn btn--sm btn--quiet focus-exit" type="button" data-focus-toggle aria-pressed="false">Exit focus <kbd>Esc</kbd></button>

<div class="player-wrap">
  <article class="lesson">
    <p class="lesson__kicker">Module <?= (int) ($module['position'] ?? 1) ?> · <?= esc(['video' => 'Video lesson', 'reading' => 'Reading', 'lab' => 'Lab'][$lesson['kind']]) ?> · <?= (int) $lesson['duration_minutes'] ?> min</p>
    <h1 class="lesson__title"><?= esc($lesson['title']) ?></h1>
    <?= video_embed($lesson) ?>
    <div class="prose"><?= safe_html($lesson['body']) ?></div>

    <div class="lesson__bar">
      <?php if ($isTeacher): ?>
        <span class="chip chip--neutral">Instructor preview</span>
      <?php elseif ($done): ?>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="incomplete">
          <button class="btn btn--quiet btn--sm" type="submit"><?= icon('check') ?> Completed · undo</button></form>
      <?php else: ?>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="complete">
          <?php if ($next): ?><input type="hidden" name="then" value="<?= esc($href($next)) ?>"><?php endif; ?>
          <button class="btn" type="submit"><?= icon('check') ?> Mark complete<?= $next ? ' and continue' : '' ?></button></form>
      <?php endif; ?>
      <div class="lesson__nav">
        <?php if ($prev): ?><a class="btn btn--ghost btn--sm" href="<?= esc($href($prev)) ?>" data-prev rel="prev"><?= icon('arrow-left') ?> Previous</a><?php endif; ?>
        <?php if ($next): ?><a class="btn btn--ghost btn--sm" href="<?= esc($href($next)) ?>" data-next rel="next">Next <?= icon('arrow-right') ?></a><?php endif; ?>
      </div>
    </div>

    <!-- Q&A -->
    <section id="qa" style="margin-top:3rem">
      <div class="panel__head"><h2 style="font-size:1.25rem">Questions on this lesson</h2><span class="small muted"><?= plural(count($threads), 'thread') ?></span></div>
      <?php foreach ($threads as $t): ?>
        <article class="thread" id="thread-<?= (int) $t['id'] ?>">
          <div class="thread__q">
            <?= avatar($t, 'avatar avatar--sm') ?>
            <div>
              <strong><?= esc($t['title']) ?></strong> <?= (int) $t['is_answered'] ? '<span class="chip chip--real">Answered</span>' : '' ?>
              <p style="white-space:pre-line"><?= esc($t['body']) ?></p>
              <p class="thread__meta"><?= esc($t['name']) ?> · <?= esc(time_ago($t['created_at'])) ?></p>
            </div>
          </div>
          <?php foreach ($replies[(int) $t['id']] ?? [] as $r): ?>
            <div class="reply<?= (int) $r['is_pinned'] ? ' reply--pinned' : '' ?>">
              <div class="reply__by"><?= avatar($r, 'avatar avatar--sm') ?><?= esc($r['name']) ?><?= (int) $r['is_instructor'] ? ' · Instructor' : '' ?><?= (int) $r['is_pinned'] ? ' · Pinned answer' : '' ?>
                <span class="muted" style="font-weight:400;margin-left:auto"><?= esc(time_ago($r['created_at'])) ?></span></div>
              <p><?= esc($r['body']) ?></p>
              <?php if ($isTeacher && !(int) $r['is_pinned']): ?>
                <form method="post" style="margin-top:.4rem"><?= csrf_field() ?><input type="hidden" name="action" value="pin"><input type="hidden" name="reply" value="<?= (int) $r['id'] ?>"><button class="linkbtn" type="submit">Pin as answer</button></form>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
          <details style="margin:.75rem 0 0 2.9rem">
            <summary class="small" style="cursor:pointer;color:var(--maroon);font-weight:600">Reply</summary>
            <form method="post" class="fgrid fgrid--1" style="margin-top:.6rem">
              <?= csrf_field() ?><input type="hidden" name="action" value="reply"><input type="hidden" name="thread" value="<?= (int) $t['id'] ?>">
              <label class="sr-only" for="r<?= (int) $t['id'] ?>">Your reply</label>
              <textarea id="r<?= (int) $t['id'] ?>" name="body" rows="3" required maxlength="5000"></textarea>
              <div class="factions" style="margin-top:0">
                <button class="btn btn--sm" type="submit">Post reply</button>
                <?php if ($isTeacher): ?><label class="check small"><input type="checkbox" name="pin" value="1" checked> Pin as the answer</label><?php endif; ?>
              </div>
            </form>
          </details>
        </article>
      <?php endforeach; ?>

      <details class="panel" style="margin-top:1.25rem"<?= $threads ? '' : ' open' ?>>
        <summary style="cursor:pointer;font-weight:600;color:var(--ink)">Ask a question</summary>
        <form method="post" class="fgrid fgrid--1" style="margin-top:1rem">
          <?= csrf_field() ?><input type="hidden" name="action" value="ask">
          <div class="fld"><label for="qt">Question in one line</label><input id="qt" name="title" required maxlength="200"></div>
          <div class="fld"><label for="qb">Details</label><textarea id="qb" name="body" rows="4" required maxlength="5000" placeholder="What did you try, and what happened?"></textarea></div>
          <div><button class="btn btn--sm" type="submit">Post question</button></div>
        </form>
      </details>
    </section>
  </article>

  <aside class="lesson__side" aria-label="Lesson tools">
    <div class="panel">
      <div class="factions" style="margin:0;justify-content:space-between">
        <button class="btn btn--quiet btn--sm" type="button" data-focus-toggle aria-pressed="false">Focus mode</button>
        <span class="keys"><kbd>←</kbd><kbd>→</kbd> move · <kbd>F</kbd> focus</span>
      </div>
    </div>

    <form class="panel notesbox" id="notes" method="post" action="<?= esc($self) ?>" data-autosave>
      <?= csrf_field() ?><input type="hidden" name="action" value="notes">
      <div class="panel__head" style="margin-bottom:.6rem"><h2><label for="notes-area">My notes</label></h2><span class="notesbox__state" data-save-state aria-live="polite"></span></div>
      <textarea id="notes-area" name="notes" placeholder="Private to you. Saved automatically."><?= esc($notes) ?></textarea>
      <noscript><button class="btn btn--sm" type="submit" style="margin-top:.6rem">Save notes</button></noscript>
    </form>

    <?php if ($resources): ?>
    <div class="panel resources">
      <div class="panel__head" style="margin-bottom:.4rem"><h2>Downloads</h2></div>
      <?php foreach ($resources as $r): ?>
        <?php if ($r['kind'] === 'file'): ?>
          <a href="download?resource=<?= (int) $r['id'] ?>"><?= icon('arrow-down') ?><?= esc($r['title']) ?> <span class="muted small"><?= $r['file_size'] ? esc(human_bytes((int) $r['file_size'])) : '' ?></span></a>
        <?php else: ?>
          <a href="<?= esc($r['url']) ?>" rel="noopener nofollow" target="_blank"><?= icon('arrow-up-right') ?><?= esc($r['title']) ?></a>
        <?php endif; ?>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <nav class="panel mini-path" aria-label="Course outline">
      <?php foreach ($path as $mi => $p): ?>
        <h3>Module <?= $mi + 1 ?></h3>
        <?php foreach ($p['items'] as $it): ?>
          <?php $isCur = $it['type'] === 'lesson' && (int) $it['id'] === $lid; ?>
          <a href="<?= esc($href($it)) ?>" class="<?= path_item_done($it, $state) ? 'is-done' : '' ?><?= $it['type'] === 'assignment' ? ' is-task' : '' ?>"<?= $isCur ? ' aria-current="page"' : '' ?>><i></i><span><?= esc($it['title']) ?></span></a>
        <?php endforeach; ?>
      <?php endforeach; ?>
    </nav>
  </aside>
</div>
<?php portal_end(); ?>
