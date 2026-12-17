<?php
declare(strict_types=1);

$BASE = '../';
require __DIR__ . '/../includes/init.php';
$me = require_instructor('../');

$lesson = get_int('id') || post_int('id') ? db_one('SELECT * FROM lessons WHERE id = ?', [get_int('id') ?: post_int('id')]) : null;
$moduleId = $lesson ? (int) $lesson['module_id'] : (get_int('module') ?: post_int('module'));
$module = db_one('SELECT * FROM modules WHERE id = ?', [$moduleId]);
if (!$module) {
    http_response_code(404);
    exit('Module not found.');
}
$course = teach_course((int) $module['course_id'], $me);   // ownership check
$cid = (int) $course['id'];
$errors = [];
$back = 'builder.php?id=' . $cid . '&step=path#m' . (int) $module['id'];

if (is_post()) {
    portal_require_post_csrf();
    $action = post_str('action');

    if ($action === 'save') {
        $provider = post_enum('video_provider', ['none', 'youtube', 'vimeo', 'upload'], 'none');
        $ref = null;
        if ($provider === 'youtube' || $provider === 'vimeo') {
            $ref = video_ref_clean($provider, post_str('video_ref'));
            if ($ref === null) {
                $errors['video_ref'] = $provider === 'youtube' ? 'Paste a YouTube link or the 11-character video ID.' : 'Paste a Vimeo link or the numeric video ID.';
            }
        } elseif ($provider === 'upload') {
            $up = storage_put_upload('video_file', 'video');
            if ($up['error']) {
                $errors['video_file'] = $up['error'];
            } elseif ($up['key']) {
                $ref = $up['key'];
            } elseif ($lesson && $lesson['video_provider'] === 'upload') {
                $ref = $lesson['video_ref'];
            } else {
                $errors['video_file'] = 'Choose an MP4 or WebM file to upload.';
            }
        }
        $f = [
            'title' => mb_substr(post_str('title'), 0, 200),
            'kind' => post_enum('kind', ['video', 'reading', 'lab'], 'reading'),
            'duration_minutes' => max(1, min(600, post_int('duration_minutes', 15))),
            'body' => mb_substr((string) ($_POST['body'] ?? ''), 0, 200000),
            'is_preview' => isset($_POST['is_preview']) ? 1 : 0,
            'video_provider' => $provider,
            'video_ref' => $ref,
        ];
        if (mb_strlen($f['title']) < 3) {
            $errors['title'] = 'Give the lesson a title.';
        }
        if (!$errors) {
            if ($lesson) {
                if ($lesson['video_provider'] === 'upload' && $lesson['video_ref'] !== $ref) {
                    storage_delete($lesson['video_ref']);
                }
                db_run('UPDATE lessons SET title = ?, kind = ?, duration_minutes = ?, body = ?, is_preview = ?, video_provider = ?, video_ref = ? WHERE id = ?',
                    array_merge(array_values($f), [$lesson['id']]));
                $lid = (int) $lesson['id'];
            } else {
                db_run('INSERT INTO lessons (course_id, module_id, title, kind, duration_minutes, body, is_preview, video_provider, video_ref, position) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                    array_merge([$cid, $module['id']], array_values($f), [module_next_position((int) $module['id'])]));
                $lid = db_last_id();
            }
            flash('success', 'Lesson saved.');
            redirect('lesson_edit?id=' . $lid);
        }
    }

    if ($lesson && $action === 'resource_add') {
        $title = mb_substr(post_str('rtitle'), 0, 200);
        $url = clean_https_url(post_str('rurl'));
        $up = storage_put_upload('rfile', 'resource');
        if ($up['error']) {
            flash('error', $up['error']);
        } elseif (mb_strlen($title) < 2 || ($up['key'] === null && ($url === null || $url === ''))) {
            flash('error', 'Give the download a title and either a file or an https:// link.');
        } else {
            db_run('INSERT INTO resources (lesson_id, title, kind, url, storage_key, file_name, file_size, position) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [$lesson['id'], $title, $up['key'] ? 'file' : 'link', $up['key'] ? null : $url, $up['key'], $up['name'], $up['key'] ? $up['size'] : null,
                 1 + (int) db_value('SELECT COALESCE(MAX(position),0) FROM resources WHERE lesson_id = ?', [$lesson['id']], 0)]);
            flash('success', 'Download added.');
        }
        redirect('lesson_edit?id=' . (int) $lesson['id'] . '#resources');
    }
    if ($lesson && $action === 'resource_delete') {
        $r = db_one('SELECT * FROM resources WHERE id = ? AND lesson_id = ?', [post_int('resource'), $lesson['id']]);
        if ($r) {
            storage_delete($r['storage_key']);
            db_run('DELETE FROM resources WHERE id = ?', [$r['id']]);
        }
        redirect('lesson_edit?id=' . (int) $lesson['id'] . '#resources');
    }
    if ($lesson && $action === 'delete') {
        if (db_value('SELECT COUNT(*) FROM lesson_progress WHERE lesson_id = ? AND completed_at IS NOT NULL', [$lesson['id']], 0)) {
            flash('error', 'Learners have completed this lesson, so it cannot be deleted.');
            redirect('lesson_edit?id=' . (int) $lesson['id']);
        }
        foreach (db_all('SELECT storage_key FROM resources WHERE lesson_id = ?', [$lesson['id']]) as $r) {
            storage_delete($r['storage_key']);
        }
        if ($lesson['video_provider'] === 'upload') {
            storage_delete($lesson['video_ref']);
        }
        db_run('DELETE FROM lessons WHERE id = ?', [$lesson['id']]);
        flash('success', 'Lesson deleted.');
        redirect($back);
    }
}

$l = $lesson ?? ['title' => '', 'kind' => 'reading', 'duration_minutes' => 15, 'body' => '', 'is_preview' => 0, 'video_provider' => 'none', 'video_ref' => ''];
if (is_post() && $errors) {
    $l = array_merge($l, ['title' => post_str('title'), 'body' => (string) ($_POST['body'] ?? '')]);
}
$resources = $lesson ? db_all('SELECT * FROM resources WHERE lesson_id = ? ORDER BY position', [$lesson['id']]) : [];

portal_start(['title' => $lesson ? 'Edit lesson' : 'New lesson', 'area' => 'teach', 'active' => 'courses', 'me' => $me,
    'lead' => $course['title'] . ' · ' . $module['title'],
    'crumbs' => [['label' => $course['title'], 'href' => $back], ['label' => $lesson ? $lesson['title'] : 'New lesson']],
    'actions' => $lesson ? '<a class="btn btn--sm btn--ghost" href="../lesson?id=' . (int) $lesson['id'] . '">Preview</a>' : '']);
?>
<div class="cols">
  <form method="post" enctype="multipart/form-data" class="panel" novalidate>
    <?= csrf_field() ?><input type="hidden" name="action" value="save"><?php if ($lesson): ?><input type="hidden" name="id" value="<?= (int) $lesson['id'] ?>"><?php else: ?><input type="hidden" name="module" value="<?= (int) $module['id'] ?>"><?php endif; ?>
    <div class="fgrid">
      <div class="fld full"><label for="title">Title</label><input id="title" name="title" required maxlength="200" value="<?= esc($l['title']) ?>"><?= field_error($errors, 'title') ?></div>
      <div class="fld"><label for="kind">Type</label><select id="kind" name="kind"><?php foreach (['reading' => 'Reading', 'video' => 'Video', 'lab' => 'Lab'] as $k => $v): ?><option value="<?= $k ?>"<?= $l['kind'] === $k ? ' selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select></div>
      <div class="fld"><label for="dm">Minutes</label><input id="dm" name="duration_minutes" type="number" min="1" max="600" value="<?= (int) $l['duration_minutes'] ?>"></div>
      <div class="fld"><label for="vp">Video</label><select id="vp" name="video_provider"><?php foreach (['none' => 'No video', 'youtube' => 'YouTube', 'vimeo' => 'Vimeo', 'upload' => 'Upload a file'] as $k => $v): ?><option value="<?= $k ?>"<?= $l['video_provider'] === $k ? ' selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select></div>
      <div class="fld"><label for="vr">YouTube / Vimeo link or ID</label><input id="vr" name="video_ref" value="<?= esc(in_array($l['video_provider'], ['youtube', 'vimeo'], true) ? (string) $l['video_ref'] : '') ?>"><?= field_error($errors, 'video_ref') ?></div>
      <div class="fld full"><label for="vf">Or upload a video (MP4 or WebM)</label><input id="vf" name="video_file" type="file" accept="video/mp4,video/webm"><?= field_error($errors, 'video_file') ?>
        <?php if ($l['video_provider'] === 'upload' && $l['video_ref']): ?><small>A video is uploaded. Choose a new file to replace it.</small><?php endif; ?></div>
      <div class="fld full"><label for="body">Lesson content</label><textarea id="body" name="body" rows="18" style="font-family:var(--mono);font-size:.88rem"><?= esc($l['body']) ?></textarea>
        <small>HTML: &lt;p&gt;, &lt;h3&gt;, &lt;ul&gt;/&lt;li&gt;, &lt;pre&gt;&lt;code&gt;, &lt;blockquote&gt;, &lt;a href&gt;, &lt;img src&gt;, tables. Scripts and styles are removed.</small></div>
      <div class="fld full"><label class="check"><input type="checkbox" name="is_preview" value="1"<?= (int) $l['is_preview'] ? ' checked' : '' ?>> Free preview: readable on the public course page</label></div>
    </div>
    <div class="factions"><button class="btn" type="submit">Save lesson</button><a class="tlink" href="<?= esc($back) ?>">Back to The Path</a></div>
  </form>

  <div>
    <?php if ($lesson): ?>
    <section class="panel" id="resources">
      <div class="panel__head"><h2>Downloads</h2></div>
      <?php if ($resources): ?><ul class="list"><?php foreach ($resources as $r): ?>
        <li><span class="list__main"><strong><?= esc($r['title']) ?></strong><span><?= $r['kind'] === 'file' ? esc((string) $r['file_name']) . ' · ' . esc(human_bytes((int) $r['file_size'])) : esc((string) $r['url']) ?></span></span>
          <form method="post" data-confirm="Remove this download?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $lesson['id'] ?>"><input type="hidden" name="action" value="resource_delete"><input type="hidden" name="resource" value="<?= (int) $r['id'] ?>"><button class="btn btn--sm btn--quiet" type="submit">Remove</button></form></li>
      <?php endforeach; ?></ul><?php endif; ?>
      <form method="post" enctype="multipart/form-data" class="fgrid fgrid--1" style="margin-top:1rem">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $lesson['id'] ?>"><input type="hidden" name="action" value="resource_add">
        <div class="fld"><label for="rt">Title</label><input id="rt" name="rtitle" maxlength="200"></div>
        <div class="fld"><label for="rf">File (PDF, ZIP, image, text, CSV: 25 MB)</label><input id="rf" name="rfile" type="file"></div>
        <div class="fld"><label for="ru">Or an https:// link</label><input id="ru" name="rurl" type="url" placeholder="https://"></div>
        <div><button class="btn btn--sm btn--ghost" type="submit">Add download</button></div>
      </form>
    </section>
    <form method="post" class="panel" data-confirm="Delete this lesson permanently?">
      <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $lesson['id'] ?>"><input type="hidden" name="action" value="delete">
      <div class="panel__head"><h2>Delete</h2></div>
      <p class="small">Only possible before any learner has completed it.</p>
      <button class="btn btn--sm btn--danger" type="submit" style="margin-top:.8rem">Delete lesson</button>
    </form>
    <?php else: ?>
      <div class="panel"><p class="small">Save the lesson first, then add downloads.</p></div>
    <?php endif; ?>
  </div>
</div>
<?php portal_end(); ?>
