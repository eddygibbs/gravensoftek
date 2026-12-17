<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/academy/bootstrap.php';

$page_title       = 'Academy | Cohort courses in AI, web, IoT and mobile | Gravensoft Tech';
$wa_context       = 'Academy courses and intakes';
$page_description = 'Gravensoft Academy: cohort-based courses in AI engineering, full-stack web development, IoT, robotics, React and React Native, taught live by the engineers who build Gravensoft systems in Kampala. Pay by mobile money.';
$page_path        = 'academy.php';
$extra_css        = ['assets/css/academy.css'];
$breadcrumbs      = [['label' => 'Home', 'href' => ''], ['label' => 'Academy', 'href' => 'academy']];

$ready = academy_ready();
if ($ready) {
    academy_run_jobs();
    academy_send_headers(false);
}

$q        = mb_substr(get_str('q'), 0, 80);
$category = get_str('category');
$level    = get_str('level');
$page     = max(1, get_int('page', 1));
$cats     = $ready ? course_categories() : [];
if ($category !== '' && !in_array($category, array_column($cats, 'slug'), true)) {
    $category = '';
}
if ($level !== '' && !isset(LEVELS[$level])) {
    $level = '';
}
$filtered = $q !== '' || $category !== '' || $level !== '';
$hold     = (int) academy_setting('academy_hold_hours', '48');

$result  = $ready ? catalogue_courses(['q' => $q, 'category' => $category, 'level' => $level, 'page' => $page, 'per' => 9]) : ['items' => [], 'total' => 0, 'pager' => academy_paginate(0, 9, 1)];
$courses = $result['items'];
$sizes   = $ready ? route_sizes(array_column($courses, 'id')) : [];

// Departures board: the next intakes across the catalogue.
$departures = $ready ? db_all(
    "SELECT i.*, c.title, c.slug, c.duration_weeks, cat.accent
     FROM intakes i JOIN courses c ON c.id = i.course_id LEFT JOIN course_categories cat ON cat.id = c.category_id
     WHERE c.status = 'published' AND i.status = 'scheduled' AND i.starts_on > ?
     ORDER BY i.starts_on ASC, c.display_order ASC LIMIT 5",
    [today_sql()]
) : [];
$taken = intake_seats_taken(array_column($departures, 'id'));

$instructors = $ready ? db_all(
    "SELECT l.id, l.name, l.headline, l.expertise, l.avatar_path, COUNT(c.id) AS courses
     FROM learners l JOIN courses c ON c.instructor_id = l.id AND c.status = 'published'
     WHERE l.role = 'instructor' AND l.status = 'active'
     GROUP BY l.id ORDER BY courses DESC, l.name LIMIT 12"
) : [];

$stats = $ready ? db_one(
    "SELECT (SELECT COUNT(*) FROM courses WHERE status='published') AS courses,
            (SELECT COUNT(*) FROM lessons l JOIN courses c ON c.id=l.course_id WHERE c.status='published') AS lessons,
            (SELECT COUNT(*) FROM live_sessions s JOIN courses c ON c.id=s.course_id WHERE c.status='published' AND s.starts_at > NOW() AND s.status='scheduled') AS sessions"
) : null;

if ($courses) {
    $extra_schema = json_ld([
        '@context' => 'https://schema.org',
        '@type' => 'ItemList',
        'name' => 'Gravensoft Academy courses',
        'itemListElement' => array_map(static fn(array $c, int $i): array => [
            '@type' => 'ListItem', 'position' => $i + 1, 'url' => site_url('course.php?slug=' . $c['slug']), 'name' => $c['title'],
        ], $courses, array_keys($courses)),
    ]);
}

$url_for = static function (array $over = []) use ($q, $category, $level): string {
    $params = array_filter(array_merge(['q' => $q, 'category' => $category, 'level' => $level], $over), static fn($v) => $v !== '' && $v !== null && $v !== 1);
    return 'academy.php' . ($params ? '?' . http_build_query($params) : '');
};

require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>

<main id="main" class="academy">

  <!-- ============================ HERO ============================ -->
  <section class="ahero">
    <div class="wrap">
      <nav class="crumbs" aria-label="Breadcrumb">
        <a href="./">Home</a> <?= icon('chevron-right') ?> <span aria-current="page">Academy</span>
      </nav>

      <div class="ahero__grid">
        <div>
          <h1 class="d1 ahero__title" data-reveal>Learn it from the people who <span class="em">build it.</span></h1>
          <p class="lede ahero__lede" data-reveal style="--reveal-delay:80ms">
            Small cohorts, live studio sessions and real projects, taught by the engineers
            behind Gravensoft's AI, web, IoT and mobile work. Every course ends in a capstone
            you can show an employer.
          </p>
          <div class="ahero__cta" data-reveal style="--reveal-delay:140ms">
            <a href="#courses" class="btn">Browse courses <?= icon('arrow-down') ?></a>
            <a href="learn/login" class="tlink">Learner sign in <?= icon('arrow-up-right') ?></a>
          </div>
          <?php if ($stats): ?>
          <dl class="ahero__facts" data-reveal style="--reveal-delay:200ms">
            <div><dt>Courses</dt><dd><?= (int) $stats['courses'] ?></dd></div>
            <div><dt>Lessons</dt><dd><?= (int) $stats['lessons'] ?></dd></div>
            <div><dt>Live sessions scheduled</dt><dd><?= (int) $stats['sessions'] ?></dd></div>
          </dl>
          <?php endif; ?>
        </div>

        <?php if ($departures): ?>
        <aside class="board" aria-label="Next intakes" data-reveal style="--reveal-delay:120ms">
          <div class="board__head">
            <span>Next departures</span>
            <time datetime="<?= esc(today_sql()) ?>"><?= esc(date('D j M')) ?></time>
          </div>
          <ol class="board__rows">
            <?php foreach ($departures as $d): ?>
              <?php $left = max(0, (int) $d['seats'] - ($taken[(int) $d['id']] ?? 0)); ?>
              <li>
                <a href="course?slug=<?= urlencode($d['slug']) ?>" class="board__row">
                  <span class="board__date"><strong><?= esc(date('j', strtotime($d['starts_on']))) ?></strong><?= esc(date('M', strtotime($d['starts_on']))) ?></span>
                  <span class="board__line accent-bar--<?= esc($d['accent'] ?? 'maroon') ?>"></span>
                  <span class="board__name"><?= esc($d['title']) ?><small><?= (int) $d['duration_weeks'] ?> weeks · <?= esc(relative_day($d['starts_on'])) ?></small></span>
                  <span class="board__seats<?= $left <= 5 ? ' is-low' : '' ?>"><?= $left ?><small>seats</small></span>
                </a>
              </li>
            <?php endforeach; ?>
          </ol>
          <p class="board__foot">Seats are held for <?= $hold ?> hours while a mobile money payment is confirmed.</p>
        </aside>
        <?php endif; ?>
      </div>
    </div>
  </section>

  <?php if (!$ready): ?>
  <section class="band band--tight"><div class="wrap">
    <p class="lede">The Academy is being prepared. Please check back shortly.</p>
  </div></section>
  <?php else: ?>

  <!-- ========================== CATALOGUE ========================= -->
  <section class="band band--tight" id="courses">
    <div class="wrap">

      <form class="afilter" method="get" action="academy#courses" role="search">
        <label class="afilter__search">
          <span class="sr-only">Search courses</span>
          <?= icon('search') ?>
          <input type="search" name="q" value="<?= esc($q) ?>" placeholder="Search: React, ESP32, machine learning…" maxlength="80" autocomplete="off">
        </label>
        <label class="afilter__select">
          <span class="sr-only">Level</span>
          <select name="level">
            <option value="">All levels</option>
            <?php foreach (LEVELS as $key => $label): ?>
              <option value="<?= esc($key) ?>"<?= $level === $key ? ' selected' : '' ?>><?= esc($label) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <?php if ($category !== ''): ?><input type="hidden" name="category" value="<?= esc($category) ?>"><?php endif; ?>
        <button class="btn btn--sm" type="submit">Search</button>
      </form>

      <nav class="filters" aria-label="Course categories">
        <a class="filters__btn<?= $category === '' ? ' is-active' : '' ?>" href="<?= esc($url_for(['category' => ''])) ?>#courses"<?= $category === '' ? ' aria-current="page"' : '' ?>>All subjects</a>
        <?php foreach ($cats as $cat): ?>
          <a class="filters__btn<?= $category === $cat['slug'] ? ' is-active' : '' ?>" href="<?= esc($url_for(['category' => $cat['slug']])) ?>#courses"<?= $category === $cat['slug'] ? ' aria-current="page"' : '' ?>>
            <span class="accent-dot accent-dot--<?= esc($cat['accent']) ?>"></span><?= esc($cat['name']) ?>
          </a>
        <?php endforeach; ?>
        <span class="filters__count" aria-live="polite"><?= plural($result['total'], 'course') ?><?= $filtered ? ' found' : '' ?></span>
      </nav>

      <?php if ($courses): ?>
        <div class="catalogue">
          <?php foreach ($courses as $i => $c): ?>
            <?php $variant = (!$filtered && $page === 1 && $i === 0) ? 'lead' : ''; ?>
            <div class="catalogue__item<?= $variant ? ' catalogue__item--lead' : '' ?>" data-reveal style="--reveal-delay:<?= min($i, 4) * 60 ?>ms">
              <?= course_card($c, $sizes[(int) $c['id']] ?? [], $variant) ?>
            </div>
          <?php endforeach; ?>
        </div>
        <?= pager_html($result['pager'], static fn(int $p): string => $url_for(['page' => $p]) . '#courses') ?>
      <?php else: ?>
        <div class="empty">
          <h2 class="d4">No course matches that yet.</h2>
          <p>Try a broader search, or <a class="tlink" href="academy#courses">see every course</a>. If you want something we do not teach, <a class="tlink" href="contact">tell us</a>: new courses start from requests like yours.</p>
        </div>
      <?php endif; ?>
    </div>
  </section>

  <!-- ======================== HOW IT WORKS ======================== -->
  <section class="band band--paper">
    <div class="wrap">
      <div class="opener" data-reveal>
        <h2 class="d2">How a cohort runs.</h2>
        <p class="opener__copy lede">Each course is a line with a fixed set of stops: lessons, assignments, live studios and a capstone at the end. You travel it with a small group that starts and finishes together.</p>
      </div>
      <ol class="steps" data-reveal>
        <li><span class="steps__n">01</span><h3>Pick an intake</h3><p>Courses start every few weeks. Choose a start date with seats left; the next ones are always on the board.</p></li>
        <li><span class="steps__n">02</span><h3>Pay by mobile money or bank</h3><p>Send the fee to the Academy's MTN, Airtel or bank account, enter the transaction ID, and your seat is held while we confirm it.</p></li>
        <li><span class="steps__n">03</span><h3>Follow The Path</h3><p>Lessons, assignments with written feedback, and a weekly live studio with your instructor. Recordings if you miss one.</p></li>
        <li><span class="steps__n">04</span><h3>Ship a capstone</h3><p>Finish with a real project, a verifiable certificate and, if you choose, a place in the public Showcase.</p></li>
      </ol>
    </div>
  </section>

  <!-- ======================== INSTRUCTORS ========================= -->
  <?php if ($instructors): ?>
  <section class="band">
    <div class="wrap">
      <div class="opener" data-reveal>
        <h2 class="d2">Taught by working engineers.</h2>
        <p class="opener__copy lede">Instructors teach what they ship at Gravensoft every week. Every assignment is reviewed by a person, not a script.</p>
      </div>
      <div class="teachers">
        <?php foreach ($instructors as $i => $t): ?>
          <article class="teacher" data-reveal style="--reveal-delay:<?= $i * 70 ?>ms">
            <?= avatar($t, 'avatar avatar--lg') ?>
            <div>
              <h3 class="teacher__name"><?= esc($t['name']) ?></h3>
              <p class="teacher__role"><?= esc($t['headline']) ?></p>
              <?php if ($t['expertise']): ?>
                <ul class="tags"><?php foreach (array_slice(split_list($t['expertise']), 0, 4) as $skill): ?><li><?= esc($skill) ?></li><?php endforeach; ?></ul>
              <?php endif; ?>
              <p class="teacher__count"><?= plural((int) $t['courses'], 'course') ?></p>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
      <p class="teachers__apply" data-reveal>Engineer or designer with something to teach? <a class="tlink" href="teach">Apply to teach <?= icon('arrow-up-right') ?></a></p>
    </div>
  </section>
  <?php endif; ?>

  <!-- =========================== FAQ ============================== -->
  <section class="band band--tight band--paper">
    <div class="wrap">
      <div class="split split--top">
        <div data-reveal>
          <h2 class="d3">Questions people ask first.</h2>
          <p class="lede" style="margin-top:1rem">Anything else: <a class="tlink" href="mailto:<?= esc(academy_setting('academy_support_email', 'academy@gravensoft.tech')) ?>"><?= esc(academy_setting('academy_support_email', 'academy@gravensoft.tech')) ?></a></p>
          <p style="margin-top:1.5rem"><a class="tlink" href="verify">Verify a certificate <?= icon('arrow-up-right') ?></a> &nbsp; <a class="tlink" href="showcase">See the Showcase <?= icon('arrow-up-right') ?></a></p>
        </div>
        <div class="faq" data-reveal>
          <details><summary>How do I pay?</summary><p>At checkout you will see the Academy's MTN Mobile Money, Airtel Money and bank details. Pay, then enter the transaction ID. Your seat is held for <?= $hold ?> hours while the payment is confirmed, usually within one working day, and a numbered receipt appears in your billing history.</p></details>
          <details><summary>Can I pay in instalments?</summary><p>Most one-off courses can be paid in two parts: the first unlocks the course, the second is due before the capstone. React courses are paid monthly and can be cancelled any time.</p></details>
          <details><summary>What if I miss a live session?</summary><p>Every studio session is recorded and attached to its page, with the slides and code, within a day.</p></details>
          <details><summary>Do I need my own equipment?</summary><p>A laptop for every course. IoT and robotics courses use a component kit, listed on the course page, that you buy from local suppliers.</p></details>
          <details><summary>Is the certificate recognised?</summary><p>Each certificate carries a code and QR link that anyone can check on the verification page, alongside your capstone if you publish it.</p></details>
        </div>
      </div>
    </div>
  </section>

  <?php endif; ?>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
