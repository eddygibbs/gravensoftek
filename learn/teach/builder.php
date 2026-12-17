<?php
declare(strict_types=1);

$BASE = '../';
require __DIR__ . '/../includes/init.php';
$me = require_instructor('../');
$uid = (int) $me['id'];

$id = get_int('id') ?: post_int('id');
$course = $id ? teach_course($id, $me) : null;
$steps = ['details' => 'Details', 'path' => 'The Path', 'schedule' => 'Intakes & studios', 'pricing' => 'Pricing', 'review' => 'Review & submit'];
$step = $course ? (isset($steps[get_str('step')]) ? get_str('step') : 'details') : 'details';
$errors = [];
$self = static fn(string $s) => 'builder.php?id=' . (int) ($GLOBALS['course']['id'] ?? 0) . '&step=' . $s;

// =====================================================================
// Actions
// =====================================================================
if (is_post()) {
    portal_require_post_csrf();
    $action = post_str('action');

    // ---- Details (create or update)
    if ($action === 'details') {
        $f = [
            'title' => mb_substr(post_str('title'), 0, 200), 'subtitle' => mb_substr(post_str('subtitle'), 0, 300),
            'summary' => mb_substr(post_str('summary'), 0, 1200), 'description' => mb_substr((string) ($_POST['description'] ?? ''), 0, 60000),
            'outcomes' => mb_substr(post_str('outcomes'), 0, 4000), 'requirements' => mb_substr(post_str('requirements'), 0, 3000),
            'audience' => mb_substr(post_str('audience'), 0, 3000), 'tools' => mb_substr(post_str('tools'), 0, 300),
            'capstone_brief' => mb_substr(post_str('capstone_brief'), 0, 3000),
            'level' => post_enum('level', array_keys(LEVELS), 'beginner'), 'delivery' => post_enum('delivery', ['online', 'hybrid', 'in_person'], 'online'),
            'cover_motif' => post_enum('cover_motif', array_keys(COVER_MOTIFS), 'grid'),
            'duration_weeks' => max(1, min(52, post_int('duration_weeks', 8))), 'hours_per_week' => max(1, min(40, post_int('hours_per_week', 6))),
            'category_id' => post_int('category_id') ?: null,
        ];
        if (mb_strlen($f['title']) < 6) {
            $errors['title'] = 'Give the course a clear title.';
        }
        if ($f['category_id'] && !db_value('SELECT id FROM course_categories WHERE id = ?', [$f['category_id']])) {
            $f['category_id'] = null;
        }
        [$cover, $coverErr] = handle_image_upload('cover_upload', 'courses');
        if ($coverErr) {
            $errors['cover'] = $coverErr;
        }
        if (!$errors) {
            if ($course) {
                $cols = array_keys($f);
                db_run('UPDATE courses SET ' . implode(', ', array_map(static fn($c) => "{$c} = ?", $cols)) . ($cover ? ', cover_image = ?' : '') . ' WHERE id = ? AND instructor_id = ?',
                    array_merge(array_values($f), $cover ? [$cover] : [], [$course['id'], $uid]));
                if (isset($_POST['remove_cover']) && $course['cover_image']) {
                    db_run('UPDATE courses SET cover_image = NULL WHERE id = ?', [$course['id']]);
                }
                flash('success', 'Details saved.');
                redirect('builder?id=' . (int) $course['id'] . '&step=details');
            }
            $slug = slugify($f['title']);
            $base = $slug;
            for ($n = 2; db_value('SELECT id FROM courses WHERE slug = ?', [$slug]); $n++) {
                $slug = $base . '-' . $n;
            }
            $cols = array_merge(array_keys($f), ['instructor_id', 'slug', 'status', 'cover_image', 'live_template']);
            $template = json_encode([['week' => 1, 'day' => 2, 'time' => '18:30', 'minutes' => 75, 'module' => 1, 'title' => 'Kick-off studio']]);
            db_run('INSERT INTO courses (' . implode(', ', $cols) . ') VALUES (' . in_list($cols) . ')',
                array_merge(array_values($f), [$uid, $slug, 'draft', $cover, $template]));
            $newId = db_last_id();
            audit('instructor', $uid, $me['name'], 'course.created', 'course', $newId, $f['title']);
            flash('success', 'Course created. Next, build The Path.');
            redirect('builder?id=' . $newId . '&step=path');
        }
    }

    if ($course) {
        $cid = (int) $course['id'];

        // ---- Path: modules
        if ($action === 'module_add') {
            $title = mb_substr(post_str('title'), 0, 200);
            if (mb_strlen($title) >= 3) {
                $pos = 1 + (int) db_value('SELECT COALESCE(MAX(position),0) FROM modules WHERE course_id = ?', [$cid], 0);
                db_run('INSERT INTO modules (course_id, title, summary, position) VALUES (?, ?, ?, ?)', [$cid, $title, mb_substr(post_str('summary'), 0, 500) ?: null, $pos]);
            }
            redirect($self('path'));
        }
        $module = post_int('module') ? db_one('SELECT * FROM modules WHERE id = ? AND course_id = ?', [post_int('module'), $cid]) : null;
        if ($action === 'module_save' && $module) {
            db_run('UPDATE modules SET title = ?, summary = ? WHERE id = ?', [mb_substr(post_str('title'), 0, 200) ?: $module['title'], mb_substr(post_str('summary'), 0, 500) ?: null, $module['id']]);
            redirect($self('path') . '#m' . $module['id']);
        }
        if ($action === 'module_move' && $module) {
            reorder('modules', (int) $module['id'], 'course_id', $cid, post_str('dir'));
            redirect($self('path'));
        }
        if ($action === 'module_delete' && $module) {
            $used = (int) db_value('SELECT COUNT(*) FROM lesson_progress p JOIN lessons l ON l.id = p.lesson_id WHERE l.module_id = ?', [$module['id']], 0)
                  + (int) db_value('SELECT COUNT(*) FROM submissions s JOIN assignments a ON a.id = s.assignment_id WHERE a.module_id = ?', [$module['id']], 0);
            if ($used) {
                flash('error', 'Learners already have progress or submissions in that module, so it cannot be deleted. Rename or reorder it instead.');
            } else {
                db_run('DELETE FROM modules WHERE id = ?', [$module['id']]);
                flash('success', 'Module deleted.');
            }
            redirect($self('path'));
        }
        if ($action === 'item_move' && $module) {
            $table = post_str('type') === 'assignment' ? 'assignments' : 'lessons';
            $item = db_one("SELECT id FROM {$table} WHERE id = ? AND module_id = ?", [post_int('item'), $module['id']]);
            if ($item) {
                reorder($table, (int) $item['id'], 'module_id', (int) $module['id'], post_str('dir'));
            }
            redirect($self('path') . '#m' . $module['id']);
        }

        // ---- Schedule
        if ($action === 'schedule') {
            $days = max(1, min(7, post_int('studio_day', 2)));
            $time = preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', post_str('studio_time')) ? post_str('studio_time') : '18:30';
            $mins = max(30, min(240, post_int('studio_minutes', 75)));
            $mods = db_all('SELECT title FROM modules WHERE course_id = ? ORDER BY position', [$cid]);
            $weeks = (int) $course['duration_weeks'];
            $template = [];
            for ($w = 1; $w <= $weeks; $w++) {
                $mi = $mods ? min(count($mods) - 1, intdiv(($w - 1) * count($mods), $weeks)) : 0;
                $template[] = ['week' => $w, 'day' => $days, 'time' => $time, 'minutes' => $mins, 'module' => $mi + 1,
                    'title' => $w === 1 ? 'Kick-off studio' . ($mods ? ': ' . $mods[0]['title'] : '') : ($w === $weeks ? 'Capstone critique and demo day' : 'Week ' . $w . ' studio' . ($mods ? ': ' . $mods[$mi]['title'] : ''))];
            }
            db_run('UPDATE courses SET auto_intakes = ?, intake_every_weeks = ?, default_seats = ?, live_template = ? WHERE id = ?',
                [isset($_POST['auto_intakes']) ? 1 : 0, max(2, min(26, post_int('intake_every_weeks', 8))), max(1, min(500, post_int('default_seats', 24))), json_encode($template), $cid]);
            flash('success', 'Schedule saved. New intakes use this weekly studio slot.');
            redirect($self('schedule'));
        }
        if ($action === 'intake_add') {
            $date = post_str('starts_on');
            $d = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
            if (!$d || $date <= today_sql()) {
                flash('error', 'Pick a start date in the future.');
            } else {
                intake_create(course_by_id($cid), $d->format('Y-m-d'), false, max(1, min(500, post_int('seats', (int) $course['default_seats']))));
                flash('success', 'Intake added with its studio sessions.');
            }
            redirect($self('schedule'));
        }
        if ($action === 'intake_cancel') {
            $in = db_one('SELECT * FROM intakes WHERE id = ? AND course_id = ?', [post_int('intake'), $cid]);
            if ($in && !(int) db_value("SELECT COUNT(*) FROM enrolments WHERE intake_id = ? AND status IN ('active','awaiting_confirmation','completed')", [$in['id']], 0)) {
                db_run("UPDATE intakes SET status = 'cancelled' WHERE id = ?", [$in['id']]);
                db_run("UPDATE live_sessions SET status = 'cancelled' WHERE intake_id = ?", [$in['id']]);
                flash('success', 'Intake cancelled.');
            } else {
                flash('error', 'That intake has learners. Ask the Academy team to move them first.');
            }
            redirect($self('schedule'));
        }

        // ---- Pricing
        if ($action === 'pricing') {
            $model = post_enum('pricing_model', ['free', 'one_off', 'subscription'], 'one_off');
            $price = max(0, post_int('price_ugx'));
            $early = post_int('early_bird_price_ugx');
            if ($model === 'one_off' && $price < 1000) {
                $errors['price_ugx'] = 'Enter the course fee in UGX.';
            }
            if ($model === 'subscription' && post_int('monthly_price_ugx') < 1000) {
                $errors['monthly_price_ugx'] = 'Enter the monthly fee in UGX.';
            }
            if ($early && $early >= $price) {
                $errors['early_bird_price_ugx'] = 'The early-bird price must be lower than the full fee.';
            }
            if (!$errors) {
                db_run('UPDATE courses SET pricing_model = ?, price_ugx = ?, monthly_price_ugx = ?, early_bird_price_ugx = ?, early_bird_days = ?, instalments = ? WHERE id = ?',
                    [$model, $model === 'one_off' ? $price : 0, $model === 'subscription' ? max(0, post_int('monthly_price_ugx')) : 0,
                     $model === 'one_off' && $early > 0 ? $early : null, max(0, min(90, post_int('early_bird_days', 14))),
                     $model === 'one_off' ? max(1, min(4, post_int('instalments', 1))) : 1, $cid]);
                flash('success', 'Pricing saved.');
                redirect($self('pricing'));
            }
        }

        // ---- Submit for review
        if ($action === 'submit') {
            $fresh = course_by_id($cid);
            if (in_array(false, course_readiness($fresh), true)) {
                flash('error', 'A few things are still missing: see the checklist.');
            } elseif ($fresh['status'] === 'draft') {
                db_run("UPDATE courses SET status = 'review', submitted_at = ?, review_note = NULL WHERE id = ?", [now_sql(), $cid]);
                audit('instructor', $uid, $me['name'], 'course.submitted', 'course', $cid, $fresh['title']);
                flash('success', 'Submitted for review. The Academy team will publish it or send notes back.');
            }
            redirect($self('review'));
        }
    }
    $course = $course ? course_by_id((int) $course['id']) : null;
}

// =====================================================================
// View
// =====================================================================
$c = $course ?? ['title' => '', 'subtitle' => '', 'summary' => '', 'description' => '', 'outcomes' => '', 'requirements' => '', 'audience' => '',
    'tools' => '', 'capstone_brief' => '', 'level' => 'beginner', 'delivery' => 'online', 'cover_motif' => 'grid', 'duration_weeks' => 8,
    'hours_per_week' => 6, 'category_id' => null, 'cover_image' => null];
if (is_post() && post_str('action') === 'details' && $errors) {
    foreach (['title', 'subtitle', 'summary', 'outcomes', 'requirements', 'audience', 'tools', 'capstone_brief'] as $k) {
        $c[$k] = post_str($k);
    }
    $c['description'] = (string) ($_POST['description'] ?? '');
}

portal_start(['title' => $course ? $course['title'] : 'New course', 'area' => 'teach', 'active' => 'courses', 'me' => $me,
    'crumbs' => [['label' => 'My courses', 'href' => 'courses'], ['label' => $course ? 'Edit' : 'New course']],
    'actions' => $course ? status_chip($course['status']) . ($course['status'] === 'published' ? ' <a class="btn btn--sm btn--ghost" href="' . esc($SITE) . 'course?slug=' . esc($course['slug']) . '" target="_blank" rel="noopener">Public page</a>' : '') : '']);
?>
<?php if ($course && $course['status'] === 'draft' && $course['review_note']): ?>
  <div class="flash flash--info"><strong>Notes from the review:</strong> <?= esc($course['review_note']) ?></div>
<?php endif; ?>
<?php if ($course && $course['status'] === 'published'): ?>
  <div class="flash flash--info">This course is live. Changes are visible to learners as soon as you save.</div>
<?php endif; ?>

<nav class="tabs" aria-label="Builder steps">
  <?php $n = 1; foreach ($steps as $key => $label): ?>
    <?php if ($course): ?><a href="builder?id=<?= (int) $course['id'] ?>&amp;step=<?= $key ?>"<?= $step === $key ? ' aria-current="step"' : '' ?>><?= $n ?>. <?= esc($label) ?></a>
    <?php else: ?><a<?= $key === 'details' ? ' aria-current="step"' : ' aria-disabled="true" style="opacity:.45"' ?>><?= $n ?>. <?= esc($label) ?></a><?php endif; ?>
  <?php $n++; endforeach; ?>
</nav>

<?php if ($step === 'details'): ?>
<form method="post" enctype="multipart/form-data" class="panel" novalidate>
  <?= csrf_field() ?><input type="hidden" name="action" value="details"><?php if ($course): ?><input type="hidden" name="id" value="<?= (int) $course['id'] ?>"><?php endif; ?>
  <div class="fgrid">
    <div class="fld full"><label for="title">Course title</label><input id="title" name="title" required maxlength="200" value="<?= esc($c['title']) ?>"><?= field_error($errors, 'title') ?></div>
    <div class="fld full"><label for="subtitle">Subtitle: the promise in one sentence</label><input id="subtitle" name="subtitle" maxlength="300" value="<?= esc($c['subtitle']) ?>"></div>
    <div class="fld"><label for="category_id">Category</label><select id="category_id" name="category_id"><option value="">Choose…</option>
      <?php foreach (course_categories() as $cat): ?><option value="<?= (int) $cat['id'] ?>"<?= (int) $c['category_id'] === (int) $cat['id'] ? ' selected' : '' ?>><?= esc($cat['name']) ?></option><?php endforeach; ?></select></div>
    <div class="fld"><label for="level">Level</label><select id="level" name="level"><?php foreach (LEVELS as $k => $l): ?><option value="<?= $k ?>"<?= $c['level'] === $k ? ' selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
    <div class="fld"><label for="duration_weeks">Length (weeks)</label><input id="duration_weeks" name="duration_weeks" type="number" min="1" max="52" value="<?= (int) $c['duration_weeks'] ?>"></div>
    <div class="fld"><label for="hours_per_week">Hours per week</label><input id="hours_per_week" name="hours_per_week" type="number" min="1" max="40" value="<?= (int) $c['hours_per_week'] ?>"></div>
    <div class="fld"><label for="delivery">Delivery</label><select id="delivery" name="delivery"><?php foreach (['online' => 'Online', 'hybrid' => 'Online + in-person lab', 'in_person' => 'In person'] as $k => $l): ?><option value="<?= $k ?>"<?= $c['delivery'] === $k ? ' selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
    <div class="fld"><label for="tools">Tools and technologies</label><input id="tools" name="tools" maxlength="300" value="<?= esc($c['tools']) ?>"></div>
    <div class="fld full"><label for="summary">Summary (catalogue and search results)</label><textarea id="summary" name="summary" rows="3" maxlength="1200"><?= esc($c['summary']) ?></textarea></div>
    <div class="fld full"><label for="description">About the course</label><textarea id="description" name="description" rows="7"><?= esc($c['description']) ?></textarea><small>Paragraphs with &lt;p&gt;, lists, &lt;strong&gt; and links are allowed; anything else is removed.</small></div>
    <div class="fld"><label for="outcomes">Outcomes: one per line</label><textarea id="outcomes" name="outcomes" rows="6"><?= esc($c['outcomes']) ?></textarea></div>
    <div class="fld"><label for="requirements">Before you start: one per line</label><textarea id="requirements" name="requirements" rows="6"><?= esc($c['requirements']) ?></textarea></div>
    <div class="fld"><label for="audience">Who it is for: one per line</label><textarea id="audience" name="audience" rows="4"><?= esc($c['audience']) ?></textarea></div>
    <div class="fld"><label for="capstone_brief">Capstone in one paragraph</label><textarea id="capstone_brief" name="capstone_brief" rows="4"><?= esc($c['capstone_brief']) ?></textarea></div>
    <div class="fld"><label for="cover_motif">Generated cover</label><select id="cover_motif" name="cover_motif"><?php foreach (COVER_MOTIFS as $k => $l): ?><option value="<?= $k ?>"<?= $c['cover_motif'] === $k ? ' selected' : '' ?>><?= esc($l) ?></option><?php endforeach; ?></select></div>
    <div class="fld"><label for="cover_upload">Or upload a cover image</label><input id="cover_upload" name="cover_upload" type="file" accept="image/*"><?= field_error($errors, 'cover') ?>
      <?php if (!empty($c['cover_image'])): ?><label class="check small"><input type="checkbox" name="remove_cover" value="1"> Remove uploaded cover</label><?php endif; ?></div>
  </div>
  <div class="factions"><button class="btn" type="submit"><?= $course ? 'Save details' : 'Create course' ?></button></div>
</form>

<?php elseif ($step === 'path'): ?>
  <?php $path = course_path((int) $course['id']); ?>
  <p class="small muted" style="margin-bottom:1rem">Modules are the stations; lessons and assignments are the stops. Learners travel them in this order.</p>
  <?php foreach ($path as $mi => $p): $m = $p['module']; ?>
    <section class="panel" id="m<?= (int) $m['id'] ?>">
      <div class="panel__head">
        <h2>Module <?= $mi + 1 ?>: <?= esc($m['title']) ?></h2>
        <div class="factions" style="margin:0">
          <?php foreach (['up' => '↑', 'down' => '↓'] as $dir => $arrow): ?>
            <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $course['id'] ?>"><input type="hidden" name="action" value="module_move"><input type="hidden" name="module" value="<?= (int) $m['id'] ?>"><input type="hidden" name="dir" value="<?= $dir ?>"><button class="btn btn--sm btn--quiet" type="submit" aria-label="Move module <?= $dir ?>"><?= $arrow ?></button></form>
          <?php endforeach; ?>
          <form method="post" data-confirm="Delete this module and everything in it?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $course['id'] ?>"><input type="hidden" name="action" value="module_delete"><input type="hidden" name="module" value="<?= (int) $m['id'] ?>"><button class="btn btn--sm btn--quiet" type="submit">Delete</button></form>
        </div>
      </div>
      <details style="margin-bottom:1rem"><summary class="small" style="cursor:pointer;color:var(--maroon);font-weight:600">Rename</summary>
        <form method="post" class="fgrid" style="margin-top:.6rem"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $course['id'] ?>"><input type="hidden" name="action" value="module_save"><input type="hidden" name="module" value="<?= (int) $m['id'] ?>">
          <div class="fld"><label for="mt<?= (int) $m['id'] ?>">Title</label><input id="mt<?= (int) $m['id'] ?>" name="title" value="<?= esc($m['title']) ?>"></div>
          <div class="fld"><label for="ms<?= (int) $m['id'] ?>">Summary</label><input id="ms<?= (int) $m['id'] ?>" name="summary" value="<?= esc((string) $m['summary']) ?>"></div>
          <div class="full"><button class="btn btn--sm" type="submit">Save</button></div></form></details>
      <ul class="list">
        <?php foreach ($p['items'] as $it): ?>
          <li>
            <span class="chip chip--<?= $it['type'] === 'lesson' ? 'neutral' : (!empty($it['is_capstone']) ? 'alert' : 'progress') ?>"><?= $it['type'] === 'lesson' ? 'Lesson' : (!empty($it['is_capstone']) ? 'Capstone' : 'Assignment') ?></span>
            <span class="list__main"><a href="<?= $it['type'] === 'lesson' ? 'lesson_edit?id=' : 'assignment_edit?id=' ?><?= (int) $it['id'] ?>"><strong><?= esc($it['title']) ?></strong></a>
              <span><?= $it['type'] === 'lesson' ? (int) $it['duration_minutes'] . ' min' . (!empty($it['is_preview']) ? ' · free preview' : '') : 'Due day ' . (int) $it['due_offset_days'] . ' · ' . (int) $it['max_points'] . ' pts' ?></span></span>
            <?php foreach (['up' => '↑', 'down' => '↓'] as $dir => $arrow): ?>
              <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $course['id'] ?>"><input type="hidden" name="action" value="item_move"><input type="hidden" name="module" value="<?= (int) $m['id'] ?>"><input type="hidden" name="type" value="<?= $it['type'] ?>"><input type="hidden" name="item" value="<?= (int) $it['id'] ?>"><input type="hidden" name="dir" value="<?= $dir ?>"><button class="btn btn--sm btn--quiet" type="submit" aria-label="Move <?= esc($it['title']) ?> <?= $dir ?>"><?= $arrow ?></button></form>
            <?php endforeach; ?>
          </li>
        <?php endforeach; ?>
      </ul>
      <div class="factions">
        <a class="btn btn--sm btn--ghost" href="lesson_edit?module=<?= (int) $m['id'] ?>">Add lesson</a>
        <a class="btn btn--sm btn--ghost" href="assignment_edit?module=<?= (int) $m['id'] ?>">Add assignment</a>
      </div>
    </section>
  <?php endforeach; ?>
  <form method="post" class="panel fgrid">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $course['id'] ?>"><input type="hidden" name="action" value="module_add">
    <div class="fld"><label for="nm">New module title</label><input id="nm" name="title" required maxlength="200"></div>
    <div class="fld"><label for="ns">One-line summary</label><input id="ns" name="summary" maxlength="500"></div>
    <div class="full"><button class="btn btn--sm" type="submit">Add module</button></div>
  </form>

<?php elseif ($step === 'schedule'): ?>
  <?php
    $tpl = json_decode((string) $course['live_template'], true) ?: [];
    $first = $tpl[0] ?? ['day' => 2, 'time' => '18:30', 'minutes' => 75];
    $intakes = db_all("SELECT i.*, (SELECT COUNT(*) FROM enrolments e WHERE e.intake_id = i.id AND e.status IN ('active','completed','awaiting_confirmation')) AS taken
                       FROM intakes i WHERE i.course_id = ? ORDER BY i.starts_on DESC LIMIT 20", [$course['id']]);
  ?>
  <div class="cols">
    <form method="post" class="panel">
      <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $course['id'] ?>"><input type="hidden" name="action" value="schedule">
      <div class="panel__head"><h2>Rhythm</h2></div>
      <div class="fgrid">
        <div class="fld full"><label class="check"><input type="checkbox" name="auto_intakes" value="1"<?= (int) $course['auto_intakes'] ? ' checked' : '' ?>> Schedule intakes automatically, always keeping two ahead</label></div>
        <div class="fld"><label for="ie">New intake every (weeks)</label><input id="ie" name="intake_every_weeks" type="number" min="2" max="26" value="<?= (int) $course['intake_every_weeks'] ?>"></div>
        <div class="fld"><label for="ds">Seats per intake</label><input id="ds" name="default_seats" type="number" min="1" max="500" value="<?= (int) $course['default_seats'] ?>"></div>
        <div class="fld"><label for="sd">Weekly studio day</label><select id="sd" name="studio_day"><?php foreach ([1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'] as $k => $l): ?><option value="<?= $k ?>"<?= (int) $first['day'] === $k ? ' selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
        <div class="fld"><label for="st">Time (EAT)</label><input id="st" name="studio_time" type="time" value="<?= esc((string) $first['time']) ?>"></div>
        <div class="fld"><label for="sm">Length (minutes)</label><input id="sm" name="studio_minutes" type="number" min="30" max="240" value="<?= (int) $first['minutes'] ?>"></div>
      </div>
      <div class="factions"><button class="btn btn--sm" type="submit">Save rhythm</button></div>
      <p class="small muted" style="margin-top:.8rem">Studio sessions are created for each new intake from this slot. Existing sessions are edited on the Live sessions page.</p>
    </form>
    <div>
      <form method="post" class="panel fgrid">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $course['id'] ?>"><input type="hidden" name="action" value="intake_add">
        <div class="fld"><label for="so">Add an intake starting</label><input id="so" name="starts_on" type="date" min="<?= esc(academy_now()->modify('+1 day')->format('Y-m-d')) ?>" required></div>
        <div class="fld"><label for="se">Seats</label><input id="se" name="seats" type="number" min="1" max="500" value="<?= (int) $course['default_seats'] ?>"></div>
        <div class="full"><button class="btn btn--sm btn--ghost" type="submit">Add intake</button></div>
      </form>
      <section class="panel">
        <div class="panel__head"><h2>Intakes</h2></div>
        <?php if ($intakes): ?><ul class="list"><?php foreach ($intakes as $in): ?>
          <li><span class="list__main"><strong><?= esc(intake_label($in)) ?></strong><span><?= (int) $in['taken'] ?>/<?= (int) $in['seats'] ?> seats · <?= $in['status'] === 'cancelled' ? 'cancelled' : esc(intake_state($in)) ?><?= (int) $in['is_auto'] ? ' · auto' : '' ?></span></span>
            <?php if ($in['status'] === 'scheduled' && intake_state($in) === 'upcoming' && !(int) $in['taken']): ?>
              <form method="post" data-confirm="Cancel this intake and its sessions?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $course['id'] ?>"><input type="hidden" name="action" value="intake_cancel"><input type="hidden" name="intake" value="<?= (int) $in['id'] ?>"><button class="btn btn--sm btn--quiet" type="submit">Cancel</button></form>
            <?php endif; ?></li>
        <?php endforeach; ?></ul><?php else: ?><p class="empty-note">No intakes yet. They are created automatically once the course is published, or add one here.</p><?php endif; ?>
      </section>
    </div>
  </div>

<?php elseif ($step === 'pricing'): ?>
  <form method="post" class="panel" novalidate>
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $course['id'] ?>"><input type="hidden" name="action" value="pricing">
    <div class="fgrid">
      <fieldset class="full" style="border:0;padding:0;margin:0"><legend class="lbl" style="font-weight:600;color:var(--ink);margin-bottom:.5rem">Model</legend>
        <?php foreach (['one_off' => ['One-off fee', 'Pay once (or in instalments) for the whole cohort.'], 'subscription' => ['Monthly subscription', 'Access while subscribed; renew any time.'], 'free' => ['Free', 'Learners enrol instantly.']] as $k => [$l, $h]): ?>
          <label class="opt"><input type="radio" name="pricing_model" value="<?= $k ?>"<?= $course['pricing_model'] === $k ? ' checked' : '' ?>><span class="opt__box"><span class="opt__main"><?= $l ?><small><?= $h ?></small></span></span></label>
        <?php endforeach; ?></fieldset>
      <div class="fld"><label for="pu">Course fee (UGX)</label><input id="pu" name="price_ugx" type="number" min="0" step="1000" value="<?= (int) $course['price_ugx'] ?>"><?= field_error($errors, 'price_ugx') ?></div>
      <div class="fld"><label for="mp">Monthly fee (UGX)</label><input id="mp" name="monthly_price_ugx" type="number" min="0" step="1000" value="<?= (int) $course['monthly_price_ugx'] ?>"><?= field_error($errors, 'monthly_price_ugx') ?></div>
      <div class="fld"><label for="eb">Early-bird fee (UGX, optional)</label><input id="eb" name="early_bird_price_ugx" type="number" min="0" step="1000" value="<?= (int) $course['early_bird_price_ugx'] ?>"><?= field_error($errors, 'early_bird_price_ugx') ?></div>
      <div class="fld"><label for="ed">Early bird ends (days before start)</label><input id="ed" name="early_bird_days" type="number" min="0" max="90" value="<?= (int) $course['early_bird_days'] ?>"></div>
      <div class="fld"><label for="in">Instalments allowed</label><select id="in" name="instalments"><?php foreach ([1, 2, 3, 4] as $n): ?><option value="<?= $n ?>"<?= (int) $course['instalments'] === $n ? ' selected' : '' ?>><?= $n === 1 ? 'No instalments' : $n . ' parts' ?></option><?php endforeach; ?></select></div>
    </div>
    <div class="factions"><button class="btn" type="submit">Save pricing</button></div>
    <p class="small muted" style="margin-top:1rem">Coupons and scholarships are managed by the Academy team.</p>
  </form>

<?php else: ?>
  <?php $checks = course_readiness($course); $ready = !in_array(false, $checks, true); ?>
  <div class="cols">
    <section class="panel">
      <div class="panel__head"><h2>Checklist</h2></div>
      <ul class="list">
        <?php foreach ($checks as $label => $ok): ?>
          <li><span class="chip chip--<?= $ok ? 'real' : 'alert' ?>"><?= $ok ? 'Done' : 'To do' ?></span><span class="list__main"><strong><?= esc($label) ?></strong></span></li>
        <?php endforeach; ?>
      </ul>
    </section>
    <section class="panel">
      <div class="panel__head"><h2>Submit</h2><?= status_chip($course['status']) ?></div>
      <?php if ($course['status'] === 'draft'): ?>
        <p class="small">The Academy team reviews every course before it goes live: content, pricing and the first intake. You will get any notes back here.</p>
        <form method="post" style="margin-top:1rem"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $course['id'] ?>"><input type="hidden" name="action" value="submit">
          <button class="btn" type="submit"<?= $ready ? '' : ' disabled' ?>>Submit for review</button></form>
      <?php elseif ($course['status'] === 'review'): ?>
        <p class="small">Submitted <?= esc(time_ago($course['submitted_at'])) ?>. You can keep editing while it is reviewed.</p>
      <?php else: ?>
        <p class="small">This course is <?= esc($course['status']) ?>.</p>
      <?php endif; ?>
    </section>
  </div>
<?php endif; ?>
<?php portal_end(); ?>
