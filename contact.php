<?php
require_once __DIR__ . '/includes/config.php';
start_session();

$s = settings();

$page_title       = 'Contact | Start a technology project with Gravensoft Tech';
$page_description = 'Tell Gravensoft Tech what you are building, what is not working, or what you want to improve. Project enquiries for software, AI and data, IoT and digital transformation work in Kampala, Uganda and beyond.';
$page_path        = 'contact.php';

$breadcrumbs = [
    ['label' => 'Home',    'href' => ''],
    ['label' => 'Contact', 'href' => 'contact'],
];

$project_types = project_type_options();
$budgets       = budget_options();

// Pre-select a project type when arriving from a service link such as
// contact.php?type=AI+%26+Data. Anything unrecognised is simply ignored.
$requested   = get_str('type');
$preselected = '';
if ($requested !== '') {
    foreach (array_keys($project_types) as $option) {
        if (strcasecmp($option, $requested) === 0 || stripos($requested, $option) !== false) {
            $preselected = $option;
            break;
        }
    }
}

$errors = [];
$values = [
    'name' => '', 'email' => '', 'phone' => '', 'company' => '',
    'project_type' => $preselected, 'budget' => '', 'message' => '',
];
$sent = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    foreach (array_keys($values) as $field) {
        $values[$field] = post_str($field);
    }

    // --- Validation (the browser's checks are a convenience, not a gate) ---
    if ($values['name'] === '') {
        $errors['name'] = 'Please tell us your name.';
    } elseif (mb_strlen($values['name']) > 140) {
        $errors['name'] = 'That name is too long.';
    }

    if ($values['email'] === '') {
        $errors['email'] = 'We need an email address to reply to.';
    } elseif (!filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'That does not look like a valid email address.';
    }

    if ($values['phone'] !== '' && !preg_match('/^[0-9+()\s.-]{6,30}$/', $values['phone'])) {
        $errors['phone'] = 'Use digits, spaces and + ( ) - only.';
    }

    if ($values['project_type'] !== '' && !array_key_exists($values['project_type'], $project_types)) {
        $errors['project_type'] = 'Please choose one of the listed options.';
    }

    if ($values['budget'] !== '' && !in_array($values['budget'], $budgets, true)) {
        $errors['budget'] = 'Please choose one of the listed ranges.';
    }

    if ($values['message'] === '') {
        $errors['message'] = 'Tell us a little about the project.';
    } elseif (mb_strlen($values['message']) < 20) {
        $errors['message'] = 'A bit more detail would help: at least 20 characters.';
    } elseif (mb_strlen($values['message']) > 5000) {
        $errors['message'] = 'That message is longer than we can store. Please summarise.';
    }

    // Honeypot: a hidden field only an automated submission fills in.
    if (post_str('website') !== '') {
        $errors['message'] = 'Your message could not be submitted.';
    }

    if (!$errors) {
        $id = save_enquiry($values);
        if ($id > 0) {
            $_SESSION['enquiry_sent'] = true;
            redirect('contact?sent=1#enquiry');
        }
        $errors['form'] = 'We could not save your enquiry just now. Please email us directly at ' . $s['contact_email'] . '.';
    }
}

if (get_str('sent') === '1' && !empty($_SESSION['enquiry_sent'])) {
    $sent = true;
    unset($_SESSION['enquiry_sent']);
}

$extra_schema = json_ld([
    '@context'    => 'https://schema.org',
    '@type'       => 'ContactPage',
    'url'         => site_url('contact.php'),
    'name'        => 'Contact Gravensoft Tech',
    'description' => $page_description,
    'isPartOf'    => ['@id' => site_url('#website')],
    'about'       => ['@id' => site_url('#organization')],
    'mainEntity'  => [
        '@type'       => 'Organization',
        '@id'         => site_url('#organization'),
        'contactPoint' => [
            '@type'             => 'ContactPoint',
            'contactType'       => 'Project enquiries',
            'email'             => $s['contact_email'],
            'telephone'         => $s['contact_phone'],
            'areaServed'        => ['UG', 'Worldwide'],
            'availableLanguage' => 'English',
        ],
    ],
]);

require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>

<main id="main">

  <!-- ============================ HERO ============================ -->
  <section class="phero">
    <div class="wrap">
      <nav class="crumbs" aria-label="Breadcrumb">
        <a href="./">Home</a> <?= icon('chevron-right') ?> <span aria-current="page">Contact</span>
      </nav>
    </div>
  </section>

  <!-- =========================== CONTACT ========================== -->
  <section class="band band--tight" id="enquiry">
    <div class="wrap">
      <div class="contact">

        <!-- LEFT: the invitation and the facts -->
        <div class="cinfo">
          <h1 class="d1" style="max-width:12ch" data-reveal>
            Have a problem worth <span class="em">solving?</span>
          </h1>

          <p class="lede" style="margin-top:1.5rem;--reveal-delay:70ms" data-reveal>
            Tell us what you're building, what isn't working, or what you want to improve.
            If custom software is the wrong answer for it, we will say so: that
            conversation costs you nothing either way.
          </p>

          <div class="cinfo__block" data-reveal>
            <h3><?= esc($s['company_name']) ?></h3>
            <p><?= esc($s['contact_address']) ?></p>
            <p><a href="mailto:<?= esc($s['contact_email']) ?>"><?= esc($s['contact_email']) ?></a></p>
            <?php if ($s['contact_phone']): ?>
              <p><a href="tel:<?= esc(preg_replace('/\s+/', '', $s['contact_phone'])) ?>"><?= esc($s['contact_phone']) ?></a></p>
            <?php endif; ?>
          </div>

          <div class="cinfo__block" data-reveal>
            <h3>What we work on</h3>
            <ul class="cinfo__list">
              <?php foreach (get_services(false, 6) as $svc): ?>
                <li><?= esc($svc['name']) ?></li>
              <?php endforeach; ?>
            </ul>
          </div>

          <!-- Plain facts about the intake process. Nothing here promises
               a response time we have not actually committed to. -->
          <dl class="intake" data-reveal>
            <div class="intake__row">
              <dt>Project intake</dt>
              <dd><span class="intake__open">Open</span></dd>
            </div>
            <div class="intake__row">
              <dt>Location</dt>
              <dd><?= esc($s['contact_city']) ?>, <?= esc($s['contact_country']) ?></dd>
            </div>
            <div class="intake__row">
              <dt>This form is for</dt>
              <dd>Project enquiries</dd>
            </div>
            <div class="intake__row">
              <dt>Working hours</dt>
              <dd>Monday to Friday, East Africa Time</dd>
            </div>
          </dl>
        </div>

        <!-- RIGHT: the enquiry form -->
        <div>
          <?php if ($sent): ?>
            <div class="alert alert--ok" role="status">
              <strong>Enquiry received.</strong>
              It has been recorded and is waiting in our project inbox. We reply to
              enquiries in the order they arrive: if it is urgent, email
              <a href="mailto:<?= esc($s['contact_email']) ?>"><?= esc($s['contact_email']) ?></a> directly.
            </div>
          <?php endif; ?>

          <?php if (!empty($errors)): ?>
            <div class="alert alert--error" role="alert">
              <strong>Please check the form.</strong>
              <?php if (isset($errors['form'])): ?>
                <p><?= esc($errors['form']) ?></p>
              <?php else: ?>
                <ul>
                  <?php foreach ($errors as $message): ?><li><?= esc($message) ?></li><?php endforeach; ?>
                </ul>
              <?php endif; ?>
            </div>
          <?php endif; ?>

          <form class="form" method="post" action="contact#enquiry" data-validate novalidate>
            <?= csrf_field() ?>

            <!-- Honeypot: hidden from people, tempting to bots -->
            <div style="position:absolute;left:-9999px" aria-hidden="true">
              <label for="website">Website</label>
              <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
            </div>

            <div class="form__grid">

              <div class="field<?= isset($errors['name']) ? ' has-error' : '' ?>">
                <label for="name">Name <span class="req">*</span></label>
                <input type="text" id="name" name="name" required autocomplete="name"
                       value="<?= esc($values['name']) ?>" placeholder="Your name">
                <?php if (isset($errors['name'])): ?><span class="field__error"><?= esc($errors['name']) ?></span><?php endif; ?>
              </div>

              <div class="field<?= isset($errors['email']) ? ' has-error' : '' ?>">
                <label for="email">Email <span class="req">*</span></label>
                <input type="email" id="email" name="email" required autocomplete="email"
                       value="<?= esc($values['email']) ?>" placeholder="you@organisation.com">
                <?php if (isset($errors['email'])): ?><span class="field__error"><?= esc($errors['email']) ?></span><?php endif; ?>
              </div>

              <div class="field<?= isset($errors['phone']) ? ' has-error' : '' ?>">
                <label for="phone">Phone</label>
                <input type="tel" id="phone" name="phone" autocomplete="tel"
                       value="<?= esc($values['phone']) ?>" placeholder="+256 …">
                <?php if (isset($errors['phone'])): ?><span class="field__error"><?= esc($errors['phone']) ?></span><?php endif; ?>
              </div>

              <div class="field">
                <label for="company">Company / organisation</label>
                <input type="text" id="company" name="company" autocomplete="organization"
                       value="<?= esc($values['company']) ?>" placeholder="Optional">
              </div>

              <fieldset class="field form__group--full" style="border:0;padding:0;margin:0">
                <legend style="font-size:0.85rem;font-weight:500;color:var(--ink-2);margin-bottom:0.65rem;padding:0">
                  What kind of project is it?
                </legend>
                <div class="ptype">
                  <?php foreach ($project_types as $label => $hint): ?>
                    <?php $id = 'ptype-' . slugify($label); ?>
                    <label class="ptype__opt" for="<?= esc($id) ?>">
                      <input type="radio" id="<?= esc($id) ?>" name="project_type" value="<?= esc($label) ?>"
                             <?= $values['project_type'] === $label ? 'checked' : '' ?>>
                      <span><?= esc($label) ?><small><?= esc($hint) ?></small></span>
                    </label>
                  <?php endforeach; ?>
                </div>
              </fieldset>

              <fieldset class="field form__group--full" style="border:0;padding:0;margin:0">
                <legend style="font-size:0.85rem;font-weight:500;color:var(--ink-2);margin-bottom:0.65rem;padding:0">
                  Budget range <span style="color:var(--ink-3);font-weight:400">: optional, and it does not decide whether we reply</span>
                </legend>
                <div class="ptype budget">
                  <?php foreach ($budgets as $range): ?>
                    <?php $id = 'budget-' . slugify($range); ?>
                    <label class="ptype__opt" for="<?= esc($id) ?>">
                      <input type="radio" id="<?= esc($id) ?>" name="budget" value="<?= esc($range) ?>"
                             <?= $values['budget'] === $range ? 'checked' : '' ?>>
                      <span><?= esc($range) ?></span>
                    </label>
                  <?php endforeach; ?>
                </div>
              </fieldset>

              <div class="field form__group--full<?= isset($errors['message']) ? ' has-error' : '' ?>">
                <label for="message">The project <span class="req">*</span></label>
                <textarea id="message" name="message" required rows="7"
                          placeholder="What are you trying to do, and what is getting in the way? Existing systems, rough timeline and anything you have already tried are all useful."><?= esc($values['message']) ?></textarea>
                <?php if (isset($errors['message'])): ?>
                  <span class="field__error"><?= esc($errors['message']) ?></span>
                <?php else: ?>
                  <span class="field__hint">The more specific you are, the more useful our first reply will be.</span>
                <?php endif; ?>
              </div>

            </div>

            <div style="margin-top:1.75rem; display:flex; flex-wrap:wrap; gap:1rem 1.5rem; align-items:center">
              <button type="submit" class="btn">Send project enquiry <?= icon('arrow-right') ?></button>
              <p class="prose-note" style="max-width:34ch">
                Your details are stored in our project inbox and used only to reply to
                this enquiry.
              </p>
            </div>
          </form>
        </div>

      </div>
    </div>
  </section>

  <!-- ======================= OTHER WAYS IN ======================== -->
  <section class="band band--paper band--tight">
    <div class="wrap">
      <div class="opener" data-reveal>
        <h2 class="d2">Not a project enquiry?</h2>
        <p class="opener__copy lede">Other reasons people get in touch, and where each one is best sent.</p>
      </div>
      <div class="grid-3">
        <div class="note note--maroon">
          <h3>Work with us</h3>
          <p>Send something you have built and what you would change about it, to <a href="mailto:<?= esc($s['contact_email']) ?>" style="color:var(--maroon);font-weight:600"><?= esc($s['contact_email']) ?></a>.</p>
        </div>
        <div class="note note--green">
          <h3>Partnerships</h3>
          <p>Agencies, consultancies and hardware suppliers looking for an engineering partner: the same address reaches us.</p>
        </div>
        <div class="note">
          <h3>Just curious</h3>
          <p>If you want to understand whether technology can help before committing to anything, that is a fine reason to write.</p>
        </div>
      </div>
    </div>
  </section>

</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
