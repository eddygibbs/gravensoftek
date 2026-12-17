<?php
require_once __DIR__ . '/includes/config.php';

$s = settings();

$page_title       = 'Projects | Software, AI, IoT & data systems | Gravensoft Tech';
$page_description = 'Selected work from Gravensoft Tech: farm intelligence, smart waste monitoring, property operations, institution management, analytics dashboards and connected security systems, engineered end to end.';
$page_path        = 'projects.php';

$breadcrumbs = [
    ['label' => 'Home',     'href' => ''],
    ['label' => 'Projects', 'href' => 'projects'],
];

$projects = get_projects();
$filters  = get_project_filters($projects);

// The filter also works without JavaScript: ?filter=iot renders server-side.
$active_filter = strtolower(get_str('filter', 'all'));
if ($active_filter !== 'all' && !isset($filters[$active_filter])) {
    $active_filter = 'all';
}

$visible_count = 0;
foreach ($projects as $p) {
    $tags = array_map('strtolower', split_list($p['filters'] ?? ''));
    if ($active_filter === 'all' || in_array($active_filter, $tags, true)) {
        $visible_count++;
    }
}

/**
 * Asymmetric composition. The first project runs full width, then the grid
 * alternates between wide and narrow columns with vertical offsets, so the
 * page never falls into an even three-column rhythm.
 */
$project_total = count($projects);
$layout_for = static function (int $i) use ($project_total): string {
    if ($i === 0) {
        return 'folio__item folio__item--lead';
    }
    // A last project that would sit alone in its row runs full width instead.
    if ($i === $project_total - 1 && ($i - 1) % 2 === 0) {
        return 'folio__item folio__item--lead';
    }
    return [
        'folio__item folio__item--wide',
        'folio__item folio__item--narrow folio__item--offset',
        'folio__item folio__item--narrow',
        'folio__item folio__item--wide folio__item--offset',
        'folio__item',
        'folio__item',
    ][($i - 1) % 6];
};

$extra_schema = json_ld([
    '@context'        => 'https://schema.org',
    '@type'           => 'CollectionPage',
    'url'             => site_url('projects.php'),
    'name'            => 'Projects | Gravensoft Tech',
    'description'     => $page_description,
    'isPartOf'        => ['@id' => site_url('#website')],
    'mainEntity'      => [
        '@type'           => 'ItemList',
        'itemListElement' => array_map(static function ($p, $i) {
            return [
                '@type'    => 'ListItem',
                'position' => $i + 1,
                'item'     => [
                    '@type'            => 'CreativeWork',
                    'name'             => $p['name'],
                    'description'      => $p['short_description'],
                    'url'              => site_url('project.php?slug=' . $p['slug']),
                    'creator'          => ['@id' => site_url('#organization')],
                    'about'            => $p['project_type'],
                ],
            ];
        }, $projects, array_keys($projects)),
    ],
]);

require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>

<main id="main">

  <!-- ============================ HERO ============================ -->
  <section class="phero">
    <div class="wrap">
      <nav class="crumbs" aria-label="Breadcrumb">
        <a href="./">Home</a> <?= icon('chevron-right') ?> <span aria-current="page">Projects</span>
      </nav>

      <div class="phero__grid">
        <h1 class="d1 phero__title" data-reveal>
          Things we've built.<br>Systems we've <span class="em">imagined.</span>
        </h1>
        <div class="phero__copy" data-reveal style="--reveal-delay:80ms">
          <p class="lede">
            Each project below shows a real interface, data model or device
            architecture rather than a description of one.
          </p>
          <p class="prose-note" style="margin-top:1rem">
            Filter by discipline, or open any project to see how the problem was framed,
            what was built and which technology carries it.
          </p>
        </div>
      </div>
    </div>
  </section>

  <!-- ========================== PORTFOLIO ========================= -->
  <section class="band band--tight">
    <div class="wrap">

      <?php if ($filters): ?>
      <div class="filters" data-filters role="group" aria-label="Filter projects by discipline">
        <button type="button" class="filters__btn<?= $active_filter === 'all' ? ' is-active' : '' ?>"
                data-filter="all" aria-pressed="<?= $active_filter === 'all' ? 'true' : 'false' ?>">All</button>
        <?php foreach ($filters as $key => $label): ?>
          <button type="button" class="filters__btn<?= $active_filter === $key ? ' is-active' : '' ?>"
                  data-filter="<?= esc($key) ?>" aria-pressed="<?= $active_filter === $key ? 'true' : 'false' ?>">
            <?= esc($label) ?>
          </button>
        <?php endforeach; ?>
        <span class="filters__count" data-filter-count aria-live="polite">
          <?= $visible_count ?> <?= $visible_count === 1 ? 'project' : 'projects' ?>
        </span>
      </div>
      <?php endif; ?>

      <div class="folio" data-folio>
        <?php foreach ($projects as $i => $project): ?>
          <?php
            $badge  = project_badge($project);
            $tags   = implode(' ', array_map('strtolower', split_list($project['filters'] ?? '')));
            $hidden = ($active_filter !== 'all' && strpos(' ' . $tags . ' ', ' ' . $active_filter . ' ') === false);
          ?>
          <article class="<?= $layout_for($i) ?><?= $hidden ? ' is-hidden' : '' ?>"
                   data-tags="<?= esc($tags) ?>"
                   data-reveal style="--reveal-delay:<?= min($i, 4) * 70 ?>ms">
            <a href="project?slug=<?= urlencode($project['slug']) ?>" class="pcard">

              <div class="pcard__media">
                <span class="chip chip--<?= esc($badge['tone']) ?> pcard__badge"><?= esc($badge['label']) ?></span>
                <?= visual_or_image($project['image'], $project['visual'], $project['name'], $i === 0) ?>
              </div>

              <div class="pcard__body">
                <span class="pcard__cat">
                  <?= esc($project['project_type'] ?: ($project['category_name'] ?? 'Project')) ?>
                  <?php if ($project['category_name']): ?>
                    <span class="dot-sep">·</span><?= esc($project['category_name']) ?>
                  <?php endif; ?>
                </span>
                <h2 class="pcard__title"><?= esc($project['name']) ?></h2>
                <span class="pcard__arrow"><?= icon('arrow-up-right') ?></span>
                <p class="pcard__desc"><?= esc(excerpt_text($project['short_description'], $i === 0 ? 210 : 140)) ?></p>
                <?php if ($project['technology']): ?>
                  <span class="pcard__tech"><?= esc($project['technology']) ?></span>
                <?php endif; ?>
              </div>

            </a>
          </article>
        <?php endforeach; ?>
      </div>

      <?php if (!$projects): ?>
        <p class="lede" style="padding-block:3rem">
          No projects have been published yet. Add them through the admin panel under
          Projects.
        </p>
      <?php endif; ?>

    </div>
  </section>

  <!-- ============================ CTA ============================= -->
  <section class="band band--tight">
    <div class="wrap">
      <div class="split split--top" data-reveal>
        <h2 class="d3">Have something specific in mind?</h2>
        <div>
          <p class="lede">
            If one of these resembles the problem you are trying to solve, tell us where
            yours differs. That difference is usually the whole project.
          </p>
          <div style="margin-top:1.75rem">
            <a href="contact" class="btn">Start a project <?= icon('arrow-right') ?></a>
          </div>
        </div>
      </div>
    </div>
  </section>

</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
