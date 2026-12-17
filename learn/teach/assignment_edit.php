<?php
declare(strict_types=1);

$BASE = '../';
require __DIR__ . '/../includes/init.php';
$me = require_instructor('../');

$a = get_int('id') || post_int('id') ? db_one('SELECT * FROM assignments WHERE id = ?', [get_int('id') ?: post_int('id')]) : null;
$module = db_one('SELECT * FROM modules WHERE id = ?', [$a ? (int) $a['module_id'] : (get_int('module') ?: post_int('module'))]);
if (!$module) {
    http_response_code(404);
    exit('Module not found.');
}
$course = teach_course((int) $module['course_id'], $me);
$cid = (int) $course['id'];
$back = 'builder.php?id=' . $cid . '&step=path#m' . (int) $module['id'];
$errors = [];

if (is_post()) {
    portal_require_post_csrf();
    if (post_str('action') === 'delete' && $a) {
        if (db_value('SELECT COUNT(*) FROM submissions WHERE assignment_id = ?', [$a['id']], 0)) {
            flash('error', 'Learners have submitted work for this assignment, so it cannot be deleted.');
            redirect('assignment_edit?id=' . (int) $a['id']);
        }
        db_run('DELETE FROM assignments WHERE id = ?', [$a['id']]);
        flash('success', 'Assignment deleted.');
        redirect($back);
    }

    $types = array_values(array_intersect(['text', 'link', 'file'], (array) ($_POST['types'] ?? [])));
    $rubric = [];
    $crit = (array) ($_POST['criterion'] ?? []);
    $pts = (array) ($_POST['points'] ?? []);
    $guide = (array) ($_POST['guide'] ?? []);
    foreach ($crit as $i => $name) {
        $name = trim(mb_substr((string) $name, 0, 120));
        if ($name !== '') {
            $rubric[] = ['criterion' => $name, 'points' => max(0, min(1000, (int) ($pts[$i] ?? 0))), 'guide' => trim(mb_substr((string) ($guide[$i] ?? ''), 0, 300))];
        }
    }
    $max = $rubric ? array_sum(array_column($rubric, 'points')) : max(1, min(1000, post_int('max_points', 100)));
    $f = [
        'title' => mb_substr(post_str('title'), 0, 200), 'brief' => mb_substr((string) ($_POST['brief'] ?? ''), 0, 100000),
        'submission_types' => implode(',', $types), 'max_points' => $max,
        'pass_points' => max(0, min($max, post_int('pass_points', (int) ceil($max / 2)))),
        'due_offset_days' => max(0, min(365, post_int('due_offset_days', 7))),
        'rubric' => $rubric ? json_encode($rubric) : null, 'is_capstone' => isset($_POST['is_capstone']) ? 1 : 0,
    ];
    if (mb_strlen($f['title']) < 3) {
        $errors['title'] = 'Give the assignment a title.';
    }
    if (!$types) {
        $errors['types'] = 'Allow at least one way to submit.';
    }
    if ($rubric && $max <= 0) {
        $errors['rubric'] = 'Rubric points must add up to more than zero.';
    }
    if (!$errors) {
        if ($a) {
            db_run('UPDATE assignments SET title = ?, brief = ?, submission_types = ?, max_points = ?, pass_points = ?, due_offset_days = ?, rubric = ?, is_capstone = ? WHERE id = ?',
                array_merge(array_values($f), [$a['id']]));
            $aid = (int) $a['id'];
        } else {
            db_run('INSERT INTO assignments (course_id, module_id, title, brief, submission_types, max_points, pass_points, due_offset_days, rubric, is_capstone, position) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                array_merge([$cid, $module['id']], array_values($f), [module_next_position((int) $module['id'])]));
            $aid = db_last_id();
        }
        flash('success', 'Assignment saved.');
        redirect('assignment_edit?id=' . $aid);
    }
}

$v = $a ?? ['title' => '', 'brief' => '', 'submission_types' => 'text,link', 'max_points' => 100, 'pass_points' => 50, 'due_offset_days' => 7, 'rubric' => null, 'is_capstone' => 0];
$types = explode(',', (string) $v['submission_types']);
$rows = rubric_rows($v['rubric']);
while (count($rows) < 5) {
    $rows[] = ['criterion' => '', 'points' => '', 'guide' => ''];
}

portal_start(['title' => $a ? 'Edit assignment' : 'New assignment', 'area' => 'teach', 'active' => 'courses', 'me' => $me,
    'lead' => $course['title'] . ' · ' . $module['title'],
    'crumbs' => [['label' => $course['title'], 'href' => $back], ['label' => $a ? $a['title'] : 'New assignment']]]);
?>
<form method="post" class="panel" novalidate>
  <?= csrf_field() ?><input type="hidden" name="action" value="save"><?php if ($a): ?><input type="hidden" name="id" value="<?= (int) $a['id'] ?>"><?php else: ?><input type="hidden" name="module" value="<?= (int) $module['id'] ?>"><?php endif; ?>
  <div class="fgrid">
    <div class="fld full"><label for="title">Title</label><input id="title" name="title" required maxlength="200" value="<?= esc(post_str('title') ?: $v['title']) ?>"><?= field_error($errors, 'title') ?></div>
    <div class="fld full"><label for="brief">Brief</label><textarea id="brief" name="brief" rows="8"><?= esc($v['brief']) ?></textarea><small>Same HTML rules as lessons.</small></div>
    <fieldset class="fld full" style="border:0;padding:0;margin:0"><legend class="lbl" style="font-weight:600;color:var(--ink);font-size:.86rem;margin-bottom:.4rem">Learners can submit</legend>
      <div class="factions" style="margin:0">
        <?php foreach (['text' => 'A write-up', 'link' => 'A link', 'file' => 'A file'] as $k => $l): ?><label class="check"><input type="checkbox" name="types[]" value="<?= $k ?>"<?= in_array($k, $types, true) ? ' checked' : '' ?>> <?= $l ?></label><?php endforeach; ?>
      </div><?= field_error($errors, 'types') ?></fieldset>
    <div class="fld"><label for="due">Due (days after the intake starts)</label><input id="due" name="due_offset_days" type="number" min="0" max="365" value="<?= (int) $v['due_offset_days'] ?>"></div>
    <div class="fld"><label for="pp">Points to pass</label><input id="pp" name="pass_points" type="number" min="0" value="<?= (int) $v['pass_points'] ?>"><small>Total points come from the rubric below.</small></div>
    <div class="fld full"><label class="check"><input type="checkbox" name="is_capstone" value="1"<?= (int) $v['is_capstone'] ? ' checked' : '' ?>> This is the capstone (end of the line; can be published to the Showcase)</label></div>
  </div>
  <h2 style="font-size:1.05rem;margin:1.75rem 0 .75rem">Rubric</h2>
  <?= field_error($errors, 'rubric') ?>
  <div class="table-wrap"><table class="tbl">
    <thead><tr><th>Criterion</th><th style="width:110px">Points</th><th>What good looks like</th></tr></thead>
    <tbody><?php foreach ($rows as $i => $r): ?>
      <tr><td><label class="sr-only" for="c<?= $i ?>">Criterion <?= $i + 1 ?></label><input id="c<?= $i ?>" name="criterion[]" maxlength="120" value="<?= esc((string) $r['criterion']) ?>"></td>
        <td><label class="sr-only" for="p<?= $i ?>">Points</label><input id="p<?= $i ?>" name="points[]" type="number" min="0" value="<?= esc((string) $r['points']) ?>"></td>
        <td><label class="sr-only" for="g<?= $i ?>">Guide</label><input id="g<?= $i ?>" name="guide[]" maxlength="300" value="<?= esc((string) $r['guide']) ?>"></td></tr>
    <?php endforeach; ?></tbody>
  </table></div>
  <div class="factions"><button class="btn" type="submit">Save assignment</button><a class="tlink" href="<?= esc($back) ?>">Back to The Path</a></div>
</form>
<?php if ($a): ?>
  <form method="post" class="panel" data-confirm="Delete this assignment permanently?">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $a['id'] ?>"><input type="hidden" name="action" value="delete">
    <p class="small">Deleting is only possible before anyone submits.</p>
    <button class="btn btn--sm btn--danger" type="submit" style="margin-top:.8rem">Delete assignment</button>
  </form>
<?php endif; ?>
<?php portal_end(); ?>
