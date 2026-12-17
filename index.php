<?php
require_once __DIR__ . '/includes/config.php';

$s = settings();

$page_title       = $s['seo_default_title'];
$page_description = $s['seo_default_description'];
$page_path        = '';

$services         = get_services(false, 6);
$featured_projects = get_projects(['featured' => true, 'limit' => 3]);
if (!$featured_projects) {
    $featured_projects = get_projects(['limit' => 3]);
}
$latest_posts = get_posts(['limit' => 3]);

// Academy: three open courses with their next intake, read live.
require_once __DIR__ . '/includes/academy/bootstrap.php';
$acad_courses = academy_ready() ? catalogue_courses(['per' => 3])['items'] : [];
$acad_next = $acad_courses ? min(array_filter(array_column($acad_courses, 'next_start')) ?: [null]) : null;
$acad_total = academy_ready() ? (int) db_value("SELECT COUNT(*) FROM courses WHERE status = 'published'", [], 0) : 0;

// True figures for the banner strip, read live so they never drift.
$figures = array_values(array_filter([
    ['n' => count(get_services(false)), 'label' => 'disciplines we build in'],
    ['n' => (int) db_value("SELECT COUNT(*) FROM projects WHERE status = 'published'", [], 0), 'label' => 'systems in the portfolio'],
    ['n' => (int) db_value("SELECT COUNT(*) FROM courses WHERE status = 'published'", [], 0), 'label' => 'Academy courses running'],
    ['n' => (int) db_value("SELECT COUNT(*) FROM learners WHERE role = 'instructor' AND status = 'active'", [], 0), 'label' => 'engineers who also teach'],
], static fn($f) => $f['n'] > 0));

// Emphasise the closing words of the headline.
$hw = preg_split('/\s+/', trim($s['hero_headline']));
$hero_tail = count($hw) > 3 ? implode(' ', array_splice($hw, -2)) : '';
$hero_head = implode(' ', $hw);

$body_class = 'has-cine';

// Questions a search or answer engine is likely to be asked about the company.
$faqs = [
    [
        'q' => 'What is Gravensoft Tech?',
        'a' => 'Gravensoft Tech is a technology company based in Kampala, Uganda. It designs and builds digital products, custom business software, AI and data systems, IoT and smart technology, brand and digital experience systems, and ICT and digital transformation services.',
    ],
    [
        'q' => 'Where is Gravensoft Tech located?',
        'a' => 'Gravensoft Tech is based in Kampala, Uganda, and works with businesses, institutions and organisations across Uganda, East Africa and international markets.',
    ],
    [
        'q' => 'What services does Gravensoft Tech offer?',
        'a' => 'Gravensoft Tech offers digital product design and development, custom software and business management systems, AI and data solutions, IoT and embedded systems, branding and digital experience, and ICT consultancy and digital transformation.',
    ],
    [
        'q' => 'Does Gravensoft Tech build custom business management systems?',
        'a' => 'Yes. Gravensoft Tech builds custom management systems for organisations whose operations do not fit off-the-shelf software, including school and institution platforms, property and tenancy systems, and inventory and operations tools.',
    ],
    [
        'q' => 'Does Gravensoft Tech work on AI and data projects?',
        'a' => 'Yes. Gravensoft Tech builds data pipelines, operational dashboards, forecasting models and decision-support tooling using the data an organisation already produces.',
    ],
    [
        'q' => 'Does Gravensoft Tech develop IoT and embedded systems?',
        'a' => 'Yes. Gravensoft Tech designs sensors and devices, writes embedded firmware, and builds the telemetry services and monitoring interfaces that make field readings useful.',
    ],
];

$extra_schema = json_ld([
    '@context'   => 'https://schema.org',
    '@type'      => 'FAQPage',
    'mainEntity' => array_map(static fn($f) => [
        '@type'          => 'Question',
        'name'           => $f['q'],
        'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']],
    ], $faqs),
]);

// Service schema so the six capability areas are machine-readable.
if ($services) {
    $extra_schema .= json_ld([
        '@context'        => 'https://schema.org',
        '@type'           => 'ItemList',
        'name'            => 'Services offered by Gravensoft Tech',
        'itemListElement' => array_map(static function ($svc, $i) {
            return [
                '@type'    => 'ListItem',
                'position' => $i + 1,
                'item'     => [
                    '@type'       => 'Service',
                    'name'        => $svc['name'],
                    'description' => $svc['short_description'],
                    'url'         => site_url('services.php#' . $svc['slug']),
                    'provider'    => ['@id' => site_url('#organization')],
                    'areaServed'  => 'Uganda',
                ],
            ];
        }, $services, array_keys($services)),
    ]);
}

require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>

<main id="main">

  <!-- ======================= CINEMATIC BANNER ======================= -->
  <section class="cine" data-cine aria-labelledby="cineTitle">
    <div class="cine__map" data-depth="0.35"><?= cine_map() ?></div>

    <div class="wrap cine__wrap">
      <div class="cine__copy">
        <?php if ($acad_total): ?>
          <a class="cine__academy" href="academy" data-reveal>
            <span class="cine__academy-tag">Academy</span>
            <span class="cine__academy-text"><?= $acad_next ? 'Next intake ' . esc(date('j M', strtotime($acad_next))) . ' · ' : '' ?><?= $acad_total ?> courses taught by our engineers</span>
            <span class="cine__academy-go">Browse <?= icon('arrow-right') ?></span>
          </a>
        <?php endif; ?>
        <h1 class="cine__title" id="cineTitle" data-reveal>
          <?= esc($hero_head) ?><?php if ($hero_tail !== ''): ?> <span class="cine__em"><?= esc($hero_tail) ?></span><?php endif; ?>
        </h1>
        <p class="cine__lede" data-reveal style="--reveal-delay:130ms"><?= esc($s['hero_description']) ?></p>
        <div class="cine__cta" data-reveal style="--reveal-delay:200ms">
          <a href="<?= esc($s['hero_cta_link']) ?>" class="btn btn--glow"><?= esc($s['hero_cta_label']) ?> <?= icon('arrow-right') ?></a>
          <a href="<?= esc($s['hero_secondary_link']) ?>" class="tlink tlink--on-ink"><?= esc($s['hero_secondary_label']) ?> <?= icon('arrow-up-right') ?></a>
        </div>
      </div>

      <div class="cine__stage" data-depth="0.8" data-reveal style="--reveal-delay:160ms">
        <?= cine_devices() ?>
      </div>
    </div>

    <?php if ($figures): ?>
    <div class="wrap cine__figwrap">
      <dl class="cine__figs" data-reveal style="--reveal-delay:260ms">
        <?php foreach ($figures as $f): ?>
          <div><dt><?= esc($f['label']) ?></dt><dd><?= (int) $f['n'] ?></dd></div>
        <?php endforeach; ?>
      </dl>
    </div>
    <?php endif; ?>

    <div class="cine__sky" data-depth="0.15"><?= cine_skyline() ?></div>
    <a class="cine__cue" href="#what-we-build" aria-label="Scroll to what we build"><span></span></a>
  </section>
  <!-- ======================= WHAT WE BUILD ======================= -->
  <section class="band band--paper" id="what-we-build">
    <div class="wrap">

      <div class="opener" data-reveal>
        <h2 class="d2">Six things we do,<br>and one way of doing them.</h2>
        <p class="opener__copy lede">
          Each of these is a capability we build with directly, not a category we
          subcontract. Most engagements draw on two or three of them at once.
        </p>
      </div>

      <div class="bento">
        <?php foreach ($services as $i => $svc): ?>
          <?php $tone = visual_tone((string) $svc['visual']); ?>
          <a href="services#<?= esc($svc['slug']) ?>" class="btile tone-<?= esc($tone) ?>" data-reveal style="--reveal-delay:<?= ($i % 3) * 70 ?>ms">
            <div class="btile__art"><?= visual_or_image($svc['image'], (string) $svc['visual'], $svc['name']) ?></div>
            <div class="btile__body">
              <span class="itile"><?= icon($svc['icon'] ?: 'grid') ?></span>
              <div>
                <h3><?= esc($svc['name']) ?></h3>
                <p><?= esc(excerpt_text($svc['short_description'], 120)) ?></p>
              </div>
              <span class="btile__go" aria-hidden="true"><?= icon('arrow-up-right') ?></span>
            </div>
          </a>
        <?php endforeach; ?>
      </div>

    </div>
  </section>

  <!-- ================ ENGINEERING: deep green band ================= -->
  <section class="band band--green">
    <div class="wrap">
      <div class="split split--wide-right" data-reveal>

        <div>
          <h2 class="statement">
            The interesting work happens after the reading arrives.
          </h2>
          <p class="lede" style="margin-top:1.5rem">
            A sensor on a bench is a demonstration. A system is what turns that reading
            into something a supervisor acts on before lunch. We build the whole chain:
            device, firmware, transport, ingestion and interface, because the last step
            is where most projects quietly fail.
          </p>

          <ol class="chain">
            <li><span>01</span>Sensor and firmware</li>
            <li><span>02</span>Gateway that buffers offline</li>
            <li><span>03</span>Ingestion and validation</li>
            <li><span>04</span>The screen someone acts on</li>
          </ol>

          <div style="margin-top:2.25rem">
            <a href="services#iot-smart-technology" class="tlink tlink--on-ink">IoT &amp; smart technology <?= icon('arrow-up-right') ?></a>
          </div>
        </div>

        <figure class="figure photo-fig">
          <div class="photo-fig__img"><img src="assets/images/photos/field-engineer.jpg" alt="A field engineer in a hard hat and high-visibility jacket" loading="lazy" decoding="async" width="1200" height="1500"></div>
          <div class="photo-fig__card" aria-hidden="true">
            <span class="photo-fig__dot"></span>
            <span><strong>Node G-07</strong> reporting every 15 min</span>
          </div>
          <figcaption>Devices are only half the job. The other half is a reading someone can act on.</figcaption>
        </figure>

      </div>
    </div>
  </section>

  <!-- ====================== SELECTED WORK ======================= -->
  <section class="band">
    <div class="wrap">

      <div class="opener" data-reveal>
        <h2 class="d2">Selected work.</h2>
        <p class="opener__copy lede">
          Each project shows how we frame a problem and what we ship: the interface,
          the data model and, where hardware is involved, the device architecture.
        </p>
      </div>

      <div class="folio">
        <?php foreach ($featured_projects as $i => $project): ?>
          <?php
            $badge = project_badge($project);
            $classes = $i === 0 ? 'folio__item folio__item--lead' : 'folio__item';
            if ($i === 2) { $classes .= ' folio__item--offset'; }
          ?>
          <article class="<?= $classes ?>" data-reveal style="--reveal-delay:<?= $i * 80 ?>ms">
            <a href="project?slug=<?= urlencode($project['slug']) ?>" class="pcard">
              <div class="pcard__media">
                <span class="chip chip--<?= esc($badge['tone']) ?> pcard__badge"><?= esc($badge['label']) ?></span>
                <?= visual_or_image($project['image'], $project['visual'], $project['name']) ?>
              </div>
              <div class="pcard__body">
                <span class="pcard__cat"><?= esc($project['project_type'] ?: ($project['category_name'] ?? 'Project')) ?></span>
                <h3 class="pcard__title"><?= esc($project['name']) ?></h3>
                <span class="pcard__arrow"><?= icon('arrow-up-right') ?></span>
                <p class="pcard__desc"><?= esc(excerpt_text($project['short_description'], $i === 0 ? 190 : 120)) ?></p>
              </div>
            </a>
          </article>
        <?php endforeach; ?>
      </div>

      <div style="margin-top:clamp(2.5rem,5vw,4rem)" data-reveal>
        <a href="projects" class="btn btn--ghost">Explore all projects <?= icon('arrow-right') ?></a>
      </div>

    </div>
  </section>

  <!-- ======================= HOW WE BUILD ======================== -->
  <section class="band band--maroon">
    <div class="wrap">

      <div class="opener" data-reveal>
        <h2 class="d2">How we build.</h2>
        <p class="opener__copy lede">
          The same four movements on every engagement, whether it is a sensor network
          or a fee ledger. The order matters more than the vocabulary.
        </p>
      </div>

      <div class="method" data-reveal>
        <?php
        $method = [
            ['Understand the actual process', 'We map how work moves through the organisation today, including the undocumented workarounds, which are usually the most important requirements in the room.'],
            ['Design the decision, then the screen', 'We start from what someone needs to decide and work backwards. That determines the data model, the interval, and often the hardware.'],
            ['Build in small, working pieces', 'Something usable early, refined in the open. Nothing sits in a branch for three months waiting for a reveal.'],
            ['Hand it over properly', 'Documentation, real training and a named internal owner. The riskiest week of any project is the one after we leave.'],
        ];
        foreach ($method as $n => $step): ?>
          <div class="method__item">
            <span class="method__n"><?= sprintf('%02d', $n + 1) ?></span>
            <h3><?= esc($step[0]) ?></h3>
            <p><?= esc($step[1]) ?></p>
          </div>
        <?php endforeach; ?>
      </div>

    </div>
  </section>

  <!-- ========================== ABOUT ============================ -->
  <section class="band">
    <div class="wrap">
      <div class="split" data-reveal>

        <div>
          <h2 class="d2">Built in Kampala.<br>Designed to work <span class="em">anywhere.</span></h2>
          <p class="lede" style="margin-top:1.5rem">
            Software written for stable offices and fast fibre behaves badly elsewhere.
            Building here means designing for intermittent power, uneven connectivity,
            mid-range devices and mobile money as the default. Those constraints
            produce fast, resilient, cheap-to-run systems.
          </p>
          <p class="lede" style="margin-top:1.1rem">
            That is not a compromise. It is a competitive characteristic, and it holds
            up just as well in markets where the constraints are looser.
          </p>
          <div style="margin-top:2rem; display:flex; flex-wrap:wrap; gap:1rem 1.75rem; align-items:center">
            <a href="about" class="btn btn--ghost">About Gravensoft <?= icon('arrow-right') ?></a>
            <a href="team" class="tlink">Meet the team <?= icon('arrow-up-right') ?></a>
          </div>
        </div>

        <figure class="figure">
          <div class="photo-frame"><img src="assets/images/photos/kampala-aerial.jpg" alt="Kampala from above, with office blocks among green hills" loading="lazy" decoding="async" width="1600" height="900"></div>
          <figcaption>
            Kampala. Every system we ship has to keep working through a dropped connection
            or a power cut, and catch up when it returns.
          </figcaption>
        </figure>

      </div>
    </div>
  </section>

  <!-- ========================== ACADEMY ========================== -->
  <?php if ($acad_courses): ?>
  <section class="band band--ink hacad" aria-labelledby="acadTitle">
    <div class="wrap">
      <div class="hacad__grid">
        <div class="hacad__copy" data-reveal>
          <p class="hacad__eyebrow">Gravensoft Academy</p>
          <h2 class="d2" id="acadTitle">Learn from the engineers <span class="em">who build it.</span></h2>
          <p class="lede">
            Cohort courses in software, AI and connected hardware, taught by the people
            who ship our client work. Small intakes, a live studio every week and a
            capstone you can show an employer.
          </p>
          <ul class="hacad__facts">
            <li><span class="hacad__icon"><?= icon('signal') ?></span><span><strong>A live studio every week</strong>On Google Meet or Zoom, and recorded.</span></li>
            <li><span class="hacad__icon"><?= icon('check') ?></span><span><strong>Every assignment reviewed</strong>Written feedback from your instructor.</span></li>
            <li><span class="hacad__icon"><?= icon('layers') ?></span><span><strong>Certificates you can prove</strong>Each one carries a code anyone can verify.</span></li>
            <li><span class="hacad__icon"><?= icon('chart') ?></span><span><strong>Pay the way that suits you</strong>Mobile money, instalments or monthly.</span></li>
          </ul>
          <div class="hacad__cta">
            <a href="academy" class="btn btn--on-ink">Browse <?= $acad_total ?> courses <?= icon('arrow-right') ?></a>
            <a href="teach" class="hacad__link">Teach with us <?= icon('arrow-up-right') ?></a>
          </div>
        </div>
        <figure class="hacad__photo" data-reveal style="--reveal-delay:100ms">
          <img src="assets/images/photos/learners-laptops.jpg" alt="Learners working on laptops together during a course session" loading="lazy" decoding="async">
          <?php if ($acad_next): ?>
            <figcaption class="hacad__badge"><span class="photo-fig__dot"></span><span><strong>Next intake <?= esc(date('j M', strtotime($acad_next))) ?></strong>Seats are limited per intake</span></figcaption>
          <?php endif; ?>
        </figure>
      </div>

      <div class="hacad__courses">
        <?php foreach ($acad_courses as $i => $c): ?>
          <a class="hcourse" href="course?slug=<?= urlencode($c['slug']) ?>" data-reveal style="--reveal-delay:<?= $i * 70 ?>ms">
            <span class="hcourse__cover"><?= course_cover($c) ?></span>
            <span class="hcourse__body">
              <span class="hcourse__kicker"><?= esc($c['category_name'] ?? 'Course') ?> · <?= esc(level_label($c['level'])) ?> · <?= (int) $c['duration_weeks'] ?> weeks</span>
              <span class="hcourse__title"><?= esc($c['title']) ?></span>
              <span class="hcourse__foot">
                <span><?= $c['next_start'] ? ($c['next_start'] <= today_sql() ? 'Running now' : 'Starts ' . esc(date('j M', strtotime($c['next_start'])))) : 'New intake soon' ?></span>
                <b><?= $c['pricing_model'] === 'free' ? 'Free' : esc(ugx((int) ($c['pricing_model'] === 'subscription' ? $c['monthly_price_ugx'] : $c['price_ugx']))) . ($c['pricing_model'] === 'subscription' ? '<small>/month</small>' : '') ?></b>
              </span>
            </span>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
  <?php endif; ?>

  <!-- ========================= INSIGHTS ========================== -->
  <?php if ($latest_posts): ?>
  <section class="band band--paper">
    <div class="wrap">

      <div class="opener" data-reveal>
        <h2 class="d2">Insights.</h2>
        <p class="opener__copy lede">
          What we have learned building systems that have to survive real conditions: 
          written for the people commissioning them as much as the people building them.
        </p>
      </div>

      <div class="posts posts--home">
        <?php foreach ($latest_posts as $i => $post): ?>
          <article class="acard<?= $i === 0 ? ' acard--wide' : '' ?>" data-reveal style="--reveal-delay:<?= $i * 70 ?>ms">
            <a href="blog-post?slug=<?= urlencode($post['slug']) ?>" style="display:flex;flex-direction:column;height:100%">
              <div class="acard__media">
                <?= visual_or_image($post['featured_image'], $post['visual'], $post['title']) ?>
              </div>
              <div class="artmeta">
                <strong><?= esc($post['category_name'] ?? 'Insight') ?></strong>
              </div>
              <h3 class="acard__title"><?= esc($post['title']) ?></h3>
              <p class="acard__excerpt"><?= esc(excerpt_text($post['excerpt'], $i === 0 ? 180 : 120)) ?></p>
              <div class="acard__foot">
                <span class="artmeta">
                  <?= esc(format_date($post['published_at'], 'j M Y')) ?>
                  <span class="dot-sep">·</span>
                  <?= (int) $post['reading_minutes'] ?> min read
                </span>
                <span class="acard__arrow"><?= icon('arrow-up-right') ?></span>
              </div>
            </a>
          </article>
        <?php endforeach; ?>
      </div>

      <div style="margin-top:clamp(2.5rem,5vw,3.5rem)" data-reveal>
        <a href="blog" class="btn btn--ghost">Explore insights <?= icon('arrow-right') ?></a>
      </div>

    </div>
  </section>
  <?php endif; ?>

  <!-- ===================== COMMON QUESTIONS ====================== -->
  <section class="band band--tight">
    <div class="wrap">
      <div class="faqgrid">
        <aside class="faqgrid__side" data-reveal>
          <h2 class="d2">Common questions.</h2>
          <div class="ask">
            <p class="ask__title">Not covered here?</p>
            <p class="ask__copy">Describe the problem in a few lines. An engineer replies, not a sales desk.</p>
            <ul class="ask__list">
              <li><?= icon('mail') ?><a href="mailto:<?= esc($s['contact_email']) ?>"><?= esc($s['contact_email']) ?></a></li>
              <?php if ($s['contact_phone']): ?>
                <li><?= icon('phone') ?><a href="tel:<?= esc(preg_replace('/\s+/', '', $s['contact_phone'])) ?>"><?= esc($s['contact_phone']) ?></a></li>
              <?php endif; ?>
              <li><?= icon('pin') ?><span><?= esc($s['contact_address']) ?></span></li>
            </ul>
            <a href="contact" class="btn btn--on-ink btn--block">Ask us something <?= icon('arrow-right') ?></a>
          </div>
        </aside>
        <div class="faq-list" data-reveal style="--reveal-delay:80ms">
          <?php foreach ($faqs as $i => $faq): ?>
            <details<?= $i === 0 ? ' open' : '' ?>>
              <summary><?= esc($faq['q']) ?><span class="faq-list__x" aria-hidden="true"><?= icon('plus') ?></span></summary>
              <p><?= esc($faq['a']) ?></p>
            </details>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </section>


</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
