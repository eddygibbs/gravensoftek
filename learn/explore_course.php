<?php
/**
 * A course seen from inside the portal: what it covers, The Path, the
 * live studio, the instructor, and enrolment straight into checkout.
 */
declare(strict_types=1);

require __DIR__ . '/includes/init.php';
$me = require_student();

$course = course_by_slug(get_str('slug'));
if (!$course) {
    flash('error', 'That course is not available. It may have been renamed or closed to new learners.');
    redirect('explore');
}

$cid       = (int) $course['id'];
$path      = course_path($cid);
$totals    = course_totals($cid);
$intakes   = course_open_intakes($cid, 3);
$firstOpen = null;
foreach ($intakes as $in) {
    if ($in['seats_left'] > 0) {
        $firstOpen = $in;
        break;
    }
}
$price     = course_price($course, $firstOpen);
$template  = json_decode((string) $course['live_template'], true) ?: [];
$studio    = $template[0] ?? null;
$days      = [1 => 'Mondays', 2 => 'Tuesdays', 3 => 'Wednesdays', 4 => 'Thursdays', 5 => 'Fridays', 6 => 'Saturdays', 7 => 'Sundays'];
$enrolment = enrolment_for((int) $me['id'], $cid);
$hasAccess = enrolment_has_access($enrolment);

$preview = null;
if ($previewId = get_int('preview')) {
    $preview = db_one('SELECT * FROM lessons WHERE id = ? AND course_id = ? AND is_preview = 1', [$previewId, $cid]);
}

$self = 'explore_course.php?slug=' . rawurlencode($course['slug']);

portal_start(['title' => $course['title'], 'me' => $me, 'active' => 'explore', 'wide' => true, 'nohead' => true,
    'crumbs' => [['label' => 'Explore', 'href' => 'explore'], ['label' => (string) $course['category_name'], 'href' => 'explore?category=' . urlencode((string) $course['category_slug']) . '#catalogue'], ['label' => $course['title']]]]);
?>

<section class="xhero tone-<?= esc($course['accent'] ?? 'maroon') ?>">
  <div class="xhero__card">
    <p class="xhero__kicker"><i aria-hidden="true"></i><?= esc($course['category_name']) ?> · <?= esc(level_label($course['level'])) ?><?= $course['delivery'] === 'hybrid' ? ' · Online + Kampala lab' : '' ?></p>
    <h1 class="xhero__title"><?= esc($course['title']) ?></h1>
    <p class="xhero__sub"><?= esc($course['subtitle']) ?></p>
    <ul class="xfacts">
      <li><strong><?= (int) $course['duration_weeks'] ?> weeks</strong><span>cohort</span></li>
      <li><strong><?= (int) $course['hours_per_week'] ?> h</strong><span>per week</span></li>
      <li><strong><?= (int) $totals['lessons'] ?></strong><span>lessons</span></li>
      <li><strong><?= (int) $totals['assignments'] ?></strong><span>reviewed projects</span></li>
    </ul>
    <p class="xhero__teacher"><?= avatar(['name' => $course['instructor_name'], 'avatar_path' => $course['instructor_avatar'] ? $SITE . $course['instructor_avatar'] : null], 'avatar') ?><span>Taught by <strong><?= esc($course['instructor_name']) ?></strong><small><?= esc((string) $course['instructor_headline']) ?></small></span></p>
  </div>
  <div class="xhero__media"><?= course_cover($course, 'xhero__img') ?></div>
</section>

<nav class="xjump" aria-label="On this page">
  <a href="#overview">Overview</a>
  <a href="#path">The Path</a>
  <?php if ($studio): ?><a href="#studio">Live studio</a><?php endif; ?>
  <a href="#instructor">Instructor</a>
</nav>

<div class="xdetail">
  <div class="xdetail__main">

    <?php if ($preview): ?>
      <section class="panel xpreview" id="preview">
        <p class="xhero__kicker">Free preview</p>
        <h2><?= esc($preview['title']) ?></h2>
        <div class="prose"><?= safe_html($preview['body']) ?></div>
        <p style="margin-top:1.25rem"><a class="tlink" href="<?= esc($self) ?>#path">Back to The Path <?= icon('arrow-up-right') ?></a></p>
      </section>
    <?php endif; ?>

    <section class="panel" id="overview">
      <h2 class="xh">What you will be able to do</h2>
      <ul class="outcomes">
        <?php foreach (lines_list($course['outcomes']) as $o): ?><li><?= icon('check') ?><span><?= esc($o) ?></span></li><?php endforeach; ?>
      </ul>
      <h2 class="xh" style="margin-top:2rem">About this course</h2>
      <div class="prose"><?= safe_html($course['description']) ?></div>
      <div class="lists2" style="margin-top:2rem">
        <div><h3>Who it is for</h3><ul><?php foreach (lines_list($course['audience']) as $a): ?><li><?= esc($a) ?></li><?php endforeach; ?></ul></div>
        <div><h3>Before you start</h3><ul><?php foreach (lines_list($course['requirements']) as $r): ?><li><?= esc($r) ?></li><?php endforeach; ?></ul></div>
      </div>
      <?php if ($course['tools']): ?><p class="xtools"><strong>Tools</strong> <?= esc($course['tools']) ?></p><?php endif; ?>
    </section>

    <section class="panel" id="path">
      <div class="xh-row">
        <h2 class="xh">The Path</h2>
        <span class="xmuted"><?= plural($totals['modules'], 'module') ?> · <?= plural($totals['lessons'] + $totals['assignments'], 'stop') ?> · capstone</span>
      </div>
      <p class="xmuted" style="margin-bottom:1.5rem">Lessons marked free preview open right here.</p>
      <?= path_map($path, null, ['link' => static fn(array $it): ?string => ($it['type'] === 'lesson' && !empty($it['is_preview'])) ? $self . '&preview=' . (int) $it['id'] . '#preview' : null]) ?>
      <?php if ($course['capstone_brief']): ?>
        <div class="capstone" style="margin-top:1.75rem">
          <span class="capstone__mark"><?= icon('layers') ?></span>
          <div><h3>The capstone</h3><p><?= esc($course['capstone_brief']) ?></p></div>
        </div>
      <?php endif; ?>
    </section>

    <?php if ($studio): ?>
    <section class="panel" id="studio">
      <h2 class="xh">Live studio</h2>
      <p>Every week with <?= esc($course['instructor_name']) ?> on <strong><?= esc($days[(int) $studio['day']] ?? 'weekdays') ?> at <?= esc($studio['time']) ?></strong> East Africa Time, <?= (int) $studio['minutes'] ?> minutes, on Google Meet or Zoom. Join from the session page; recordings follow within a day.</p>
      <ol class="schedule" style="margin-top:1.25rem">
        <?php foreach (array_slice($template, 0, 6) as $t): ?><li><time>Week <?= (int) $t['week'] ?></time><span><?= esc($t['title']) ?></span></li><?php endforeach; ?>
        <?php if (count($template) > 6): ?><li><time>Then</time><span><?= plural(count($template) - 6, 'more session') ?> through to demo day</span></li><?php endif; ?>
      </ol>
    </section>
    <?php endif; ?>

    <section class="panel" id="instructor">
      <h2 class="xh">Your instructor</h2>
      <div class="bio">
        <?= avatar(['name' => $course['instructor_name'], 'avatar_path' => $course['instructor_avatar'] ? $SITE . $course['instructor_avatar'] : null], 'avatar avatar--xl') ?>
        <div>
          <h3><?= esc($course['instructor_name']) ?></h3>
          <p class="xmuted" style="margin-top:.2rem"><?= esc((string) $course['instructor_headline']) ?></p>
          <p><?= esc((string) $course['instructor_bio']) ?></p>
          <?php if ($course['instructor_expertise']): ?><ul class="tags"><?php foreach (split_list($course['instructor_expertise']) as $x): ?><li><?= esc($x) ?></li><?php endforeach; ?></ul><?php endif; ?>
        </div>
      </div>
    </section>
  </div>

  <aside class="xdetail__aside" aria-label="Enrolment">
    <div class="pricecard xenrol">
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
        <p class="pricecard__note pricecard__note--muted">Or pay in <?= (int) $price['instalments'] ?> instalments.</p>
      <?php endif; ?>

      <?php if ($hasAccess): ?>
        <p class="pricecard__state">You are enrolled. <?= (int) $enrolment['progress_pct'] ?>% complete.</p>
        <a class="btn btn--block" href="course?id=<?= $cid ?>">Continue learning <?= icon('arrow-right') ?></a>
      <?php elseif ($enrolment && $enrolment['status'] === 'awaiting_confirmation'): ?>
        <p class="pricecard__state">Your payment is being confirmed. We will notify you when the course unlocks.</p>
        <a class="btn btn--ghost btn--block" href="billing">View billing</a>
      <?php elseif ($enrolment && $enrolment['status'] === 'pending_payment'): ?>
        <p class="pricecard__state">Your seat is waiting for payment.</p>
        <a class="btn btn--block" href="checkout?course=<?= esc($course['slug']) ?>">Complete payment <?= icon('arrow-right') ?></a>
      <?php elseif ($intakes): ?>
        <form method="get" action="checkout">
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
              <span class="opt__box"><span class="opt__main"><?= (int) $price['instalments'] ?> instalments<small>First part unlocks the course</small></span><span class="opt__side"><?= esc(ugx_short(intdiv($price['price'], $price['instalments']))) ?> each</span></span></label>
          </fieldset>
          <?php endif; ?>
          <button class="btn btn--block" type="submit"<?= $firstOpen ? '' : ' disabled' ?>><?= $price['model'] === 'free' ? 'Enrol for free' : 'Enrol and pay' ?> <?= icon('arrow-right') ?></button>
        </form>
        <p class="pricecard__small"><?= $price['model'] === 'free' ? 'You start straight away.' : 'Pay by MTN MoMo, Airtel Money or bank transfer. Your seat is held while we confirm.' ?></p>
      <?php else: ?>
        <p class="pricecard__state">The next intake will be announced shortly.</p>
      <?php endif; ?>

      <ul class="xenrol__incl">
        <li><?= icon('signal') ?>Weekly live studio, recorded</li>
        <li><?= icon('check') ?>Written feedback on every project</li>
        <li><?= icon('layers') ?>Verifiable certificate</li>
      </ul>
    </div>
  </aside>
</div>

<?php portal_end(); ?>
