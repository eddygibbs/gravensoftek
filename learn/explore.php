<?php
/**
 * Explore: the course catalogue inside the portal, so a signed-in learner
 * browses, compares and enrols without leaving the Academy.
 */
declare(strict_types=1);

require __DIR__ . '/includes/init.php';
$me = require_student();
$uid = (int) $me['id'];

$q = mb_substr(get_str('q'), 0, 80);
$cat = get_str('category');
$level = get_str('level');
$soon = get_str('soon') === '1';

$categories = course_categories();
$validCats = array_column($categories, 'slug');
if (!in_array($cat, $validCats, true)) {
    $cat = '';
}

$all = catalogue_courses(['per' => 100])['items'];
$list = catalogue_courses(['q' => $q, 'category' => $cat, 'level' => $level, 'per' => 100])['items'];

// What this learner already has, keyed by course id.
$mine = [];
foreach (db_all('SELECT * FROM enrolments WHERE learner_id = ?', [$uid]) as $e) {
    $mine[(int) $e['course_id']] = $e;
}

// Seats on each course's next intake.
$next = [];
$openFrom = academy_now()->modify('-' . LATE_JOIN_DAYS . ' days')->format('Y-m-d');
$intakes = db_all(
    "SELECT i.*, c.title, c.slug, c.id AS cid, cat.accent
       FROM intakes i JOIN courses c ON c.id = i.course_id AND c.status = 'published'
       LEFT JOIN course_categories cat ON cat.id = c.category_id
      WHERE i.status = 'scheduled' AND i.starts_on >= ?
      ORDER BY i.starts_on ASC",
    [$openFrom]
);
$taken = intake_seats_taken(array_column($intakes, 'id'));
foreach ($intakes as &$in) {
    $in['seats_left'] = max(0, (int) $in['seats'] - ($taken[(int) $in['id']] ?? 0));
    $next[(int) $in['cid']] ??= $in;
}
unset($in);

if ($soon) {
    $cutoff = academy_now()->modify('+21 days')->format('Y-m-d');
    $list = array_values(array_filter($list, static fn($c) => isset($next[(int) $c['id']]) && $next[(int) $c['id']]['starts_on'] <= $cutoff));
}

// Pick one course to feature: same category as something they study, not yet theirs.
$theirCats = [];
foreach ($all as $c) {
    if (isset($mine[(int) $c['id']])) {
        $theirCats[$c['category_slug']] = true;
    }
}
$feature = null;
foreach ($all as $c) {
    if (!isset($mine[(int) $c['id']]) && isset($theirCats[$c['category_slug']])) {
        $feature = $c;
        break;
    }
}
foreach ($all as $c) {
    if (!$feature && !isset($mine[(int) $c['id']])) {
        $feature = $c;
    }
}
$filtering = $q !== '' || $cat !== '' || $level !== '' || $soon;

$counts = array_count_values(array_column($all, 'category_slug'));
$starting = array_slice(array_values(array_filter($intakes, static fn($i) => $i['seats_left'] > 0)), 0, 6);

/** State of a course for this learner: label, tone and where the button goes. */
$stateOf = static function (array $c) use ($mine): ?array {
    $e = $mine[(int) $c['id']] ?? null;
    if (!$e) {
        return null;
    }
    if (enrolment_has_access($e)) {
        return $e['status'] === 'completed' ? ['Completed', 'real'] : ['Enrolled · ' . (int) $e['progress_pct'] . '%', 'real'];
    }
    return match ($e['status']) {
        'awaiting_confirmation' => ['Payment being confirmed', 'progress'],
        'pending_payment' => ['Payment due', 'progress'],
        default => null,
    };
};

$filterUrl = static function (array $set) use ($q, $cat, $level, $soon): string {
    $p = array_filter(array_merge(['q' => $q, 'category' => $cat, 'level' => $level, 'soon' => $soon ? '1' : ''], $set), static fn($v) => $v !== '' && $v !== null);
    return 'explore.php' . ($p ? '?' . http_build_query($p) : '') . '#catalogue';
};

portal_start(['title' => 'Explore courses', 'me' => $me, 'active' => 'explore', 'wide' => true,
    'lead' => 'Cohort courses taught by the engineers who build Gravensoft systems. Pick an intake and pay without leaving your account.']);
?>

<?php if ($feature && !$filtering): ?>
  <?php $fn = $next[(int) $feature['id']] ?? null; $price = course_price($feature, $fn); ?>
  <section class="xfeature tone-<?= esc($feature['accent'] ?? 'maroon') ?>" aria-label="Recommended for you">
    <a class="xfeature__media" href="explore_course?slug=<?= urlencode($feature['slug']) ?>" tabindex="-1" aria-hidden="true"><?= course_cover($feature, 'xfeature__img') ?></a>
    <div class="xfeature__body">
      <p class="xfeature__kicker"><?= $theirCats ? 'Next step for you' : 'A good place to start' ?></p>
      <h2 class="xfeature__title"><a href="explore_course?slug=<?= urlencode($feature['slug']) ?>"><?= esc($feature['title']) ?></a></h2>
      <p class="xfeature__sub"><?= esc(excerpt_text($feature['subtitle'], 170)) ?></p>
      <ul class="xfacts">
        <li><strong><?= (int) $feature['duration_weeks'] ?> weeks</strong><span>cohort</span></li>
        <li><strong><?= (int) $feature['lesson_count'] ?></strong><span>lessons</span></li>
        <li><strong><?= esc(level_label($feature['level'])) ?></strong><span>level</span></li>
        <?php if ($fn): ?><li><strong><?= esc(date('j M', strtotime($fn['starts_on']))) ?></strong><span><?= plural($fn['seats_left'], 'seat') ?> left</span></li><?php endif; ?>
      </ul>
      <div class="xfeature__foot">
        <span class="xprice"><?= $price['model'] === 'free' ? 'Free' : ($price['model'] === 'subscription' ? esc(ugx($price['monthly'])) . '<small> / month</small>' : esc(ugx($price['price']))) ?></span>
        <a class="btn" href="explore_course?slug=<?= urlencode($feature['slug']) ?>">See the course <?= icon('arrow-right') ?></a>
      </div>
    </div>
  </section>
<?php endif; ?>

<div class="xlayout" id="catalogue">
  <div class="xlayout__main">

    <form class="xsearch" method="get" action="explore#catalogue" role="search">
      <label class="sr-only" for="xq">Search courses</label>
      <span class="xsearch__field"><?= icon('search') ?><input id="xq" type="search" name="q" value="<?= esc($q) ?>" placeholder="Search by topic, tool or instructor"></span>
      <label class="sr-only" for="xlevel">Level</label>
      <select id="xlevel" name="level">
        <option value="">Any level</option>
        <?php foreach (LEVELS as $k => $label): ?><option value="<?= esc($k) ?>"<?= $level === $k ? ' selected' : '' ?>><?= esc($label) ?></option><?php endforeach; ?>
      </select>
      <?php if ($cat): ?><input type="hidden" name="category" value="<?= esc($cat) ?>"><?php endif; ?>
      <button class="btn btn--sm" type="submit">Search</button>
    </form>

    <nav class="xtabs" aria-label="Subjects">
      <a href="<?= esc($filterUrl(['category' => ''])) ?>"<?= $cat === '' ? ' aria-current="page"' : '' ?>>All <span><?= count($all) ?></span></a>
      <?php foreach ($categories as $k): ?>
        <?php if (empty($counts[$k['slug']])) { continue; } ?>
        <a class="tone-<?= esc($k['accent']) ?>" href="<?= esc($filterUrl(['category' => $k['slug']])) ?>"<?= $cat === $k['slug'] ? ' aria-current="page"' : '' ?>><i aria-hidden="true"></i><?= esc($k['name']) ?> <span><?= (int) $counts[$k['slug']] ?></span></a>
      <?php endforeach; ?>
      <a class="xtabs__soon" href="<?= esc($filterUrl(['soon' => $soon ? '' : '1'])) ?>"<?= $soon ? ' aria-current="page"' : '' ?>><?= icon('clock') ?>Starting in 3 weeks</a>
    </nav>

    <?php if ($filtering): ?>
      <p class="xcount"><?= plural(count($list), 'course') ?><?= $q !== '' ? ' for “' . esc($q) . '”' : '' ?> · <a href="explore">Clear filters</a></p>
    <?php endif; ?>

    <?php if (!$list): ?>
      <div class="panel xempty">
        <h2>Nothing matches that yet.</h2>
        <p>Try a broader word such as “web”, “data” or “ESP32”, or clear the filters to see every course.</p>
        <a class="btn btn--ghost btn--sm" href="explore">Show all courses</a>
      </div>
    <?php else: ?>
      <div class="xgrid">
        <?php foreach ($list as $c): ?>
          <?php $st = $stateOf($c); $n = $next[(int) $c['id']] ?? null; $own = isset($mine[(int) $c['id']]) && enrolment_has_access($mine[(int) $c['id']]); ?>
          <article class="xcard tone-<?= esc($c['accent'] ?? 'maroon') ?>">
            <a class="xcard__link" href="<?= $own ? 'course?id=' . (int) $c['id'] : 'explore_course?slug=' . urlencode($c['slug']) ?>">
              <div class="xcard__cover">
                <?= course_cover($c, 'xcard__img') ?>
                <?php if ($st): ?><span class="chip chip--<?= esc($st[1]) ?> xcard__state"><?= esc($st[0]) ?></span><?php endif; ?>
              </div>
              <div class="xcard__body">
                <p class="xcard__kicker"><i aria-hidden="true"></i><?= esc($c['category_name']) ?> · <?= esc(level_label($c['level'])) ?></p>
                <h3 class="xcard__title"><?= esc($c['title']) ?></h3>
                <p class="xcard__sub"><?= esc(excerpt_text($c['subtitle'], 110)) ?></p>
                <ul class="xcard__meta">
                  <li><?= icon('clock') ?><?= (int) $c['duration_weeks'] ?> weeks</li>
                  <li><?= icon('book') ?><?= plural((int) $c['lesson_count'], 'lesson') ?></li>
                  <?php if ($n): ?><li class="<?= $n['seats_left'] <= 5 ? 'is-low' : '' ?>"><?= icon('users') ?><?= $n['seats_left'] > 0 ? plural($n['seats_left'], 'seat') . ' left' : 'Intake full' ?></li><?php endif; ?>
                </ul>
                <div class="xcard__foot">
                  <span class="xcard__teacher"><?= avatar(['name' => $c['instructor_name']], 'avatar avatar--sm') ?><?= esc($c['instructor_name']) ?></span>
                  <span class="xcard__price"><?= $own ? 'Continue' : ($c['pricing_model'] === 'free' ? 'Free' : ($c['pricing_model'] === 'subscription' ? esc(ugx((int) $c['monthly_price_ugx'])) . '<small>/mo</small>' : esc(ugx((int) $c['price_ugx'])))) ?></span>
                </div>
              </div>
            </a>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

  <aside class="xlayout__rail" aria-label="Intakes starting soon">
    <div class="xrail">
      <h2>Starting soon</h2>
      <p class="xrail__lead">Next intakes with seats left.</p>
      <?php if (!$starting): ?>
        <p class="xrail__lead">New intakes are being scheduled.</p>
      <?php endif; ?>
      <ol class="xrail__list">
        <?php foreach ($starting as $in): ?>
          <li class="tone-<?= esc($in['accent'] ?? 'maroon') ?>">
            <a href="explore_course?slug=<?= urlencode($in['slug']) ?>">
              <span class="xrail__date"><b><?= esc(date('j', strtotime($in['starts_on']))) ?></b><?= esc(date('M', strtotime($in['starts_on']))) ?></span>
              <span class="xrail__name"><?= esc($in['title']) ?><small><?= $in['starts_on'] <= today_sql() ? 'Running now, join this week' : 'Starts ' . esc(relative_day($in['starts_on'])) ?></small></span>
              <span class="xrail__seats<?= $in['seats_left'] <= 5 ? ' is-low' : '' ?>"><?= (int) $in['seats_left'] ?><small>seats</small></span>
            </a>
          </li>
        <?php endforeach; ?>
      </ol>
    </div>
    <div class="xrail xrail--help">
      <h2>How paying works</h2>
      <p>Pick an intake, then pay by MTN MoMo, Airtel Money or bank. Enter the transaction ID and your seat is held while we confirm, usually within a working day.</p>
      <a class="tlink" href="billing">Your billing <?= icon('arrow-up-right') ?></a>
    </div>
  </aside>
</div>

<?php portal_end(); ?>
