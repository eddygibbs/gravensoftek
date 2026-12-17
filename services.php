<?php
require_once __DIR__ . '/includes/config.php';

$s = settings();

$page_title       = 'Services | Software, AI, IoT & Digital Transformation | Gravensoft Tech';
$page_description = 'Gravensoft Tech services: digital products, custom software development, AI and data systems, IoT and smart technology, branding and digital experience, and ICT and digital transformation: delivered from Kampala, Uganda.';
$page_path        = 'services.php';

$breadcrumbs = [
    ['label' => 'Home',     'href' => ''],
    ['label' => 'Services', 'href' => 'services'],
];

$services = get_services();

// One Service entity per capability area, so each is individually
// machine-readable rather than buried in prose.
$extra_schema = '';
foreach ($services as $svc) {
    $extra_schema .= json_ld([
        '@context'      => 'https://schema.org',
        '@type'         => 'Service',
        '@id'           => site_url('services.php#' . $svc['slug']),
        'name'          => $svc['name'],
        'serviceType'   => $svc['category'] ?: 'Technology services',
        'description'   => $svc['short_description'],
        'provider'      => ['@id' => site_url('#organization')],
        'areaServed'    => ['Uganda', 'East Africa', 'International'],
        'url'           => site_url('services.php#' . $svc['slug']),
        'hasOfferCatalog' => [
            '@type'     => 'OfferCatalog',
            'name'      => $svc['name'] . ' capabilities',
            'itemListElement' => array_map(static fn($cap) => [
                '@type' => 'Offer',
                'itemOffered' => ['@type' => 'Service', 'name' => $cap],
            ], split_list($svc['capabilities'])),
        ],
    ]);
}

require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>

<main id="main">

  <!-- ============================ HERO ============================ -->
  <section class="phero">
    <div class="wrap">
      <nav class="crumbs" aria-label="Breadcrumb">
        <a href="./">Home</a> <?= icon('chevron-right') ?> <span aria-current="page">Services</span>
      </nav>

      <div class="phero__grid">
        <h1 class="d1 phero__title" data-reveal>
          We don't just deliver software.<br>We engineer <span class="em">systems.</span>
        </h1>
        <div class="phero__copy" data-reveal style="--reveal-delay:80ms">
          <p class="lede">
            Six capability areas, held under one roof because most real problems need two
            or three of them at once. Each one is work we do directly.
          </p>
          <p style="margin-top:1.25rem">
            <a href="contact" class="tlink">Discuss a project <?= icon('arrow-up-right') ?></a>
          </p>
        </div>
      </div>
    </div>
  </section>

  <!-- ========================= JUMP LINKS ========================= -->
  <section class="wrap">
    <nav class="filters" aria-label="Jump to a service">
      <?php foreach ($services as $svc): ?>
        <a href="#<?= esc($svc['slug']) ?>" class="filters__btn"><?= esc($svc['name']) ?></a>
      <?php endforeach; ?>
    </nav>
  </section>

  <!-- ========================== SERVICES ========================== -->
  <div class="wrap">
    <div class="svc">
      <?php foreach ($services as $i => $svc): ?>
        <?php $caps = split_list($svc['capabilities']); ?>
        <section class="svc__item" id="<?= esc($svc['slug']) ?>">
          <div class="svc__grid">

            <div data-reveal>
              <?php if ($svc['category']): ?>
                <p class="svc__cat"><?= esc($svc['category']) ?></p>
              <?php endif; ?>

              <h2 class="svc__title"><?= esc($svc['name']) ?></h2>

              <p class="lede"><?= esc($svc['short_description']) ?></p>

              <?php if ($svc['full_description']): ?>
                <p style="margin-top:1.15rem"><?= esc($svc['full_description']) ?></p>
              <?php endif; ?>

              <?php if ($caps): ?>
                <ul class="svc__caps">
                  <?php foreach ($caps as $cap): ?>
                    <li><?= esc($cap) ?></li>
                  <?php endforeach; ?>
                </ul>
              <?php endif; ?>

              <p style="margin-top:2rem">
                <a href="contact?type=<?= urlencode($svc['name']) ?>" class="tlink">
                  Talk to us about <?= esc($svc['name']) ?> <?= icon('arrow-up-right') ?>
                </a>
              </p>
            </div>

            <div class="svc__media" data-reveal style="--reveal-delay:80ms">
              <?= visual_or_image($svc['image'], $svc['visual'], $svc['name'] . ': how the work looks in practice', $i === 0, 'contain') ?>
            </div>

          </div>
        </section>
      <?php endforeach; ?>

      <?php if (!$services): ?>
        <p class="lede" style="padding-block:4rem">
          Services have not been published yet. Add them through the admin panel under
          Services.
        </p>
      <?php endif; ?>
    </div>
  </div>

  <!-- ======================== HOW WE ENGAGE ======================= -->
  <section class="band">
    <div class="wrap">

      <div class="opener" data-reveal>
        <h2 class="d2">How an engagement runs.</h2>
        <p class="opener__copy lede">
          No two projects are alike, but the shape of the work rarely changes. This is
          what to expect from the first conversation onwards.
        </p>
      </div>

      <div class="grid-4">
        <?php
        $phases = [
            ['Conversation', 'You describe the problem, what is not working, and what you have already tried. We say plainly whether custom software is the right answer: sometimes it is not.'],
            ['Scoping', 'We map the process, agree what the first release must do, and put a shape and a cost around it. Anything out of scope is written down as out of scope.'],
            ['Build', 'Delivered in working pieces you can use and react to. No three-month silence followed by a reveal.'],
            ['Handover', 'Documentation, training and a named internal owner, then support on terms agreed in advance, not invented afterwards.'],
        ];
        foreach ($phases as $i => [$title, $body]): ?>
          <div class="note<?= $i % 2 ? ' note--green' : ' note--maroon' ?>" data-reveal style="--reveal-delay:<?= $i * 70 ?>ms">
            <h3><?= esc($title) ?></h3>
            <p><?= esc($body) ?></p>
          </div>
        <?php endforeach; ?>
      </div>

    </div>
  </section>

  <!-- ========================= SEE THE WORK ======================= -->
  <section class="band band--paper band--tight">
    <div class="wrap">
      <div class="split split--top" data-reveal>
        <h2 class="d3">Prefer to see it rather than read it?</h2>
        <div>
          <p class="lede">
            The projects page shows how these capabilities come together, each project
            with the interface, data model or device architecture behind it.
          </p>
          <div style="margin-top:1.75rem; display:flex; flex-wrap:wrap; gap:1rem 1.75rem; align-items:center">
            <a href="projects" class="btn">View projects <?= icon('arrow-right') ?></a>
            <a href="contact" class="tlink">Or tell us what you need <?= icon('arrow-up-right') ?></a>
          </div>
          <p class="prose-note" style="margin-top:1.5rem">Want your own team to build and run it? Our engineers teach cohort courses at the <a class="tlink" href="academy">Gravensoft Academy</a>, including a two-week course on using AI well at work.</p>
        </div>
      </div>
    </div>
  </section>

</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
