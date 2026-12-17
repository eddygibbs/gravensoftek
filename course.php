<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/academy/bootstrap.php';

$course = academy_ready() ? course_by_slug(get_str('slug')) : null;

if (!$course) {
    http_response_code(404);
    $page_title = 'Course not found | Gravensoft Academy';
    $page_description = 'This course could not be found.';
    $meta_robots = 'noindex';
    $extra_css = ['assets/css/academy.css'];
    require __DIR__ . '/includes/header.php';
    require __DIR__ . '/includes/navbar.php';
    echo '<main id="main"><section class="band"><div class="wrap"><h1 class="d2">That course is not available.</h1>'
       . '<p class="lede" style="margin-top:1rem">It may have been renamed or closed to new learners.</p>'
       . '<p style="margin-top:2rem"><a class="btn" href="academy">See all courses ' . icon('arrow-right') . '</a></p></div></section></main>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

academy_run_jobs();
academy_send_headers(false);

$cid      = (int) $course['id'];
$path     = course_path($cid);
$totals   = course_totals($cid);
$intakes  = course_open_intakes($cid, 3);
$firstOpen = null;
foreach ($intakes as $in) {
    if ($in['seats_left'] > 0) {
        $firstOpen = $in;
        break;
    }
}
$price    = course_price($course, $firstOpen);
$template = json_decode((string) $course['live_template'], true) ?: [];
$days     = [1 => 'Mondays', 2 => 'Tuesdays', 3 => 'Wednesdays', 4 => 'Thursdays', 5 => 'Fridays', 6 => 'Saturdays', 7 => 'Sundays'];
$studio   = $template[0] ?? null;

// A signed-in learner sees their own state instead of the enrol button.
$me = null;
$enrolment = null;
if (isset($_COOKIE['gs_session'])) {
    $me = current_learner();
    $enrolment = $me ? enrolment_for((int) $me['id'], $cid) : null;
}

// Free preview lesson, readable without an account.
$preview = null;
$previewId = get_int('preview');
if ($previewId) {
    $preview = db_one('SELECT * FROM lessons WHERE id = ? AND course_id = ? AND is_preview = 1', [$previewId, $cid]);
}

$page_title       = $course['title'] . ' | Gravensoft Academy';
$wa_context       = 'the ' . $course['title'] . ' course';
$page_description = excerpt_text($course['summary'] ?: $course['subtitle'], 158);
$page_path        = 'course.php?slug=' . $course['slug'];
$extra_css        = ['assets/css/academy.css'];
$breadcrumbs      = [
    ['label' => 'Home', 'href' => ''],
    ['label' => 'Academy', 'href' => 'academy'],
    ['label' => $course['title'], 'href' => $page_path],
];

$offerPrice = $price['model'] === 'subscription' ? $price['monthly'] : $price['price'];
$extra_schema = json_ld([
    '@context' => 'https://schema.org',
    '@type' => 'Course',
    'name' => $course['title'],
    'description' => $course['summary'],
    'url' => site_url($page_path),
    'inLanguage' => 'en',
    'educationalLevel' => level_label($course['level']),
    'teaches' => lines_list($course['outcomes']),
    'provider' => ['@id' => site_url('#organization')],
    'offers' => [
        '@type' => 'Offer', 'category' => $price['model'] === 'free' ? 'Free' : 'Paid',
        'price' => $offerPrice, 'priceCurrency' => academy_setting('academy_currency', 'UGX'),
        'availability' => $firstOpen ? 'https://schema.org/InStock' : 'https://schema.org/SoldOut',
        'url' => site_url($page_path),
    ],
    'hasCourseInstance' => array_map(static fn(array $i): array => [
        '@type' => 'CourseInstance',
        'courseMode' => $course['delivery'] === 'hybrid' ? 'Blended' : 'Online',
        'startDate' => $i['starts_on'], 'endDate' => $i['ends_on'],
        'courseWorkload' => 'PT' . (int) $course['hours_per_week'] . 'H',
        'instructor' => ['@type' => 'Person', 'name' => $course['instructor_name']],
    ], $intakes),
]);

require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>

<main id="main" class="academy">

  <!-- ============================ HERO ============================ -->
  <section class="chero">
    <div class="wrap">
      <nav class="crumbs" aria-label="Breadcrumb">
        <a href="./">Home</a> <?= icon('chevron-right') ?>
        <a href="academy">Academy</a> <?= icon('chevron-right') ?>
        <span aria-current="page"><?= esc($course['title']) ?></span>
      </nav>
      <div class="chero__grid">
        <div>
          <p class="chero__kicker" data-reveal>
            <a href="academy?category=<?= urlencode((string) $course['category_slug']) ?>#courses"><span class="accent-dot accent-dot--<?= esc($course['accent'] ?? 'maroon') ?>"></span><?= esc($course['category_name']) ?></a>
            <span class="dot-sep">·</span><?= esc(level_label($course['level'])) ?>
            <?php if ($course['delivery'] === 'hybrid'): ?><span class="dot-sep">·</span>Online + Kampala lab<?php endif; ?>
          </p>
          <h1 class="d2 chero__title" data-reveal style="--reveal-delay:60ms"><?= esc($course['title']) ?></h1>
          <p class="lede chero__sub" data-reveal style="--reveal-delay:110ms"><?= esc($course['subtitle']) ?></p>
          <div class="cmeta" data-reveal style="--reveal-delay:160ms">
            <div><strong><?= (int) $course['duration_weeks'] ?> weeks</strong>cohort</div>
            <div><strong><?= (int) $course['hours_per_week'] ?> h</strong>per week</div>
            <div><strong><?= $totals['lessons'] ?></strong>lessons</div>
            <div><strong><?= $totals['assignments'] ?></strong>reviewed projects</div>
            <div><strong><?= esc($course['language']) ?></strong>language</div>
          </div>
          <p class="chero__teacher" data-reveal style="--reveal-delay:200ms">
            <?= avatar(['name' => $course['instructor_name'], 'avatar_path' => $course['instructor_avatar']], 'avatar') ?>
            <span>Taught by <strong><?= esc($course['instructor_name']) ?></strong><br><span style="color:var(--ink-3)"><?= esc($course['instructor_headline']) ?></span></span>
          </p>
        </div>
        <div class="chero__cover" data-reveal style="--reveal-delay:100ms"><?= course_cover($course) ?></div>
      </div>
    </div>
  </section>

  <section class="band band--tight" style="padding-top:clamp(1rem,3vw,2rem)">
    <div class="wrap">
      <div class="clayout">

        <!-- ========================== MAIN ========================== -->
        <div class="clayout__main">

          <?php if ($preview): ?>
          <section id="preview" class="pricecard" style="box-shadow:none">
            <p class="chero__kicker">Free preview</p>
            <h2 style="margin-top:.5rem"><?= esc($preview['title']) ?></h2>
            <div class="prose"><?= safe_html($preview['body']) ?></div>
            <p style="margin-top:1.5rem"><a class="tlink" href="course?slug=<?= urlencode($course['slug']) ?>#path">Back to The Path <?= icon('arrow-up-right') ?></a></p>
          </section>
          <?php endif; ?>

          <section>
            <h2>What you will be able to do</h2>
            <ul class="outcomes">
              <?php foreach (lines_list($course['outcomes']) as $o): ?>
                <li><?= icon('check') ?><span><?= esc($o) ?></span></li>
              <?php endforeach; ?>
            </ul>
          </section>

          <section>
            <h2>About this course</h2>
            <div class="prose"><?= safe_html($course['description']) ?></div>
          </section>

          <section id="path">
            <h2>The Path</h2>
            <p style="margin:-.5rem 0 1.75rem; max-width:60ch">
              <?= plural($totals['modules'], 'module') ?>, <?= plural($totals['lessons'] + $totals['assignments'], 'stop') ?> and a capstone at the end of the line.
              Lessons marked <em>free preview</em> can be read now.
            </p>
            <?= path_map($path, null, ['link' => static fn(array $it): ?string => ($it['type'] === 'lesson' && !empty($it['is_preview'])) ? 'course.php?slug=' . rawurlencode($course['slug']) . '&preview=' . (int) $it['id'] . '#preview' : null]) ?>
          </section>

          <?php if ($course['capstone_brief']): ?>
          <section>
            <div class="capstone">
              <span class="capstone__mark"><?= icon('layers') ?></span>
              <div>
                <h2>The capstone</h2>
                <p><?= esc($course['capstone_brief']) ?></p>
                <p style="margin-top:.75rem;font-size:.88rem">Approved capstones can be published to the <a href="showcase" style="color:#fff;text-decoration:underline">Academy Showcase</a>.</p>
              </div>
            </div>
          </section>
          <?php endif; ?>

          <?php if ($studio): ?>
          <section>
            <h2>Live studio</h2>
            <p style="max-width:60ch">A live session with <?= esc($course['instructor_name']) ?> every week on <strong><?= esc($days[(int) $studio['day']] ?? 'weekdays') ?> at <?= esc($studio['time']) ?></strong> East Africa Time, <?= (int) $studio['minutes'] ?> minutes, on Google Meet or Zoom. The link sits in your portal and opens 10 minutes before the start; recordings follow within a day.</p>
            <ol class="schedule" style="margin-top:1.25rem">
              <?php foreach (array_slice($template, 0, 6) as $t): ?>
                <li><time>Week <?= (int) $t['week'] ?></time><span><?= esc($t['title']) ?></span></li>
              <?php endforeach; ?>
              <?php if (count($template) > 6): ?><li><time>…</time><span><?= plural(count($template) - 6, 'more session') ?> through to demo day</span></li><?php endif; ?>
            </ol>
          </section>
          <?php endif; ?>

          <section>
            <div class="lists2">
              <div><h3>Who it is for</h3><ul><?php foreach (lines_list($course['audience']) as $a): ?><li><?= esc($a) ?></li><?php endforeach; ?></ul></div>
              <div><h3>Before you start</h3><ul><?php foreach (lines_list($course['requirements']) as $r): ?><li><?= esc($r) ?></li><?php endforeach; ?></ul></div>
            </div>
            <?php if ($course['tools']): ?><p style="margin-top:1.5rem;font-size:.92rem"><strong style="color:var(--ink)">Tools:</strong> <?= esc($course['tools']) ?></p><?php endif; ?>
          </section>

          <section>
            <h2>Your instructor</h2>
            <div class="bio">
              <?= avatar(['name' => $course['instructor_name'], 'avatar_path' => $course['instructor_avatar']], 'avatar avatar--xl') ?>
              <div>
                <h3><?= esc($course['instructor_name']) ?></h3>
                <p style="margin-top:.2rem;color:var(--ink-3)"><?= esc($course['instructor_headline']) ?></p>
                <p><?= esc($course['instructor_bio']) ?></p>
                <?php if ($course['instructor_expertise']): ?><ul class="tags"><?php foreach (split_list($course['instructor_expertise']) as $x): ?><li><?= esc($x) ?></li><?php endforeach; ?></ul><?php endif; ?>
              </div>
            </div>
          </section>
        </div>

        <!-- ======================== PRICE CARD ======================== -->
        <aside class="clayout__aside" aria-label="Enrolment">
          <div class="pricecard">
            <p class="pricecard__price">
              <?php if ($price['model'] === 'free'): ?>Free
              <?php elseif ($price['model'] === 'subscription'): ?><?= esc(ugx($price['monthly'])) ?> <small>/ month</small>
              <?php else: ?><?= esc(ugx($price['price'])) ?><?php if ($price['early_bird']): ?><span class="pricecard__was"><?= esc(ugx($price['list'])) ?></span><?php endif; ?>
              <?php endif; ?>
            </p>
            <?php if ($price['early_bird']): ?>
              <p class="pricecard__note">Early-bird price until <?= esc(date('j M', strtotime((string) $price['early_until']))) ?></p>
            <?php elseif ($price['model'] === 'subscription'): ?>
              <p class="pricecard__note pricecard__note--muted">Monthly access, cancel any time. Your progress is kept.</p>
            <?php elseif ($price['model'] === 'one_off' && $price['instalments'] > 1): ?>
              <p class="pricecard__note pricecard__note--muted">Or pay in <?= $price['instalments'] ?> instalments.</p>
            <?php endif; ?>

            <?php if ($me && is_instructor($me)): ?>
              <p class="pricecard__state">You are signed in with an instructor account. Instructor accounts teach and do not enrol.</p>
              <a class="btn btn--ghost btn--block" href="learn/teach/">Open your studio <?= icon('arrow-right') ?></a>
            <?php elseif ($enrolment && enrolment_has_access($enrolment)): ?>
              <p class="pricecard__state">You are enrolled. <?= (int) $enrolment['progress_pct'] ?>% complete.</p>
              <a class="btn btn--block" href="learn/course?id=<?= $cid ?>">Continue learning <?= icon('arrow-right') ?></a>
            <?php elseif ($enrolment && $enrolment['status'] === 'awaiting_confirmation'): ?>
              <p class="pricecard__state">Your payment is being confirmed. We will notify you when the course unlocks.</p>
              <a class="btn btn--ghost btn--block" href="learn/billing">View billing</a>
            <?php elseif ($intakes): ?>
              <form method="get" action="learn/checkout">
                <input type="hidden" name="course" value="<?= esc($course['slug']) ?>">
                <fieldset>
                  <legend>Choose an intake</legend>
                  <?php foreach ($intakes as $in): ?>
                    <?php $full = $in['seats_left'] <= 0; ?>
                    <label class="opt">
                      <input type="radio" name="intake" value="<?= (int) $in['id'] ?>"<?= ($firstOpen && (int) $firstOpen['id'] === (int) $in['id']) ? ' checked' : '' ?><?= $full ? ' disabled' : '' ?> required>
                      <span class="opt__box">
                        <span class="opt__main"><?= esc(date('j M Y', strtotime($in['starts_on']))) ?>
                          <small><?= $in['state'] === 'running' ? 'Started ' . esc(relative_day($in['starts_on'])) . ' · join this week' : 'Starts ' . esc(relative_day($in['starts_on'])) . ' · ends ' . esc(date('j M', strtotime($in['ends_on']))) ?></small></span>
                        <span class="opt__side<?= !$full && $in['seats_left'] <= 5 ? ' is-low' : '' ?>"><?= $full ? 'Full' : plural($in['seats_left'], 'seat') . ' left' ?></span>
                      </span>
                    </label>
                  <?php endforeach; ?>
                </fieldset>

                <?php if ($price['model'] === 'one_off' && $price['instalments'] > 1): ?>
                <fieldset>
                  <legend>Payment plan</legend>
                  <label class="opt"><input type="radio" name="plan" value="full" checked>
                    <span class="opt__box"><span class="opt__main">Pay in full<small>One payment, one receipt</small></span><span class="opt__side"><?= esc(ugx_short($price['price'])) ?></span></span></label>
                  <label class="opt"><input type="radio" name="plan" value="instalment">
                    <span class="opt__box"><span class="opt__main"><?= $price['instalments'] ?> instalments<small>First part unlocks the course</small></span><span class="opt__side"><?= esc(ugx_short(intdiv($price['price'], $price['instalments']))) ?> each</span></span></label>
                </fieldset>
                <?php endif; ?>

                <button class="btn btn--block" type="submit"<?= $firstOpen ? '' : ' disabled' ?>>
                  <?= $price['model'] === 'free' ? 'Enrol for free' : 'Enrol and pay' ?> <?= icon('arrow-right') ?>
                </button>
              </form>
              <p class="pricecard__small">
                <?= $price['model'] === 'free' ? 'Create a free account to start.' : 'Pay by MTN MoMo, Airtel Money or bank transfer. Your seat is held while we confirm.' ?>
              </p>
            <?php else: ?>
              <p class="pricecard__state" style="background:var(--paper-2);color:var(--ink-2)">The next intake will be announced shortly.</p>
            <?php endif; ?>
          </div>
        </aside>

      </div>
    </div>
  </section>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
