<?php
require_once __DIR__ . '/includes/config.php';

$s = settings();

$page_title       = 'About Gravensoft Tech | A technology company in Kampala, Uganda';
$page_description = 'Gravensoft Tech is an engineering and design studio in Kampala, Uganda. We build digital products, business systems, AI and data tooling, and connected technology for organisations in Uganda and beyond.';
$page_path        = 'about.php';

$breadcrumbs = [
    ['label' => 'Home',  'href' => ''],
    ['label' => 'About', 'href' => 'about'],
];

$team = array_values(array_filter(get_team(), static fn($m) => empty($m['is_placeholder']) && trim((string) $m['name']) !== ''));
$team_count = count($team);

$extra_schema = json_ld([
    '@context'    => 'https://schema.org',
    '@type'       => 'AboutPage',
    'url'         => site_url('about.php'),
    'name'        => 'About Gravensoft Tech',
    'description' => $page_description,
    'about'       => ['@id' => site_url('#organization')],
    'isPartOf'    => ['@id' => site_url('#website')],
]);

require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>

<main id="main">
<?php
// True figures only, read live.
$ab_figures = array_values(array_filter([
    ['n' => count(get_services()), 'label' => 'disciplines under one roof'],
    ['n' => (int) db_value("SELECT COUNT(*) FROM projects WHERE status = 'published'", [], 0), 'label' => 'systems in the portfolio'],
    ['n' => $team_count, 'label' => 'engineers who build and teach'],
    ['n' => (int) db_value("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'courses'", [], 0) ? (int) db_value("SELECT COUNT(*) FROM courses WHERE status = 'published'", [], 0) : 0, 'label' => 'Academy courses running'],
], static fn($f) => $f['n'] > 0));
$ab_photos = [
    'digital-products' => 'svc-digital-products.jpg', 'software-development' => 'svc-software-development.jpg',
    'ai-data' => 'svc-ai-data.jpg', 'iot-smart-technology' => 'svc-iot.jpg',
    'branding-digital-experience' => 'svc-branding.jpg', 'ict-digital-transformation' => 'svc-transformation.jpg',
];
$ab_tones = ['maroon', 'amber', 'green', 'ink'];
?>

  <!-- ============================ HERO ============================ -->
  <section class="phero ab-hero">
    <div class="wrap">
      <nav class="crumbs" aria-label="Breadcrumb">
        <a href="./">Home</a> <?= icon('chevron-right') ?> <span aria-current="page">About</span>
      </nav>
      <div class="ab-hero__grid">
        <h1 class="d1 phero__title" data-reveal>We build technology with a reason to <span class="em">exist.</span></h1>
        <div data-reveal style="--reveal-delay:80ms">
          <p class="lede">An engineering and design studio in Kampala. Small on purpose, technical by nature, and judged by whether a system is still used in year two.</p>
          <div class="ab-hero__cta">
            <a href="projects" class="btn">See the work <?= icon('arrow-right') ?></a>
            <a href="team" class="tlink">Meet the team <?= icon('arrow-up-right') ?></a>
          </div>
        </div>
      </div>

      <div class="ab-mosaic" data-reveal style="--reveal-delay:140ms">
        <figure class="ab-mosaic__a"><img src="assets/images/photos/kampala-aerial.jpg" alt="Aerial view of Kampala" width="1600" height="1067" fetchpriority="high"></figure>
        <figure class="ab-mosaic__b"><img src="assets/images/photos/field-engineer.jpg" alt="An engineer working on hardware in the field" width="1200" height="1500" loading="lazy" decoding="async"></figure>
        <figure class="ab-mosaic__c"><img src="assets/images/photos/team-at-work.jpg" alt="The team working together" width="1600" height="1067" loading="lazy" decoding="async"></figure>
        <div class="ab-mosaic__card">
          <span class="ab-mosaic__dot"></span>
          <span><strong>Based in Kampala</strong>Building for East Africa and beyond</span>
        </div>
      </div>

      <?php if ($ab_figures): ?>
        <dl class="ab-figs" data-reveal>
          <?php foreach ($ab_figures as $f): ?><div><dd><?= (int) $f['n'] ?></dd><dt><?= esc($f['label']) ?></dt></div><?php endforeach; ?>
        </dl>
      <?php endif; ?>
    </div>
  </section>

  <!-- ========================== THE STORY ========================= -->
  <section class="band">
    <div class="wrap ab-story">
      <figure class="ab-story__media" data-reveal>
        <img src="assets/images/photos/learners-laptops.jpg" alt="A developer at work on a laptop" loading="lazy" decoding="async" width="1600" height="1280">
        <blockquote class="ab-quote">
          <p>"We build the whole chain, not the interesting third of it."</p>
          <cite>How every engagement is scoped</cite>
        </blockquote>
      </figure>
      <div class="ab-story__copy" data-reveal style="--reveal-delay:80ms">
        <p class="ab-kicker">Why we exist</p>
        <h2 class="d2">Most software fails quietly.</h2>
        <p class="lede">Not with an outage, but with a spreadsheet: someone keeps a parallel copy because the new system is slower than the old way, and the project is still reported as delivered.</p>
        <p>We avoid that by doing the unglamorous parts properly. We learn the process before writing code, make the screen someone uses forty times a day genuinely faster, and hand over a system the organisation can run without us. Sometimes that is a web platform, sometimes a microcontroller in a field, often both.</p>
      </div>
    </div>
  </section>

  <!-- ======================= WHAT WE HOLD TO ====================== -->
  <section class="band band--paper">
    <div class="wrap">
      <div class="opener" data-reveal>
        <h2 class="d2">What we hold to.</h2>
        <p class="opener__copy lede">Four positions learned the hard way. They shape every engagement.</p>
      </div>
      <div class="ab-principles">
        <?php
        $beliefs = [
            ['Adoption is a design problem', 'If a system is slower for the person using it, it loses. That is a design requirement, not a training gap.', 'users'],
            ['Constraints make better software', 'Patchy power, uneven networks, mid-range phones. Building for them makes systems fast and cheap to run anywhere.', 'signal'],
            ['The last mile is the project', 'A sensor feeding a screen nobody reads solves nothing. The decision point is the deliverable.', 'flow'],
            ['You own what you paid for', 'Source code, data and exports are settled at the start, in writing, without being asked twice.', 'check'],
        ];
        foreach ($beliefs as $i => [$title, $body, $ic]): ?>
          <article class="ab-principle tone-<?= $ab_tones[$i % 4] ?>" data-reveal style="--reveal-delay:<?= $i * 70 ?>ms">
            <span class="ab-principle__top"><span class="ab-principle__ico"><?= icon($ic) ?></span><span class="ab-principle__n">0<?= $i + 1 ?></span></span>
            <h3><?= esc($title) ?></h3>
            <p><?= esc($body) ?></p>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- ========================= CAPABILITIES ======================= -->
  <section class="band">
    <div class="wrap">
      <div class="opener" data-reveal>
        <h2 class="d2">What that looks like in practice.</h2>
        <p class="opener__copy lede">Six capabilities. Most projects draw on two or three at once, which is why we keep them under one roof.</p>
      </div>
      <div class="ab-caps">
        <?php foreach (get_services() as $i => $svc): ?>
          <a href="services#<?= esc($svc['slug']) ?>" class="ab-cap" data-reveal style="--reveal-delay:<?= ($i % 3) * 70 ?>ms">
            <img src="assets/images/photos/<?= esc($ab_photos[$svc['slug']] ?? 'proj-dashboard.jpg') ?>" alt="" loading="lazy" decoding="async">
            <span class="ab-cap__body">
              <span class="ab-cap__n">0<?= $i + 1 ?></span>
              <strong><?= esc($svc['name']) ?></strong>
              <span class="ab-cap__desc"><?= esc(excerpt_text($svc['short_description'], 110)) ?></span>
            </span>
            <span class="ab-cap__go"><?= icon('arrow-up-right') ?></span>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- =========================== KAMPALA ========================== -->
  <section class="band band--ink">
    <div class="wrap ab-place">
      <div data-reveal>
        <p class="ab-kicker ab-kicker--light">Where we work</p>
        <h2 class="statement">African in origin. Built to travel.</h2>
        <p class="lede" style="margin-top:1.5rem">Kampala means designing for mobile money, names that do not fit two form fields, descriptive addresses and networks that drop without warning.</p>
        <ul class="ab-place__list">
          <li><?= icon('signal') ?> Offline-tolerant by default</li>
          <li><?= icon('chart') ?> Lean on data and power</li>
          <li><?= icon('check') ?> Honest about its own state</li>
        </ul>
        <div class="ab-hero__cta">
          <a href="projects" class="btn btn--on-ink">See the work <?= icon('arrow-right') ?></a>
          <a href="blog" class="tlink tlink--on-ink">Read our thinking <?= icon('arrow-up-right') ?></a>
        </div>
      </div>
      <figure class="ab-place__media" data-reveal style="--reveal-delay:100ms">
        <img src="assets/images/photos/kampala-skyline.jpg" alt="The Kampala skyline at sunset" loading="lazy" decoding="async" width="1600" height="1067">
        <figcaption>Kampala at the end of the working day.</figcaption>
      </figure>
    </div>
  </section>

  <!-- ========================== THE TEAM ========================== -->
  <?php if ($team_count): ?>
  <section class="band band--paper">
    <div class="wrap">
      <div class="opener" data-reveal>
        <h2 class="d2">People behind the technology.</h2>
        <p class="opener__copy lede">Whoever scopes your project is one of the people who builds it. No layer of account management in between.</p>
      </div>
      <div class="ab-team">
        <?php foreach ($team as $i => $member): ?>
          <a class="ab-person tone-<?= ['maroon', 'amber', 'green', 'ink'][$i % 4] ?>" href="team" data-reveal style="--reveal-delay:<?= $i * 70 ?>ms">
            <span class="ab-person__mono"><?= esc(mb_strtoupper(mb_substr($member['name'], 0, 1))) ?></span>
            <span class="ab-person__body">
              <strong><?= esc($member['name']) ?></strong>
              <span><?= esc($member['role']) ?></span>
              <?php $skills = array_slice(split_list((string) ($member['skills'] ?? '')), 0, 3); if ($skills): ?>
                <span class="ab-person__skills"><?php foreach ($skills as $sk): ?><em><?= esc($sk) ?></em><?php endforeach; ?></span>
              <?php endif; ?>
            </span>
          </a>
        <?php endforeach; ?>
        <figure class="ab-team__photo" data-reveal style="--reveal-delay:200ms"><img src="assets/images/photos/team-at-work.jpg" alt="" loading="lazy" decoding="async"></figure>
      </div>
    </div>
  </section>
  <?php endif; ?>

  <!-- ========================== ACADEMY =========================== -->
  <section class="band band--tight">
    <div class="wrap"><div class="ab-acad" data-reveal>
      <img class="ab-acad__img" src="assets/images/photos/course-iot.jpg" alt="" loading="lazy" decoding="async">
      <div class="ab-acad__body">
        <p class="ab-kicker">Gravensoft Academy</p>
        <h2 class="d3">We also teach what we build.</h2>
        <p>Cohort courses in full-stack development, AI, mobile and connected hardware, taught by our engineers with weekly live studios and verifiable certificates.</p>
      </div>
      <div class="ab-acad__cta">
        <a href="academy" class="btn">Explore the Academy <?= icon('arrow-right') ?></a>
        <a href="showcase" class="tlink">Learner capstones <?= icon('arrow-up-right') ?></a>
      </div>
    </div></div>
  </section>

</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
