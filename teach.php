<?php
/**
 * Teach with Gravensoft: who we look for, what instructors do, and an
 * enquiry form. The form creates NO account: it lands in the admin's
 * Messages. Instructor accounts are created by an admin only
 * (Admin > Academy > Instructors) and are separate from learner accounts.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/academy/bootstrap.php';

if (!academy_ready()) {
    http_response_code(503);
    exit('The Academy is not set up yet.');
}

start_session();
academy_send_headers(false);
header('Cache-Control: private, no-store');

$me = current_learner();
$errors = [];
$values = ['name' => (string) ($me['name'] ?? ''), 'email' => (string) ($me['email'] ?? ''), 'phone' => (string) ($me['phone'] ?? ''), 'expertise' => '', 'note' => ''];

if (is_post()) {
    if (!csrf_valid($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        exit('Security check failed. Please go back, reload the page and try again.');
    }
    foreach (['name' => 120, 'email' => 190, 'phone' => 40, 'expertise' => 300, 'note' => 3000] as $k => $max) {
        $values[$k] = mb_substr(trim(post_str($k)), 0, $max);
    }
    if (post_str('website') !== '') {
        redirect('teach?sent=1#apply');   // honeypot: behave as if it worked, store nothing
    }
    if (mb_strlen($values['name']) < 2) {
        $errors['name'] = 'Enter your full name.';
    }
    if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Enter a valid email address so we can reply.';
    }
    if ($values['phone'] !== '' && preg_match('/^[+0-9 ()-]{7,20}$/', $values['phone']) !== 1) {
        $errors['phone'] = 'Enter a valid phone number, e.g. 0772 123 456.';
    }
    if (mb_strlen($values['expertise']) < 2) {
        $errors['expertise'] = 'List at least one area you would teach.';
    }
    if (mb_strlen($values['note']) < 40) {
        $errors['note'] = 'Tell us a little more about what you would teach (at least 40 characters).';
    }
    if (!isset($_POST['terms'])) {
        $errors['terms'] = 'Please confirm we may use these details to review your enquiry.';
    }
    if (!$errors && !rate_limit_hit('teach-enquiry-ip:' . client_ip(), 5, 3600)) {
        $errors['form'] = 'Too many enquiries were sent from this connection. Please try again later.';
    }
    if (!$errors) {
        $id = save_enquiry([
            'name' => $values['name'], 'email' => mb_strtolower($values['email']), 'phone' => $values['phone'],
            'company' => '', 'project_type' => 'Teaching enquiry', 'budget' => '',
            'message' => "Areas they would teach: {$values['expertise']}\n\n{$values['note']}",
        ]);
        if ($id > 0) {
            $_SESSION['teach_sent'] = true;
            redirect('teach?sent=1#apply');
        }
        $errors['form'] = 'We could not save your enquiry just now. Please try again in a moment.';
    }
}

$sent = get_str('sent') === '1' && !empty($_SESSION['teach_sent']);
unset($_SESSION['teach_sent']);
$state = $me && is_instructor($me) ? 'instructor' : 'form';

$page_title       = 'Teach with Gravensoft | Gravensoft Academy';
$wa_context       = 'teaching on the Academy';
$page_description = 'Working engineers and designers teach cohort courses on Gravensoft Academy: live studios, reviewed assignments and real capstones. Here is who we look for and how to get started.';
$page_path        = 'teach.php';
$extra_css        = ['assets/css/academy.css'];
$breadcrumbs = [
    ['label' => 'Home', 'href' => ''],
    ['label' => 'Academy', 'href' => 'academy'],
    ['label' => 'Teach', 'href' => 'teach'],
];

$instructors = db_all(
    "SELECT l.name, l.headline, COUNT(c.id) AS courses
       FROM learners l JOIN courses c ON c.instructor_id = l.id AND c.status = 'published'
      WHERE l.role = 'instructor' AND l.status = 'active'
      GROUP BY l.id ORDER BY courses DESC, l.name"
);

require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';

$fieldErr = static fn(string $k): string => isset($errors[$k]) ? '<span class="field__error">' . esc($errors[$k]) . '</span>' : '';
?>

<main id="main">

  <!-- ============================ HERO ============================ -->
  <section class="phero teach-hero">
    <div class="wrap">
      <nav class="crumbs" aria-label="Breadcrumb">
        <a href="./">Home</a> <?= icon('chevron-right') ?> <a href="academy">Academy</a> <?= icon('chevron-right') ?> <span aria-current="page">Teach</span>
      </nav>
      <div class="phero__grid">
        <div>
          <h1 class="d1 phero__title" data-reveal>Teach what you have <span class="em">shipped.</span></h1>
          <p class="lede" style="margin-top:1.5rem" data-reveal>
            Academy courses are taught by people who build software, devices and data systems
            for a living. If you can show the work, we would like to hear what you would teach.
          </p>
          <div class="hero__cta" data-reveal>
            <a href="#apply" class="btn"><?= $state === 'instructor' ? 'Open your studio' : 'Tell us what you would teach' ?> <?= icon('arrow-right') ?></a>
            <a href="academy" class="tlink">See current courses <?= icon('arrow-up-right') ?></a>
          </div>
        </div>
        <aside class="teach-roll" data-reveal style="--reveal-delay:120ms" aria-label="Who teaches now">
          <p class="teach-roll__label">Teaching now</p>
          <?php foreach ($instructors as $t): ?>
            <div class="teach-roll__row">
              <span class="teach-roll__mono"><?= esc(initials($t['name'])) ?></span>
              <span><strong><?= esc($t['name']) ?></strong><small><?= esc((string) $t['headline']) ?></small></span>
              <em><?= (int) $t['courses'] ?> <?= (int) $t['courses'] === 1 ? 'course' : 'courses' ?></em>
            </div>
          <?php endforeach; ?>
          <p class="teach-roll__foot">Every course runs in small intakes with a weekly live studio.</p>
        </aside>
      </div>
    </div>
  </section>

  <!-- ====================== WHO WE LOOK FOR ======================= -->
  <section class="band band--paper">
    <div class="wrap">
      <div class="opener" data-reveal>
        <h2 class="d2">Who we look for.</h2>
        <p class="opener__copy lede">Not titles or certificates. We look for evidence that you build things and can explain why they work.</p>
      </div>
      <div class="looks">
        <div class="look tone-maroon" data-reveal><span class="trule"></span><h3>You ship real work</h3><p>Systems in production, devices in the field, products people use. Links beat descriptions.</p></div>
        <div class="look tone-green" data-reveal style="--reveal-delay:70ms"><span class="trule"></span><h3>You can explain the why</h3><p>Trade-offs, failures and the decision behind the code. That is what learners cannot get from a video.</p></div>
        <div class="look tone-amber" data-reveal style="--reveal-delay:140ms"><span class="trule"></span><h3>You review carefully</h3><p>Every submission gets written feedback from a person. Patience with beginners matters as much as depth.</p></div>
        <div class="look tone-ink" data-reveal style="--reveal-delay:210ms"><span class="trule"></span><h3>You teach for this market</h3><p>Mobile money, patchy connectivity, mid-range phones. Examples that make sense in Kampala, not only in San Francisco.</p></div>
      </div>
    </div>
  </section>

  <!-- ===================== WHAT INSTRUCTORS DO ===================== -->
  <section class="band band--maroon">
    <div class="wrap">
      <div class="opener" data-reveal>
        <h2 class="d2">What instructors do.</h2>
        <p class="opener__copy lede">The platform handles payments, intakes, certificates and reminders. You handle the teaching.</p>
      </div>
      <div class="method" data-reveal>
        <div class="method__item"><span class="method__n">01</span><h3>Build a course on The Path</h3><p>Modules, lessons, assignments and a capstone, in the instructor studio. Video, notes and downloads per lesson.</p></div>
        <div class="method__item"><span class="method__n">02</span><h3>Run a weekly live studio</h3><p>On your own Google Meet, Zoom or Teams link, set once per intake. Learners join from the portal and their attendance is recorded. You attach the recording and slides afterwards.</p></div>
        <div class="method__item"><span class="method__n">03</span><h3>Review every submission</h3><p>Rubrics, written feedback and resubmissions. The grading queue shows what is waiting and for how long.</p></div>
        <div class="method__item"><span class="method__n">04</span><h3>Sign off the capstone</h3><p>A passed capstone issues a verifiable certificate and, with the learner's consent, a place in the Showcase.</p></div>
      </div>
    </div>
  </section>

  <!-- ============================ APPLY =========================== -->
  <section class="band" id="apply">
    <div class="wrap">
      <div class="apply">
        <div class="apply__side" data-reveal>
          <h2 class="d2">How it works.</h2>
          <ol class="apply__steps">
            <li><strong>Send the form</strong><span>It goes straight to the Academy team. No account is created.</span></li>
            <li><strong>A conversation</strong><span>Someone from the team looks at your work and talks to you about the course you would run.</span></li>
            <li><strong>Your instructor account</strong><span>If we go ahead, we set up an instructor account for you and send a link to choose your password. It is separate from any learner account.</span></li>
            <li><strong>Build, review, publish</strong><span>Draft the course in the studio. We review it with you, set the first intake and open enrolment.</span></li>
          </ol>
        </div>

        <div class="apply__form" data-reveal style="--reveal-delay:80ms">
          <?php if ($sent): ?>
            <div class="apply__state" role="status">
              <span class="chip chip--real">Received</span>
              <h3>Thank you. Your enquiry is with the Academy team.</h3>
              <p>We read every one and reply by email, usually within a week.</p>
            </div>
          <?php elseif ($state === 'instructor'): ?>
            <div class="apply__state">
              <h3>You already teach on the Academy.</h3>
              <p>Your courses, grading queue and live sessions are in the studio.</p>
              <a class="btn" href="learn/teach/">Open the studio <?= icon('arrow-right') ?></a>
            </div>
          <?php else: ?>
            <?php if (isset($errors['form'])): ?>
              <div class="alert alert--error" role="alert"><?= esc($errors['form']) ?></div>
            <?php elseif ($errors): ?>
              <div class="alert alert--error" role="alert"><strong>Please check the form.</strong></div>
            <?php endif; ?>
            <form class="form" method="post" action="teach#apply" novalidate>
              <?= csrf_field() ?>
              <div style="position:absolute;left:-9999px" aria-hidden="true">
                <label for="website">Website</label><input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
              </div>
              <div class="form__grid">
                <div class="field form__group--full<?= isset($errors['name']) ? ' has-error' : '' ?>">
                  <label for="name">Full name <span class="req">*</span></label>
                  <input type="text" id="name" name="name" required autocomplete="name" value="<?= esc($values['name']) ?>">
                  <?= $fieldErr('name') ?>
                </div>
                <div class="field<?= isset($errors['email']) ? ' has-error' : '' ?>">
                  <label for="email">Email <span class="req">*</span></label>
                  <input type="email" id="email" name="email" required autocomplete="email" value="<?= esc($values['email']) ?>">
                  <?= $fieldErr('email') ?>
                </div>
                <div class="field<?= isset($errors['phone']) ? ' has-error' : '' ?>">
                  <label for="phone">Phone</label>
                  <input type="tel" id="phone" name="phone" autocomplete="tel" placeholder="0772 123 456" value="<?= esc($values['phone']) ?>">
                  <?= $fieldErr('phone') ?>
                </div>
                <div class="field form__group--full<?= isset($errors['expertise']) ? ' has-error' : '' ?>">
                  <label for="expertise">Areas you would teach <span class="req">*</span></label>
                  <input type="text" id="expertise" name="expertise" required maxlength="300" placeholder="e.g. Django, PostgreSQL, payment integrations" value="<?= esc($values['expertise']) ?>">
                  <?= isset($errors['expertise']) ? $fieldErr('expertise') : '<span class="field__hint">Separate them with commas.</span>' ?>
                </div>
                <div class="field form__group--full<?= isset($errors['note']) ? ' has-error' : '' ?>">
                  <label for="note">What would you teach, and what have you built? <span class="req">*</span></label>
                  <textarea id="note" name="note" rows="7" required minlength="40" placeholder="The course you have in mind, who it is for, and links to work you can show."><?= esc($values['note']) ?></textarea>
                  <?= isset($errors['note']) ? $fieldErr('note') : '<span class="field__hint">Links to work you can show are the most useful thing you can include.</span>' ?>
                </div>
                <div class="field form__group--full<?= isset($errors['terms']) ? ' has-error' : '' ?>">
                  <label class="check"><input type="checkbox" name="terms" value="1"<?= isset($_POST['terms']) ? ' checked' : '' ?>> The Academy team may use these details to review my enquiry and contact me.</label>
                  <?= $fieldErr('terms') ?>
                </div>
              </div>
              <div style="margin-top:1.75rem">
                <button type="submit" class="btn">Send enquiry <?= icon('arrow-right') ?></button>
              </div>
            </form>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </section>

</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
