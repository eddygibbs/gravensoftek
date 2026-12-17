<?php
/**
 * Primary navigation.
 *
 * Only seven top-level destinations are exposed; everything else is
 * reached through three dropdowns, which are built from live database
 * content so the menu never drifts from what the site actually contains.
 */

$s = settings();

$nav_services = get_services(false, 6);

// Fallback so the menu still has structure if the services table is empty.
if (!$nav_services) {
    $nav_services = [
        ['name' => 'Digital Products',   'slug' => 'digital-products',   'short_description' => 'Web and mobile products, designed and engineered end to end.', 'icon' => 'product'],
        ['name' => 'Software Development','slug' => 'software-development','short_description' => 'Custom business and management systems.', 'icon' => 'code'],
        ['name' => 'AI & Data',          'slug' => 'ai-data',            'short_description' => 'Analytics, forecasting and decision support.', 'icon' => 'chart'],
        ['name' => 'IoT & Smart Technology','slug' => 'iot-smart-technology','short_description' => 'Connected devices, sensors and automation.', 'icon' => 'chip'],
        ['name' => 'Branding & Digital Experience','slug' => 'branding-digital-experience','short_description' => 'Identity, interface and digital communication.', 'icon' => 'palette'],
        ['name' => 'ICT & Digital Transformation','slug' => 'ict-digital-transformation','short_description' => 'Process design, systems strategy and rollout.', 'icon' => 'flow'],
    ];
}

// Services flagged as engineering/intelligence work carry a green marker.
$tech_slugs = ['ai-data', 'iot-smart-technology'];

$work_links = [
    ['label' => 'All projects',   'href' => 'projects',                  'desc' => 'Everything we have built and prototyped.',        'icon' => 'grid'],
    ['label' => 'Software',       'href' => 'projects?filter=software',  'desc' => 'Business systems and management platforms.',      'icon' => 'code'],
    ['label' => 'AI & data work', 'href' => 'projects?filter=ai',        'desc' => 'Dashboards, analytics and intelligent features.', 'icon' => 'chart'],
    ['label' => 'IoT & devices',  'href' => 'projects?filter=iot',       'desc' => 'Sensors, firmware and connected systems.',        'icon' => 'chip'],
];

$post_categories = array_slice(get_categories('post'), 0, 3);

$current_file  = basename($_SERVER['PHP_SELF'] ?? '');
$current_query = $_GET['filter'] ?? ($_GET['category'] ?? '');

/** Is this exact href the page currently open? */
$is_here = static function (string $href) use ($current_file, $current_query): bool {
    $parts = explode('?', $href);
    if (basename($parts[0], '.php') !== basename($current_file, '.php')) {
        return false;
    }
    if (!isset($parts[1])) {
        return $current_query === '';
    }
    parse_str($parts[1], $q);
    $value = $q['filter'] ?? ($q['category'] ?? '');
    return $value !== '' && $value === $current_query;
};

$on_page = static fn(string $file): bool => basename($_SERVER['PHP_SELF'] ?? '') === $file;
?>
<?php
$mnav_acad = null;
if ((int) db_value("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'courses'", [], 0)) {
    $mnav_acad = [
        'n'    => (int) db_value("SELECT COUNT(*) FROM courses WHERE status = 'published'", [], 0),
        'next' => db_value("SELECT MIN(i.starts_on) FROM intakes i JOIN courses c ON c.id = i.course_id WHERE c.status = 'published' AND i.status = 'scheduled' AND i.starts_on >= CURDATE()", [], null),
    ];
    if (!$mnav_acad['n']) { $mnav_acad = null; }
}
?>
<header class="nav" id="siteNav" data-nav>
  <div class="nav__inner">

    <a href="./" class="brand" aria-label="<?= esc($s['company_name']) ?>, home">
      <img src="<?= esc($s['logo_path']) ?>" alt="" class="brand__mark" width="34" height="34">
      <span class="brand__name">Gravensoft<span>&nbsp;Tech</span></span>
    </a>

    <nav class="nav__menu" aria-label="Primary">

      <div class="nav__item">
        <a href="./" class="nav__link<?= $on_page('index.php') ? ' is-current' : '' ?>">Home</a>
      </div>

      <div class="nav__item">
        <a href="about" class="nav__link<?= $on_page('about.php') ? ' is-current' : '' ?>">About</a>
      </div>

      <!-- Solutions -->
      <div class="nav__item" data-dropdown>
        <button type="button"
                class="nav__link<?= $on_page('services.php') ? ' is-current' : '' ?>"
                aria-expanded="false" aria-haspopup="true" aria-controls="dropSolutions">
          Solutions <?= icon('chevron-down', 'caret') ?>
        </button>
        <div class="drop drop--wide" id="dropSolutions" role="group" aria-label="Solutions">
          <div class="drop__head">
            <span class="ui-label">What we do</span>
            <a href="services">All services</a>
          </div>
          <div class="drop__grid">
            <?php foreach ($nav_services as $svc): ?>
              <?php $href = 'services.php#' . $svc['slug']; ?>
              <a href="<?= esc($href) ?>" class="drop__item">
                <span class="drop__icon"><?= icon($svc['icon'] ?: 'grid') ?></span>
                <span class="drop__title">
                  <?= esc($svc['name']) ?>
                  <?php if (in_array($svc['slug'], $tech_slugs, true)): ?>
                    <span class="live" title="Engineering capability"></span>
                  <?php endif; ?>
                </span>
                <span class="drop__desc"><?= esc(excerpt_text($svc['short_description'], 74)) ?></span>
              </a>
            <?php endforeach; ?>
          </div>
          <div class="drop__foot">
            <p>Not sure which of these you need? Describe the problem and we will tell you.</p>
            <a href="contact" class="btn btn--sm">Talk to us <?= icon('arrow-right') ?></a>
          </div>
        </div>
      </div>

      <!-- Work -->
      <div class="nav__item" data-dropdown>
        <button type="button"
                class="nav__link<?= $on_page('projects.php') ? ' is-current' : '' ?>"
                aria-expanded="false" aria-haspopup="true" aria-controls="dropWork">
          Work <?= icon('chevron-down', 'caret') ?>
        </button>
        <div class="drop" id="dropWork" role="group" aria-label="Work">
          <div class="drop__head">
            <span class="ui-label">Portfolio</span>
            <a href="projects">View all</a>
          </div>
          <div class="drop__grid">
            <?php foreach ($work_links as $link): ?>
              <a href="<?= esc($link['href']) ?>" class="drop__item<?= $is_here($link['href']) ? ' is-current' : '' ?>">
                <span class="drop__icon"><?= icon($link['icon']) ?></span>
                <span class="drop__title"><?= esc($link['label']) ?></span>
                <span class="drop__desc"><?= esc($link['desc']) ?></span>
              </a>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <!-- Insights -->
      <div class="nav__item" data-dropdown>
        <button type="button"
                class="nav__link<?= ($on_page('blog.php') || $on_page('blog-post.php')) ? ' is-current' : '' ?>"
                aria-expanded="false" aria-haspopup="true" aria-controls="dropInsights">
          Insights <?= icon('chevron-down', 'caret') ?>
        </button>
        <div class="drop" id="dropInsights" role="group" aria-label="Insights">
          <div class="drop__head">
            <span class="ui-label">Writing</span>
            <a href="blog">All insights</a>
          </div>
          <div class="drop__grid">
            <a href="blog" class="drop__item<?= ($on_page('blog.php') && $current_query === '') ? ' is-current' : '' ?>">
              <span class="drop__icon"><?= icon('book') ?></span>
              <span class="drop__title">Latest writing</span>
              <span class="drop__desc">How we think about building technology.</span>
            </a>
            <?php foreach ($post_categories as $cat): ?>
              <?php $href = 'blog.php?category=' . urlencode($cat['slug']); ?>
              <a href="<?= esc($href) ?>" class="drop__item<?= $is_here($href) ? ' is-current' : '' ?>">
                <span class="drop__icon"><?= icon('layers') ?></span>
                <span class="drop__title"><?= esc($cat['name']) ?></span>
                <span class="drop__desc"><?= esc(excerpt_text($cat['description'], 58)) ?></span>
              </a>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <div class="nav__item">
        <a href="academy" class="nav__link<?= ($on_page('academy.php') || $on_page('course.php') || $on_page('showcase.php') || $on_page('verify.php')) ? ' is-current' : '' ?>">Academy</a>
      </div>

      <div class="nav__item">
        <a href="team" class="nav__link<?= $on_page('team.php') ? ' is-current' : '' ?>">Team</a>
      </div>

      <div class="nav__item">
        <a href="contact" class="nav__link<?= $on_page('contact.php') ? ' is-current' : '' ?>">Contact</a>
      </div>

    </nav>

    <div class="nav__actions">
      <button class="theme-btn" type="button" data-theme-toggle aria-label="Switch to dark or light theme">
        <svg viewBox="0 0 16 16" class="i-sun" aria-hidden="true"><circle cx="8" cy="8" r="3" fill="none" stroke="currentColor" stroke-width="1.5"/><path d="M8 1.5v1.5M8 13v1.5M1.5 8H3M13 8h1.5M3.4 3.4l1 1M11.6 11.6l1 1M3.4 12.6l1-1M11.6 4.4l1-1" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
        <svg viewBox="0 0 16 16" class="i-moon" aria-hidden="true"><path d="M13.5 9.6A5.6 5.6 0 0 1 6.4 2.5a5.6 5.6 0 1 0 7.1 7.1Z" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/></svg>
      </button>
      <a href="contact" class="btn btn--sm">Start a project <?= icon('arrow-right') ?></a>
      <button class="nav__toggle" type="button" data-nav-toggle
              aria-expanded="false" aria-controls="mobileNav" aria-label="Open menu">
        <span></span><span></span><span></span>
      </button>
    </div>

  </div>
</header>

<!-- Mobile navigation -->
<div class="mnav" id="mobileNav" data-mobile-nav aria-label="Mobile navigation">
  <div class="mnav__body">

    <div class="mnav__row">
      <a href="./" class="mnav__link<?= $on_page('index.php') ? ' is-current' : '' ?>"><span class="mnav__ico"><?= icon('grid') ?></span><span class="mnav__label">Home</span><?= icon('arrow-up-right', 'mnav__go') ?></a>
    </div>
    <div class="mnav__row">
      <a href="about" class="mnav__link<?= $on_page('about.php') ? ' is-current' : '' ?>"><span class="mnav__ico"><?= icon('pin') ?></span><span class="mnav__label">About</span><?= icon('arrow-up-right', 'mnav__go') ?></a>
    </div>

    <div class="mnav__row" data-accordion>
      <button type="button" class="mnav__trigger" aria-expanded="false">
        <span class="mnav__ico"><?= icon('layers') ?></span><span class="mnav__label">Solutions</span> <?= icon('chevron-down', 'caret') ?>
      </button>
      <div class="mnav__sub"><div>
        <?php foreach ($nav_services as $svc): ?>
          <a href="services#<?= esc($svc['slug']) ?>">
            <?= esc($svc['name']) ?>
            <small><?= esc(excerpt_text($svc['short_description'], 62)) ?></small>
          </a>
        <?php endforeach; ?>
      </div></div>
    </div>

    <div class="mnav__row" data-accordion>
      <button type="button" class="mnav__trigger" aria-expanded="false">
        <span class="mnav__ico"><?= icon('product') ?></span><span class="mnav__label">Work</span> <?= icon('chevron-down', 'caret') ?>
      </button>
      <div class="mnav__sub"><div>
        <?php foreach ($work_links as $link): ?>
          <a href="<?= esc($link['href']) ?>"><?= esc($link['label']) ?><small><?= esc($link['desc']) ?></small></a>
        <?php endforeach; ?>
      </div></div>
    </div>

    <div class="mnav__row" data-accordion>
      <button type="button" class="mnav__trigger" aria-expanded="false">
        <span class="mnav__ico"><?= icon('flow') ?></span><span class="mnav__label">Insights</span> <?= icon('chevron-down', 'caret') ?>
      </button>
      <div class="mnav__sub"><div>
        <a href="blog">Latest writing<small>How we think about building technology.</small></a>
        <?php foreach ($post_categories as $cat): ?>
          <a href="blog?category=<?= urlencode($cat['slug']) ?>"><?= esc($cat['name']) ?></a>
        <?php endforeach; ?>
      </div></div>
    </div>

    <div class="mnav__row" data-accordion>
      <button type="button" class="mnav__trigger" aria-expanded="false">
        <span class="mnav__ico"><?= icon('book') ?></span><span class="mnav__label">Academy</span> <?= icon('chevron-down', 'caret') ?>
      </button>
      <div class="mnav__sub"><div>
        <a href="academy">All courses<small>Cohort-based courses taught by Gravensoft engineers.</small></a>
        <a href="showcase">Showcase<small>Capstone projects from Academy learners.</small></a>
        <a href="learn/login">Learner sign in<small>Continue where you left off.</small></a>
      </div></div>
    </div>
    <div class="mnav__row">
      <a href="team" class="mnav__link<?= $on_page('team.php') ? ' is-current' : '' ?>"><span class="mnav__ico"><?= icon('users') ?></span><span class="mnav__label">Team</span><?= icon('arrow-up-right', 'mnav__go') ?></a>
    </div>
    <div class="mnav__row">
      <a href="contact" class="mnav__link<?= $on_page('contact.php') ? ' is-current' : '' ?>"><span class="mnav__ico"><?= icon('mail') ?></span><span class="mnav__label">Contact</span><?= icon('arrow-up-right', 'mnav__go') ?></a>
    </div>

    <?php if ($mnav_acad): ?>
    <a class="mnav__acad" href="academy">
      <img src="assets/images/photos/learners-laptops.jpg" alt="" loading="lazy" decoding="async">
      <span class="mnav__acad-body">
        <span class="mnav__acad-tag">Gravensoft Academy</span>
        <strong>Learn from the engineers who build it</strong>
        <span><?= $mnav_acad['next'] ? 'Next intake ' . esc(date('j M', strtotime($mnav_acad['next']))) . ' · ' : '' ?><?= (int) $mnav_acad['n'] ?> courses</span>
      </span>
      <span class="mnav__acad-go"><?= icon('arrow-right') ?></span>
    </a>
    <?php endif; ?>

  </div>

  <div class="mnav__foot">
    <div class="mnav__actions">
      <a href="contact" class="btn">Start a project <?= icon('arrow-right') ?></a>
      <button class="theme-btn" type="button" data-theme-toggle aria-label="Switch to dark or light theme" data-theme-mobile>
        <svg viewBox="0 0 16 16" class="i-sun" aria-hidden="true"><circle cx="8" cy="8" r="3" fill="none" stroke="currentColor" stroke-width="1.5"/><path d="M8 1.5v1.5M8 13v1.5M1.5 8H3M13 8h1.5M3.4 3.4l1 1M11.6 11.6l1 1M3.4 12.6l1-1M11.6 4.4l1-1" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
        <svg viewBox="0 0 16 16" class="i-moon" aria-hidden="true"><path d="M13.5 9.6A5.6 5.6 0 0 1 6.4 2.5a5.6 5.6 0 1 0 7.1 7.1Z" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/></svg>
      </button>
    </div>
    <div class="mnav__meta">
      <p><a href="mailto:<?= esc($s['contact_email']) ?>"><?= esc($s['contact_email']) ?></a> · <?= esc($s['contact_address']) ?></p>
      <div class="mnav__social">
        <?php if ($s['social_linkedin']): ?><a href="<?= esc($s['social_linkedin']) ?>" rel="noopener me">LinkedIn</a><?php endif; ?>
        <?php if ($s['social_x']): ?><a href="<?= esc($s['social_x']) ?>" rel="noopener me">X</a><?php endif; ?>
        <?php if ($s['social_instagram']): ?><a href="<?= esc($s['social_instagram']) ?>" rel="noopener me">Instagram</a><?php endif; ?>
      </div>
    </div>
  </div>
</div>
