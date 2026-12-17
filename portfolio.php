<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/academy/bootstrap.php';

$slug = strtolower(get_str('u'));
$person = (academy_ready() && preg_match('/^[a-z0-9-]{3,40}$/', $slug))
    ? db_one('SELECT id, name, headline, bio, avatar_path, role FROM learners WHERE portfolio_slug = ? AND portfolio_public = 1 AND status = "active"', [$slug])
    : null;

if (!$person) {
    http_response_code(404);
    $page_title = 'Portfolio not found | Gravensoft Academy';
    $page_description = 'This portfolio is not available.';
    $meta_robots = 'noindex';
    $extra_css = ['assets/css/academy.css'];
    require __DIR__ . '/includes/header.php';
    require __DIR__ . '/includes/navbar.php';
    echo '<main id="main"><section class="band"><div class="wrap"><h1 class="d2">This portfolio is not public.</h1><p class="lede" style="margin-top:1rem">The learner may have made it private.</p><p style="margin-top:2rem"><a class="btn" href="showcase">See the Showcase</a></p></div></section></main>';
    require __DIR__ . '/includes/footer.php';
    exit;
}
academy_send_headers(false);
$pid = (int) $person['id'];
$work = db_all("SELECT s.*, c.title AS course_title, c.slug AS course_slug FROM showcase_items s JOIN courses c ON c.id = s.course_id WHERE s.learner_id = ? AND s.status = 'approved' ORDER BY s.approved_at DESC", [$pid]);
$certs = db_all('SELECT code, course_title, issued_at FROM certificates WHERE learner_id = ? AND revoked_at IS NULL ORDER BY issued_at DESC', [$pid]);

$page_title = $person['name'] . ': Portfolio · Gravensoft Academy';
$page_description = excerpt_text($person['headline'] ?: ($person['name'] . '’s projects and certificates from Gravensoft Academy.'), 155);
$page_path = 'portfolio.php?u=' . $slug;
$extra_css = ['assets/css/academy.css'];
$meta_robots = 'index, follow';

require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>
<main id="main" class="academy">
  <section class="phero">
    <div class="wrap">
      <div class="bio" style="align-items:center">
        <?= avatar($person, 'avatar avatar--xl') ?>
        <div>
          <h1 class="d2"><?= esc($person['name']) ?></h1>
          <?php if ($person['headline']): ?><p class="lede" style="margin-top:.4rem"><?= esc($person['headline']) ?></p><?php endif; ?>
        </div>
      </div>
      <?php if ($person['bio']): ?><p class="lede lede--wide" style="margin-top:1.5rem;max-width:62ch"><?= esc($person['bio']) ?></p><?php endif; ?>
    </div>
  </section>
  <section class="band band--tight">
    <div class="wrap">
      <div class="split split--top">
        <div>
          <h2 class="d3" style="margin-bottom:1.5rem">Capstone projects</h2>
          <?php if ($work): ?>
            <?php foreach ($work as $w): ?>
              <article class="show">
                <?php if ($w['image_path']): ?><div class="show__img"><img src="<?= esc($w['image_path']) ?>" alt="<?= esc($w['title']) ?>" loading="lazy"></div><?php endif; ?>
                <p class="chero__kicker"><a href="course?slug=<?= urlencode($w['course_slug']) ?>"><?= esc($w['course_title']) ?></a></p>
                <h3 style="margin-top:.4rem"><?= esc($w['title']) ?></h3>
                <p><?= esc((string) $w['summary']) ?></p>
                <?php if ($w['link_url']): ?><p style="margin-top:.75rem"><a class="tlink" href="<?= esc($w['link_url']) ?>" rel="noopener nofollow ugc" target="_blank">View project <?= icon('arrow-up-right') ?></a></p><?php endif; ?>
              </article>
            <?php endforeach; ?>
          <?php else: ?><p>Projects appear here once they are approved for publication.</p><?php endif; ?>
        </div>
        <div>
          <h2 class="d3" style="margin-bottom:1.5rem">Certificates</h2>
          <?php if ($certs): ?>
            <ul class="lists2" style="display:block"><?php foreach ($certs as $c): ?>
              <li style="display:flex;justify-content:space-between;gap:1rem;padding:.8rem 0;border-bottom:1px solid var(--line)"><span><strong style="color:var(--ink)"><?= esc($c['course_title']) ?></strong><br><span class="small"><?= esc(date('F Y', strtotime($c['issued_at']))) ?></span></span>
                <a class="tlink" href="verify?code=<?= urlencode($c['code']) ?>">Verify</a></li>
            <?php endforeach; ?></ul>
          <?php else: ?><p>No certificates yet.</p><?php endif; ?>
        </div>
      </div>
    </div>
  </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
