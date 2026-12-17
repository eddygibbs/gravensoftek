<?php
$ADMIN_BASE = '../';
require __DIR__ . '/../includes/bootstrap.php';
require_admin($ADMIN_BASE);
require __DIR__ . '/../includes/academy.php';
$admin = academy_admin();

$l = db_one('SELECT * FROM learners WHERE id = ?', [get_int('id') ?: post_int('id')]);
if (!$l) {
    flash('error', 'Account not found.');
    redirect('learners');
}
$lid = (int) $l['id'];
$resetLink = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = post_str('action');
    if ($action === 'toggle_status') {
        $new = $l['status'] === 'disabled' ? 'active' : 'disabled';
        db_run('UPDATE learners SET status = ? WHERE id = ?', [$new, $lid]);
        audit('admin', $admin['id'], $admin['name'], 'learner.' . $new, 'learner', $lid, $l['email']);
        flash('success', $new === 'disabled' ? 'Account disabled. They are signed out on their next request.' : 'Account re-enabled.');
    } elseif ($action === 'reset') {
        $token = reset_issue($lid, $admin['id']);
        $resetLink = site_url('learn/reset.php?token=' . $token);
        audit('admin', $admin['id'], $admin['name'], 'learner.reset_issued', 'learner', $lid, $l['email']);
        if (setting('mail_enabled') === '1') {
            academy_mail($l['email'], 'Reset your Gravensoft Academy password', "Hello {$l['name']},\n\nUse this link within " . RESET_TTL_HOURS . " hours to choose a new password:\n{$resetLink}\n\nGravensoft Academy");
        }
    } elseif ($action === 'grant' && $l['role'] !== 'instructor') {
        $course = course_by_id(post_int('course'));
        $intake = $course && post_int('intake') ? db_one('SELECT id FROM intakes WHERE id = ? AND course_id = ?', [post_int('intake'), $course['id']]) : null;
        if ($course) {
            enrolment_grant($lid, $course, $intake ? (int) $intake['id'] : null, post_enum('type', ['scholarship', 'free', 'complimentary'], 'scholarship'), $admin, post_str('note'));
            flash('success', 'Access granted to ' . $course['title'] . '.');
        }
    } elseif ($action === 'cancel_enrolment') {
        $e = db_one('SELECT * FROM enrolments WHERE id = ? AND learner_id = ?', [post_int('enrolment'), $lid]);
        if ($e) {
            db_run("UPDATE enrolments SET status = 'cancelled', hold_expires_at = NULL WHERE id = ?", [$e['id']]);
            audit('admin', $admin['id'], $admin['name'], 'enrolment.cancelled', 'enrolment', (int) $e['id'], $l['email']);
            flash('success', 'Enrolment cancelled.');
        }
    }
    if ($action !== 'reset') {
        redirect('learner?id=' . $lid);
    }
    $l = db_one('SELECT * FROM learners WHERE id = ?', [$lid]);
}

$teaching = $l['role'] === 'instructor';
$taught = $teaching ? db_all("SELECT c.title, c.status, (SELECT COUNT(*) FROM enrolments e WHERE e.course_id = c.id AND e.status IN ('active','completed')) AS learners FROM courses c WHERE c.instructor_id = ? ORDER BY c.title", [$lid]) : [];
$enrolments = learner_enrolments($lid);
$payments = db_all('SELECT p.*, c.title FROM payments p JOIN courses c ON c.id = p.course_id WHERE p.learner_id = ? ORDER BY p.created_at DESC LIMIT 20', [$lid]);
$courses = db_all("SELECT id, title FROM courses WHERE status = 'published' ORDER BY title");
$intakes = db_all("SELECT i.id, i.name, i.course_id FROM intakes i WHERE i.status = 'scheduled' AND i.ends_on >= ? ORDER BY i.starts_on", [today_sql()]);

$admin_title = $l['name'];
$admin_lead = $l['email'] . ($l['phone'] ? ' · ' . $l['phone'] : '') . ' · joined ' . format_date($l['created_at'], 'j M Y');
$crumbs = [['label' => 'Academy', 'href' => './'], $teaching ? ['label' => 'Instructors', 'href' => 'instructors'] : ['label' => 'Learners', 'href' => 'learners'], ['label' => $l['name']]];
require __DIR__ . '/../includes/header.php';
?>
<?php if ($resetLink): ?>
  <div class="alert alert-success"><strong>One-time reset link</strong> (valid <?= RESET_TTL_HOURS ?> hours, shown only now<?= setting('mail_enabled') === '1' ? ', also emailed' : '' ?>). Send it to the learner on a channel you trust:
    <input class="form-control form-control-sm mt-2" readonly value="<?= esc($resetLink) ?>" aria-label="Reset link"></div>
<?php endif; ?>
<div class="row g-3">
  <div class="col-lg-8">
    <?php if ($teaching): ?>
    <section class="a-card"><div class="a-card__head"><h2>Courses taught</h2></div>
      <div class="table-responsive"><table class="table a-table align-middle mb-0"><tbody>
        <?php foreach ($taught as $c): ?><tr><td><span class="a-table__title"><?= esc($c['title']) ?></span></td><td><?= academy_badge($c['status']) ?></td><td class="text-end small"><?= (int) $c['learners'] ?> learners</td></tr><?php endforeach; ?>
        <?php if (!$taught): ?><tr><td class="text-muted small">No courses yet.</td></tr><?php endif; ?>
      </tbody></table></div></section>
    <?php else: ?>
    <section class="a-card"><div class="a-card__head"><h2>Enrolments</h2></div>
      <div class="table-responsive"><table class="table a-table align-middle mb-0"><thead><tr><th>Course</th><th>Status</th><th>Access</th><th class="text-end">Progress</th><th></th></tr></thead><tbody>
        <?php foreach ($enrolments as $e): ?><tr><td><span class="a-table__title"><?= esc($e['title']) ?></span><span class="a-table__sub"><?= esc((string) $e['intake_name']) ?></span></td><td><?= academy_badge($e['status']) ?></td>
          <td class="small"><?= esc(ucfirst($e['access_type'])) ?><?= $e['access_until'] ? ' · until ' . esc(format_date($e['access_until'], 'j M Y')) : '' ?></td><td class="text-end"><?= (int) $e['progress_pct'] ?>%</td>
          <td class="text-end"><?php if (!in_array($e['status'], ['cancelled', 'completed'], true)): ?><form method="post" data-confirm="Cancel this enrolment? The learner loses access."><?= csrf_field() ?><input type="hidden" name="id" value="<?= $lid ?>"><input type="hidden" name="action" value="cancel_enrolment"><input type="hidden" name="enrolment" value="<?= (int) $e['id'] ?>"><button class="btn btn-sm btn-outline-secondary" type="submit">Cancel</button></form><?php endif; ?></td></tr><?php endforeach; ?>
        <?php if (!$enrolments): ?><tr><td colspan="5" class="text-muted small">No enrolments.</td></tr><?php endif; ?>
      </tbody></table></div></section>
    <section class="a-card mt-3"><div class="a-card__head"><h2>Payments</h2></div>
      <div class="table-responsive"><table class="table a-table align-middle mb-0"><tbody>
        <?php foreach ($payments as $p): ?><tr><td><?= esc($p['title']) ?><span class="a-table__sub"><?= esc(pay_method_label($p['method'])) ?> · <?= esc((string) $p['txn_ref']) ?></span></td><td><?= academy_badge($p['status']) ?></td><td class="text-end"><?= esc(ugx((int) $p['amount_ugx'])) ?></td><td class="text-end small text-muted"><?= esc(format_date($p['created_at'], 'j M Y')) ?></td></tr><?php endforeach; ?>
        <?php if (!$payments): ?><tr><td class="text-muted small">No payments.</td></tr><?php endif; ?>
      </tbody></table></div></section>
    <?php endif; ?>
  </div>
  <div class="col-lg-4">
    <section class="a-card"><div class="a-card__head"><h2>Account</h2><?= academy_badge($l['status']) ?></div><div class="a-card__body d-grid gap-2">
      <p class="small mb-1"><?= $teaching ? 'Instructor account' : 'Learner account' ?> · last sign-in <?= $l['last_login_at'] ? esc(time_ago($l['last_login_at'])) : 'never' ?></p>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $lid ?>"><input type="hidden" name="action" value="reset"><button class="btn btn-outline-secondary w-100" type="submit"><i class="bi bi-key me-1"></i>Issue password reset link</button></form>
      <form method="post" data-confirm="<?= $l['status'] === 'disabled' ? 'Re-enable this account?' : 'Disable this account? They will be signed out.' ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $lid ?>"><input type="hidden" name="action" value="toggle_status"><button class="btn btn-outline-<?= $l['status'] === 'disabled' ? 'success' : 'danger' ?> w-100" type="submit"><?= $l['status'] === 'disabled' ? 'Enable account' : 'Disable account' ?></button></form>
    </div></section>
    <?php if (!$teaching): ?>
    <section class="a-card mt-3"><div class="a-card__head"><h2>Grant access</h2></div>
      <form class="a-card__body" method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $lid ?>"><input type="hidden" name="action" value="grant">
        <label class="form-label small" for="gc">Course</label><select class="form-select mb-2" id="gc" name="course" required><?php foreach ($courses as $c): ?><option value="<?= (int) $c['id'] ?>"><?= esc($c['title']) ?></option><?php endforeach; ?></select>
        <label class="form-label small" for="gi">Intake</label><select class="form-select mb-2" id="gi" name="intake"><option value="">No specific intake</option><?php foreach ($intakes as $in): ?><option value="<?= (int) $in['id'] ?>"><?= esc($in['name']) ?>: <?= esc((string) (array_column($courses, 'title', 'id')[$in['course_id']] ?? '')) ?></option><?php endforeach; ?></select>
        <label class="form-label small" for="gt">Type</label><select class="form-select mb-2" id="gt" name="type"><option value="scholarship">Scholarship</option><option value="free">Free</option><option value="complimentary">Complimentary</option></select>
        <label class="form-label small" for="gn">Note</label><input class="form-control mb-2" id="gn" name="note" maxlength="300">
        <button class="btn btn-primary w-100" type="submit">Grant access</button></form></section>
    <?php endif; ?>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
