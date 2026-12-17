<?php
declare(strict_types=1);

require __DIR__ . '/includes/init.php';
$me = require_student();
$uid = (int) $me['id'];

$a = db_one('SELECT * FROM assignments WHERE id = ?', [get_int('id')]);
$course = $a ? course_by_id((int) $a['course_id']) : null;
if (!$a || !$course) {
    http_response_code(404);
    flash('error', 'That assignment could not be found.');
    redirect('assignments');
}
[$allowed, $enrolment, $role] = course_access($me, $course);
if (!$allowed) {
    http_response_code(403);
    flash('error', 'Enrol in ' . $course['title'] . ' to open its assignments.');
    redirect('explore_course?slug=' . rawurlencode($course['slug']));
}
$aid = (int) $a['id'];
$cid = (int) $course['id'];
$self = 'assignment.php?id=' . $aid;
$types = array_filter(explode(',', (string) $a['submission_types']));
$attempts = db_all('SELECT * FROM submissions WHERE assignment_id = ? AND learner_id = ? ORDER BY attempt DESC', [$aid, $uid]);
$latest = $attempts[0] ?? null;
$canSubmit = $role === 'learner' && (!$latest || $latest['status'] === 'revise');
$errors = [];

if (is_post()) {
    portal_require_post_csrf();
    $action = post_str('action');

    if ($action === 'submit' && $canSubmit) {
        $body = in_array('text', $types, true) ? trim(mb_substr((string) ($_POST['body'] ?? ''), 0, 50000)) : '';
        $link = in_array('link', $types, true) ? trim(mb_substr(post_str('link_url'), 0, 500)) : '';
        if ($link !== '' && (!filter_var($link, FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $link))) {
            $errors['link_url'] = 'Enter a full link starting with https://';
        }
        $file = ['key' => null, 'name' => null, 'error' => null];
        if (in_array('file', $types, true)) {
            $file = storage_put_upload('file', 'submission');
            if ($file['error']) {
                $errors['file'] = $file['error'];
            }
        }
        if (!$errors && $body === '' && $link === '' && !$file['key']) {
            $errors['body'] = 'Add your work: a write-up, a link or a file.';
        }
        if (!$errors && !rate_limit_hit('submit:' . $uid, 30, 3600)) {
            $errors['body'] = 'Too many submissions in the last hour. Please wait a little.';
        }
        if (!$errors) {
            $attempt = $latest ? (int) $latest['attempt'] + 1 : 1;
            db_run(
                'INSERT INTO submissions (assignment_id, learner_id, course_id, attempt, body, link_url, file_key, file_name, status, submitted_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, "submitted", ?)',
                [$aid, $uid, $cid, $attempt, $body ?: null, $link ?: null, $file['key'], $file['name'], now_sql()]
            );
            activity_record($uid, 'submission', $cid, $aid);
            notify((int) $course['instructor_id'], 'submission', 'New submission: ' . $a['title'],
                $me['name'] . ($attempt > 1 ? ' resubmitted (attempt ' . $attempt . ').' : ' submitted their work.'), 'teach/grade.php?id=' . db_last_id());
            flash('success', 'Submitted. You will be notified when it has been reviewed.');
            redirect($self);
        } elseif ($file['key']) {
            storage_delete($file['key']); // do not keep files from a rejected form
        }
    }

    if ($action === 'showcase' && $latest && $latest['status'] === 'graded' && (int) $a['is_capstone'] === 1
        && (int) $latest['grade'] >= (int) $a['pass_points']) {
        $title = trim(mb_substr(post_str('title'), 0, 200));
        $summary = trim(mb_substr(post_str('summary'), 0, 1500));
        $link = trim(mb_substr(post_str('link_url'), 0, 500));
        if (mb_strlen($title) < 4 || mb_strlen($summary) < 30) {
            flash('error', 'Give the project a title and a short description (30 characters or more).');
        } elseif ($link !== '' && (!filter_var($link, FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $link))) {
            flash('error', 'The project link must start with https://');
        } else {
            [$img, $imgErr] = handle_image_upload('image', 'showcase');
            if ($imgErr) {
                flash('error', $imgErr);
            } else {
                db_run(
                    'INSERT INTO showcase_items (learner_id, course_id, submission_id, title, summary, link_url, image_path, status)
                     VALUES (?, ?, ?, ?, ?, ?, ?, "pending")
                     ON DUPLICATE KEY UPDATE title = VALUES(title), summary = VALUES(summary), link_url = VALUES(link_url),
                        image_path = COALESCE(VALUES(image_path), image_path), status = "pending"',
                    [$uid, $cid, $latest['id'], $title, $summary, $link ?: null, $img]
                );
                notify((int) $course['instructor_id'], 'showcase', 'Showcase request: ' . $title, $me['name'] . ' asked to publish their capstone.', 'teach/grading.php?tab=showcase');
                flash('success', 'Sent for approval. It appears in the Showcase once your instructor approves it.');
            }
        }
        redirect($self . '#showcase');
    }
    redirect($self);
}

$intake = $enrolment && $enrolment['intake_id'] ? db_one('SELECT * FROM intakes WHERE id = ?', [$enrolment['intake_id']]) : null;
$due = assignment_due($a, $intake);
$rubric = rubric_rows($a['rubric']);
$show = $latest ? db_one('SELECT * FROM showcase_items WHERE submission_id = ?', [$latest['id']]) : null;
$module = db_one('SELECT title FROM modules WHERE id = ?', [$a['module_id']]);

portal_start(['title' => $a['title'], 'active' => 'assignments', 'me' => $me,
    'lead' => $course['title'] . ' · ' . ($module['title'] ?? ''),
    'crumbs' => [['label' => $course['title'], 'href' => 'course?id=' . $cid], ['label' => (int) $a['is_capstone'] ? 'Capstone' : 'Assignment']]]);
?>
<div class="cols">
  <div>
    <section class="panel">
      <div class="panel__head"><h2>Brief</h2><?= $latest ? status_chip($latest['status']) : status_chip('todo') ?></div>
      <div class="prose"><?= safe_html($a['brief']) ?></div>
      <p class="small muted" style="margin-top:1.25rem">
        <?= $due ? 'Due ' . esc(date('D j M Y', strtotime($due))) . ' (' . esc(relative_day($due)) . ')' : 'No due date' ?> ·
        <?= (int) $a['max_points'] ?> points, <?= (int) $a['pass_points'] ?> to pass · Submit as: <?= esc(implode(', ', array_map(static fn($t) => ['text' => 'write-up', 'link' => 'link', 'file' => 'file'][$t] ?? $t, $types))) ?>
      </p>
    </section>

    <?php foreach ($attempts as $s): ?>
      <section class="panel">
        <div class="panel__head"><h2>Attempt <?= (int) $s['attempt'] ?></h2><span class="small muted">Submitted <?= esc(date('j M Y, H:i', strtotime($s['submitted_at']))) ?></span></div>
        <?php if ($s['body']): ?><div class="prose" style="white-space:pre-line;font-size:.95rem"><?= esc($s['body']) ?></div><?php endif; ?>
        <?php if ($s['link_url']): ?><p style="margin-top:.75rem"><a class="tlink" href="<?= esc($s['link_url']) ?>" rel="noopener nofollow" target="_blank"><?= esc($s['link_url']) ?> <?= icon('arrow-up-right') ?></a></p><?php endif; ?>
        <?php if ($s['file_key']): ?><p style="margin-top:.75rem"><a class="tlink" href="download?submission=<?= (int) $s['id'] ?>"><?= icon('arrow-down') ?> <?= esc($s['file_name']) ?></a></p><?php endif; ?>
        <?php if ($s['status'] !== 'submitted'): ?>
          <div class="reply reply--pinned" style="margin-left:0;margin-top:1.25rem">
            <div class="reply__by"><?= avatar(['name' => $course['instructor_name']], 'avatar avatar--sm') ?><?= esc($course['instructor_name']) ?> ·
              <?= $s['status'] === 'graded' ? 'Grade ' . (int) $s['grade'] . '/' . (int) $a['max_points'] : 'Asked for a revision' ?></div>
            <p><?= esc((string) $s['feedback']) ?></p>
            <?php $scores = json_decode((string) $s['rubric_scores'], true); if (is_array($scores) && $rubric): ?>
              <table class="tbl" style="margin-top:.75rem"><tbody>
                <?php foreach ($rubric as $i => $r): ?><tr><td><?= esc($r['criterion']) ?></td><td class="num"><?= (int) ($scores[$i] ?? 0) ?> / <?= (int) $r['points'] ?></td></tr><?php endforeach; ?>
              </tbody></table>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </section>
    <?php endforeach; ?>

    <?php if ($canSubmit): ?>
      <section class="panel" id="submit">
        <div class="panel__head"><h2><?= $latest ? 'Resubmit' : 'Submit your work' ?></h2></div>
        <form method="post" enctype="multipart/form-data" class="fgrid fgrid--1" novalidate>
          <?= csrf_field() ?><input type="hidden" name="action" value="submit">
          <?php if (in_array('text', $types, true)): ?>
            <div class="fld"><label for="body">Write-up</label><textarea id="body" name="body" rows="8" maxlength="50000" placeholder="What you built, how, and anything you would do differently."><?= esc(post_str('body')) ?></textarea><?= field_error($errors, 'body') ?></div>
          <?php else: ?><?= field_error($errors, 'body') ?><?php endif; ?>
          <?php if (in_array('link', $types, true)): ?>
            <div class="fld"><label for="link_url">Link (repository, live site, video)</label><input id="link_url" name="link_url" type="url" placeholder="https://" value="<?= esc(post_str('link_url')) ?>"><?= field_error($errors, 'link_url') ?></div>
          <?php endif; ?>
          <?php if (in_array('file', $types, true)): ?>
            <div class="fld"><label for="file">File</label><input id="file" name="file" type="file" accept=".pdf,.zip,.png,.jpg,.jpeg,.webp,.txt"><small>PDF, ZIP, image or text, up to 15 MB.</small><?= field_error($errors, 'file') ?></div>
          <?php endif; ?>
          <div><button class="btn" type="submit"><?= $latest ? 'Resubmit' : 'Submit' ?> <?= icon('arrow-right') ?></button></div>
        </form>
      </section>
    <?php endif; ?>

    <?php if ((int) $a['is_capstone'] === 1 && $latest && $latest['status'] === 'graded' && (int) $latest['grade'] >= (int) $a['pass_points']): ?>
      <section class="panel" id="showcase">
        <div class="panel__head"><h2>Publish to the Showcase</h2><?= $show ? status_chip($show['status']) : '' ?></div>
        <p class="small" style="margin-bottom:1rem">Your capstone passed. You can publish it on the public Academy Showcase once your instructor approves.</p>
        <form method="post" enctype="multipart/form-data" class="fgrid">
          <?= csrf_field() ?><input type="hidden" name="action" value="showcase">
          <div class="fld full"><label for="st">Project title</label><input id="st" name="title" required maxlength="200" value="<?= esc($show['title'] ?? '') ?>"></div>
          <div class="fld full"><label for="ss">What it does and who it is for</label><textarea id="ss" name="summary" rows="4" required maxlength="1500"><?= esc($show['summary'] ?? '') ?></textarea></div>
          <div class="fld"><label for="sl">Public link</label><input id="sl" name="link_url" type="url" placeholder="https://" value="<?= esc($show['link_url'] ?? '') ?>"></div>
          <div class="fld"><label for="si">Screenshot (optional)</label><input id="si" name="image" type="file" accept="image/*"></div>
          <div class="full"><button class="btn btn--sm" type="submit"><?= $show ? 'Update and resend' : 'Request publication' ?></button></div>
        </form>
      </section>
    <?php endif; ?>
  </div>

  <aside>
    <?php if ($rubric): ?>
    <section class="panel">
      <div class="panel__head"><h2>How it is graded</h2></div>
      <ul class="list">
        <?php foreach ($rubric as $r): ?>
          <li><span class="list__main"><strong><?= esc($r['criterion']) ?></strong><?php if ($r['guide']): ?><span><?= esc($r['guide']) ?></span><?php endif; ?></span><span class="chip chip--neutral"><?= (int) $r['points'] ?> pts</span></li>
        <?php endforeach; ?>
      </ul>
    </section>
    <?php endif; ?>
    <section class="panel">
      <div class="panel__head"><h2>Tips</h2></div>
      <p class="small">Submit something that works before polishing it. If you get stuck, ask on the lesson page or bring it to the live studio. A revision request is normal, not a failure.</p>
    </section>
  </aside>
</div>
<?php portal_end(); ?>
