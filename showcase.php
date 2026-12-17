<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/academy/bootstrap.php';

$page_title       = 'Showcase | Capstone projects from Gravensoft Academy learners';
$page_description = 'Capstone projects built by Gravensoft Academy learners in AI, web development, IoT, robotics and mobile: reviewed and approved by their instructors.';
$page_path        = 'showcase.php';
$extra_css        = ['assets/css/academy.css'];
$breadcrumbs      = [['label' => 'Home', 'href' => ''], ['label' => 'Academy', 'href' => 'academy'], ['label' => 'Showcase', 'href' => 'showcase']];

$ready = academy_ready();
if ($ready) {
    academy_send_headers(false);
}

$course = get_str('course');
$page   = max(1, get_int('page', 1));
$show_items  = [];
$pager  = academy_paginate(0, 18, 1);
$courses = [];

if ($ready) {
    $where = "s.status = 'approved'";
    $params = [];
    if ($course !== '' && preg_match('/^[a-z0-9-]{1,220}$/', $course)) {
        $where .= ' AND c.slug = ?';
        $params[] = $course;
    }
    $total = (int) db_value("SELECT COUNT(*) FROM showcase_items s JOIN courses c ON c.id = s.course_id WHERE {$where}", $params, 0);
    $pager = academy_paginate($total, 18, $page);
    $show_items = db_all(
        "SELECT s.*, c.title AS course_title, c.slug AS course_slug, l.name AS learner_name, l.avatar_path,
                l.portfolio_public, l.portfolio_slug
         FROM showcase_items s JOIN courses c ON c.id = s.course_id JOIN learners l ON l.id = s.learner_id
         WHERE {$where} ORDER BY s.featured DESC, s.approved_at DESC LIMIT {$pager['per']} OFFSET {$pager['offset']}",
        $params
    );
    $courses = db_all("SELECT DISTINCT c.title, c.slug FROM showcase_items s JOIN courses c ON c.id = s.course_id WHERE s.status = 'approved' ORDER BY c.title");
}

require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>
<main id="main" class="academy">
  <section class="phero">
    <div class="wrap">
      <nav class="crumbs" aria-label="Breadcrumb">
        <a href="./">Home</a> <?= icon('chevron-right') ?> <a href="academy">Academy</a> <?= icon('chevron-right') ?> <span aria-current="page">Showcase</span>
      </nav>
      <div class="phero__grid">
        <h1 class="d1 phero__title" data-reveal>The end of <span class="em">the line.</span></h1>
        <div class="phero__copy" data-reveal style="--reveal-delay:80ms">
          <p class="lede">Every Academy course ends in a capstone: a working project built for a real problem. The ones below were reviewed by their instructor and published with the learner's permission.</p>
        </div>
      </div>
    </div>
  </section>

  <section class="band band--tight">
    <div class="wrap">
      <?php if ($courses): ?>
        <nav class="filters" aria-label="Filter by course">
          <a class="filters__btn<?= $course === '' ? ' is-active' : '' ?>" href="showcase">All courses</a>
          <?php foreach ($courses as $c): ?>
            <a class="filters__btn<?= $course === $c['slug'] ? ' is-active' : '' ?>" href="showcase?course=<?= urlencode($c['slug']) ?>"><?= esc($c['title']) ?></a>
          <?php endforeach; ?>
        </nav>
      <?php endif; ?>

      <?php if ($show_items): ?>
        <div class="showcase">
          <?php foreach ($show_items as $i => $it): ?>
            <article class="show" data-reveal style="--reveal-delay:<?= min($i, 5) * 50 ?>ms">
              <?php if ($it['image_path']): ?><div class="show__img"><img src="<?= esc($it['image_path']) ?>" alt="<?= esc($it['title']) ?>" loading="lazy"></div><?php endif; ?>
              <p class="chero__kicker"><a href="course?slug=<?= urlencode($it['course_slug']) ?>"><?= esc($it['course_title']) ?></a></p>
              <h3 style="margin-top:.4rem"><?= esc($it['title']) ?></h3>
              <?php if ($it['summary']): ?><p><?= esc(excerpt_text($it['summary'], 260)) ?></p><?php endif; ?>
              <div class="show__by">
                <?= avatar(['name' => $it['learner_name'], 'avatar_path' => $it['avatar_path']], 'avatar avatar--sm') ?>
                <?php if ((int) $it['portfolio_public'] === 1 && $it['portfolio_slug']): ?>
                  <a class="tlink" href="portfolio?u=<?= urlencode($it['portfolio_slug']) ?>"><?= esc($it['learner_name']) ?></a>
                <?php else: ?>
                  <span><?= esc($it['learner_name']) ?></span>
                <?php endif; ?>
                <?php if ($it['link_url']): ?><a class="tlink" style="margin-left:auto" href="<?= esc($it['link_url']) ?>" rel="noopener nofollow ugc" target="_blank">View project <?= icon('arrow-up-right') ?></a><?php endif; ?>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
        <?= pager_html($pager, static fn(int $p): string => 'showcase.php?' . http_build_query(array_filter(['course' => $course, 'page' => $p]))) ?>
      <?php else: ?>
        <div class="split split--top">
          <div class="empty" style="padding-top:0">
            <h2 class="d3">The first capstones are on their way.</h2>
            <p>Current cohorts are partway along their Paths. Capstones appear here as each intake finishes and instructors approve them for publication.</p>
            <p style="margin-top:1.5rem"><a class="btn" href="academy">See the courses <?= icon('arrow-right') ?></a></p>
          </div>
          <ol class="steps" style="grid-template-columns:minmax(0,1fr)">
            <li><span class="steps__n">Capstone</span><h3>Built for a real problem</h3><p>A deployed web system, a trained model with a decision memo, a field-ready IoT node, a published app.</p></li>
            <li><span class="steps__n">Review</span><h3>Graded against a rubric</h3><p>Instructors score the work, write feedback and approve it for the Showcase.</p></li>
          </ol>
        </div>
      <?php endif; ?>
    </div>
  </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
