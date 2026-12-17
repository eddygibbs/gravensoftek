<?php
/**
 * Instructors: the only place an instructor account is created.
 * Instructor accounts are teaching-only and separate from learner
 * accounts. A new instructor gets a one-time link to choose a password.
 */
$ADMIN_BASE = '../';
require __DIR__ . '/../includes/bootstrap.php';
require_admin($ADMIN_BASE);
require __DIR__ . '/../includes/academy.php';
$admin = academy_admin();

$errors = [];
$values = ['name' => '', 'email' => '', 'phone' => '', 'headline' => '', 'expertise' => ''];
$created = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    if (post_str('action') === 'create') {
        foreach (array_keys($values) as $k) {
            $values[$k] = post_str($k);
        }
        [$id, $errors] = instructor_create($values, $admin['id'], $admin['name']);
        if ($id) {
            $link = site_url('learn/reset.php?token=' . reset_issue($id, $admin['id']));
            $mailed = setting('mail_enabled') === '1' && academy_mail(mb_strtolower(trim($values['email'])), 'Your Gravensoft Academy instructor account',
                "Hello {$values['name']},\n\nAn instructor account has been created for you on Gravensoft Academy.\n"
                . 'Use this link within ' . RESET_TTL_HOURS . " hours to choose your password:\n{$link}\n\n"
                . 'Then sign in at ' . site_url('learn/login') . " to open your studio.\n\nGravensoft Academy");
            $created = ['name' => $values['name'], 'link' => $link, 'mailed' => $mailed];
            $values = array_map(static fn(): string => '', $values);
        }
    }
}

$instructors = db_all(
    "SELECT l.id, l.name, l.email, l.headline, l.status, l.last_login_at, l.created_at,
            (SELECT COUNT(*) FROM courses c WHERE c.instructor_id = l.id) AS courses,
            (SELECT COUNT(*) FROM courses c WHERE c.instructor_id = l.id AND c.status = 'published') AS live,
            (SELECT COUNT(*) FROM enrolments e JOIN courses c ON c.id = e.course_id WHERE c.instructor_id = l.id AND e.status IN ('active','completed')) AS learners
     FROM learners l WHERE l.role = 'instructor' ORDER BY l.status = 'disabled', l.name"
);

$admin_title = 'Instructors';
$admin_lead = 'Instructor accounts are created here only. They are teaching-only and separate from learner accounts.';
$crumbs = [['label' => 'Academy', 'href' => './'], ['label' => 'Instructors']];
require __DIR__ . '/../includes/header.php';
$err = static fn(string $k): string => isset($errors[$k]) ? '<div class="invalid-feedback d-block">' . esc($errors[$k]) . '</div>' : '';
?>
<?php if ($created): ?>
  <div class="alert alert-success"><strong><?= esc($created['name']) ?> can now teach.</strong>
    One-time link to choose a password (valid <?= RESET_TTL_HOURS ?> hours, shown only now<?= $created['mailed'] ? ', also emailed' : '' ?>). Send it on a channel you trust:
    <input class="form-control form-control-sm mt-2" readonly value="<?= esc($created['link']) ?>" aria-label="Set-password link"></div>
<?php endif; ?>
<div class="row g-3">
  <div class="col-lg-8"><section class="a-card">
    <div class="table-responsive"><table class="table a-table align-middle">
      <thead><tr><th>Instructor</th><th>Courses</th><th class="text-end">Learners</th><th>Status</th><th>Last sign-in</th><th class="text-end"></th></tr></thead>
      <tbody><?php foreach ($instructors as $t): ?>
        <tr><td><a class="a-table__title" href="learner?id=<?= (int) $t['id'] ?>"><?= esc($t['name']) ?></a><span class="a-table__sub"><?= esc($t['email']) ?><?= $t['headline'] ? ' · ' . esc($t['headline']) : '' ?></span></td>
          <td class="small"><?= (int) $t['live'] ?> live<?= (int) $t['courses'] > (int) $t['live'] ? ' · ' . ((int) $t['courses'] - (int) $t['live']) . ' other' : '' ?></td>
          <td class="text-end"><?= (int) $t['learners'] ?></td>
          <td><?= academy_badge($t['status']) ?></td>
          <td><span class="a-table__sub"><?= $t['last_login_at'] ? esc(time_ago($t['last_login_at'])) : 'Never' ?></span></td>
          <td><div class="a-table__actions"><a class="btn btn-outline-secondary" href="learner?id=<?= (int) $t['id'] ?>">Open</a></div></td></tr>
      <?php endforeach; ?></tbody>
    </table></div>
    <?php if (!$instructors): ?><div class="a-empty"><i class="bi bi-person-workspace"></i><p>No instructors yet.</p></div><?php endif; ?>
  </section>
  <p class="small text-muted mt-2">Teaching enquiries from the public Teach page arrive in <a href="../messages/">Messages</a>.</p></div>

  <div class="col-lg-4"><section class="a-card"><div class="a-card__head"><h2>Add instructor</h2></div>
    <form class="a-card__body" method="post" novalidate><?= csrf_field() ?><input type="hidden" name="action" value="create">
      <label class="form-label small" for="in">Full name</label><input class="form-control mb-2<?= isset($errors['name']) ? ' is-invalid' : '' ?>" id="in" name="name" required maxlength="120" value="<?= esc($values['name']) ?>"><?= $err('name') ?>
      <label class="form-label small" for="ie">Email (used to sign in)</label><input class="form-control mb-2<?= isset($errors['email']) ? ' is-invalid' : '' ?>" id="ie" name="email" type="email" required maxlength="190" value="<?= esc($values['email']) ?>"><?= $err('email') ?>
      <label class="form-label small" for="ip">Phone</label><input class="form-control mb-2<?= isset($errors['phone']) ? ' is-invalid' : '' ?>" id="ip" name="phone" type="tel" maxlength="40" value="<?= esc($values['phone']) ?>"><?= $err('phone') ?>
      <label class="form-label small" for="ih">Headline</label><input class="form-control mb-2" id="ih" name="headline" maxlength="160" placeholder="e.g. Embedded systems engineer" value="<?= esc($values['headline']) ?>">
      <label class="form-label small" for="ix">Areas they teach</label><input class="form-control mb-3" id="ix" name="expertise" maxlength="300" placeholder="e.g. ESP32, MQTT, robotics" value="<?= esc($values['expertise']) ?>">
      <button class="btn btn-primary w-100" type="submit">Create instructor account</button>
      <p class="small text-muted mt-2 mb-0">You get a one-time link to send them, so they choose their own password.</p></form></section></div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
