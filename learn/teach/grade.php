<?php
declare(strict_types=1);

$BASE = '../';
require __DIR__ . '/../includes/init.php';
$me = require_instructor('../');

$s = db_one(
    'SELECT s.*, a.title, a.brief, a.rubric, a.max_points, a.pass_points, a.is_capstone, c.instructor_id, c.title AS course_title, c.id AS cid, l.name, l.email
     FROM submissions s JOIN assignments a ON a.id = s.assignment_id JOIN courses c ON c.id = s.course_id JOIN learners l ON l.id = s.learner_id
     WHERE s.id = ?',
    [get_int('id') ?: post_int('id')]
);
if (!$s || (int) $s['instructor_id'] !== (int) $me['id']) {
    http_response_code(404);
    exit('Submission not found.');
}
$error = null;
if (is_post()) {
    portal_require_post_csrf();
    $error = submission_review((int) $s['id'], $me, post_str('decision') === 'revise' ? 'revise' : 'grade',
        array_map('intval', (array) ($_POST['score'] ?? [])), post_str('feedback'));
    if ($error === null) {
        flash('success', 'Feedback sent to ' . $s['name'] . '.');
        $next = db_value("SELECT s.id FROM submissions s JOIN courses c ON c.id = s.course_id WHERE c.instructor_id = ? AND s.status = 'submitted' ORDER BY s.submitted_at LIMIT 1", [$me['id']]);
        redirect($next ? 'grade.php?id=' . (int) $next : 'grading.php');
    }
}
$rubric = rubric_rows($s['rubric']);
$scores = json_decode((string) $s['rubric_scores'], true) ?: [];
$history = db_all('SELECT * FROM submissions WHERE assignment_id = ? AND learner_id = ? AND id <> ? ORDER BY attempt DESC', [$s['assignment_id'], $s['learner_id'], $s['id']]);

portal_start(['title' => $s['title'], 'area' => 'teach', 'active' => 'grading', 'me' => $me,
    'lead' => $s['name'] . ' · ' . $s['course_title'] . ' · attempt ' . (int) $s['attempt'],
    'crumbs' => [['label' => 'Grading', 'href' => 'grading'], ['label' => $s['name']]]]);
?>
<?php if ($error): ?><div class="flash flash--error" role="alert"><?= esc($error) ?></div><?php endif; ?>
<div class="cols">
  <div>
    <section class="panel">
      <div class="panel__head"><h2>Submission</h2><span class="small muted"><?= esc(date('j M Y, H:i', strtotime($s['submitted_at']))) ?></span></div>
      <?php if ($s['body']): ?><div class="prose" style="white-space:pre-line;font-size:.95rem"><?= esc($s['body']) ?></div><?php endif; ?>
      <?php if ($s['link_url']): ?><p style="margin-top:.75rem"><a class="tlink" href="<?= esc($s['link_url']) ?>" target="_blank" rel="noopener nofollow"><?= esc($s['link_url']) ?> <?= icon('arrow-up-right') ?></a></p><?php endif; ?>
      <?php if ($s['file_key']): ?><p style="margin-top:.75rem"><a class="tlink" href="../download?submission=<?= (int) $s['id'] ?>"><?= icon('arrow-down') ?> <?= esc($s['file_name']) ?></a></p><?php endif; ?>
    </section>
    <?php foreach ($history as $h): ?>
      <details class="panel"><summary style="cursor:pointer;font-weight:600;color:var(--ink)">Attempt <?= (int) $h['attempt'] ?> · <?= $h['status'] === 'graded' ? 'graded ' . (int) $h['grade'] : esc($h['status']) ?></summary>
        <p style="white-space:pre-line;margin-top:.75rem"><?= esc((string) $h['body']) ?></p>
        <?php if ($h['feedback']): ?><div class="reply" style="margin-left:0"><p><?= esc($h['feedback']) ?></p></div><?php endif; ?></details>
    <?php endforeach; ?>
    <details class="panel"><summary style="cursor:pointer;font-weight:600;color:var(--ink)">The brief</summary><div class="prose" style="margin-top:.75rem"><?= safe_html($s['brief']) ?></div></details>
  </div>

  <form method="post" class="panel" novalidate>
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
    <div class="panel__head"><h2>Review</h2><?= status_chip($s['status']) ?></div>
    <?php if ($rubric): ?>
      <div class="fgrid fgrid--1">
        <?php foreach ($rubric as $i => $r): ?>
          <div class="fld"><label for="sc<?= $i ?>"><?= esc($r['criterion']) ?> <span class="muted">/ <?= (int) $r['points'] ?></span></label>
            <input id="sc<?= $i ?>" name="score[]" type="number" min="0" max="<?= (int) $r['points'] ?>" value="<?= esc((string) ($scores[$i] ?? '')) ?>">
            <?php if ($r['guide']): ?><small><?= esc($r['guide']) ?></small><?php endif; ?></div>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="fld"><label for="sc0">Grade <span class="muted">/ <?= (int) $s['max_points'] ?></span></label><input id="sc0" name="score[]" type="number" min="0" max="<?= (int) $s['max_points'] ?>" value="<?= esc((string) $s['grade']) ?>"></div>
    <?php endif; ?>
    <p class="small muted" style="margin:.6rem 0 1rem">Pass mark: <?= (int) $s['pass_points'] ?> of <?= (int) $s['max_points'] ?>.</p>
    <div class="fld"><label for="feedback">Feedback to <?= esc(strtok($s['name'], ' ')) ?></label><textarea id="feedback" name="feedback" rows="8" required><?= esc(post_str('feedback') ?: (string) $s['feedback']) ?></textarea></div>
    <div class="factions">
      <button class="btn" name="decision" value="grade" type="submit">Send grade</button>
      <button class="btn btn--ghost" name="decision" value="revise" type="submit">Ask for a revision</button>
    </div>
  </form>
</div>
<?php portal_end(); ?>
