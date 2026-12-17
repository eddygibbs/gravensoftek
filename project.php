<?php
require_once __DIR__ . '/includes/config.php';

$s    = settings();
$slug = get_str('slug');
$project = $slug !== '' ? get_project($slug) : null;

if (!$project) {
    http_response_code(404);
    $page_title       = 'Project not found | Gravensoft Tech';
    $page_description = 'The project you are looking for is not available.';
    $page_path        = 'projects.php';
    require __DIR__ . '/includes/header.php';
    require __DIR__ . '/includes/navbar.php';
    ?>
    <main id="main">
      <section class="band">
        <div class="wrap wrap--narrow" style="text-align:center">
          <h1 class="d2">That project isn't here.</h1>
          <p class="lede" style="margin:1.25rem auto 2rem">
            It may have been renamed or unpublished. The full portfolio is one click away.
          </p>
          <a href="projects" class="btn">View all projects <?= icon('arrow-right') ?></a>
        </div>
      </section>
    </main>
    <?php
    require __DIR__ . '/includes/footer.php';
    exit;
}

$badge  = project_badge($project);
$images = get_project_images((int) $project['id']);
$others = array_values(array_filter(get_projects(['limit' => 4]), static fn($p) => $p['id'] !== $project['id']));
$others = array_slice($others, 0, 3);

$page_title       = $project['name'] . ' | ' . ($project['project_type'] ?: 'Project') . ' | Gravensoft Tech';
$page_description = excerpt_text($project['short_description'], 175);
$page_path        = 'project.php?slug=' . $project['slug'];
if ($project['image']) {
    $og_image_path = $project['image'];
}

$breadcrumbs = [
    ['label' => 'Home',     'href' => ''],
    ['label' => 'Projects', 'href' => 'projects'],
    ['label' => $project['name'], 'href' => 'project?slug=' . $project['slug']],
];

$extra_schema = json_ld([
    '@context'           => 'https://schema.org',
    '@type'              => 'CreativeWork',
    'name'               => $project['name'],
    'headline'           => $project['name'],
    'description'        => $project['short_description'],
    'url'                => site_url('project.php?slug=' . $project['slug']),
    'creator'            => ['@id' => site_url('#organization')],
    'about'              => $project['project_type'],
    'keywords'           => $project['technology'],
    'datePublished'      => $project['published_at'] ? date('c', strtotime($project['published_at'])) : null,
    'isPartOf'           => ['@id' => site_url('#website')],
]);

require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>

<main id="main">

  <section class="phero">
    <div class="wrap">
      <nav class="crumbs" aria-label="Breadcrumb">
        <a href="./">Home</a> <?= icon('chevron-right') ?>
        <a href="projects">Projects</a> <?= icon('chevron-right') ?>
        <span aria-current="page"><?= esc($project['name']) ?></span>
      </nav>

      <div class="phero__grid">
        <div data-reveal>
          <span class="chip chip--<?= esc($badge['tone']) ?>" style="margin-bottom:1.25rem"><?= esc($badge['label']) ?></span>
          <h1 class="d1 phero__title"><?= esc($project['name']) ?></h1>
        </div>
        <div class="phero__copy" data-reveal style="--reveal-delay:80ms">
          <p class="lede"><?= esc($project['short_description']) ?></p>
          <?php if ($project['external_url']): ?>
            <p style="margin-top:1.25rem">
              <a href="<?= esc($project['external_url']) ?>" class="tlink" rel="noopener">
                Visit the project <?= icon('arrow-up-right') ?>
              </a>
            </p>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </section>

  <!-- Primary visual -->
  <section class="wrap">
    <div class="gt-visual" style="background:var(--paper-2)" data-reveal>
      <?= visual_or_image($project['image'], $project['visual'], $project['name'] . ' interface', true, 'contain') ?>
    </div>
  </section>

  <!-- Facts -->
  <section class="wrap">
    <dl class="pdetail__meta" data-reveal>
      <?php if ($project['project_type']): ?>
        <div><dt>Type</dt><dd><?= esc($project['project_type']) ?></dd></div>
      <?php endif; ?>
      <?php if ($project['category_name']): ?>
        <div><dt>Discipline</dt><dd><?= esc($project['category_name']) ?></dd></div>
      <?php endif; ?>
      <?php if ($project['technology']): ?>
        <div><dt>Technology</dt><dd><?= esc($project['technology']) ?></dd></div>
      <?php endif; ?>
      <div><dt>Status</dt><dd><?= esc($badge['label']) ?></dd></div>
      <?php if ($project['published_at']): ?>
        <div><dt>Published</dt><dd><?= esc(format_date($project['published_at'], 'F Y')) ?></dd></div>
      <?php endif; ?>
    </dl>
  </section>

  <!-- Narrative -->
  <?php if ($project['full_description']): ?>
  <section class="band">
    <div class="wrap">
      <div class="split split--top" data-reveal>
        <div>
          <h2 class="d3">The thinking behind it.</h2>
          <figure class="figure" style="margin-top:2rem">
            <div class="figure__body"><?= visual((string) $project['visual']) ?></div>
            <figcaption>The core screen of the system, drawn from the working build.</figcaption>
          </figure>
        </div>
        <div>
          <?php foreach (preg_split('/\n\s*\n/', trim($project['full_description'])) as $para): ?>
            <p class="lede lede--wide" style="margin-bottom:1.25rem"><?= esc(trim($para)) ?></p>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </section>
  <?php endif; ?>

  <!-- Gallery -->
  <?php if ($images): ?>
  <section class="band band--paper band--tight">
    <div class="wrap">
      <div class="grid-2">
        <?php foreach ($images as $img): ?>
          <figure class="figure" data-reveal>
            <div class="figure__body">
              <img src="<?= esc($img['image_path']) ?>" alt="<?= esc($img['caption'] ?: $project['name']) ?>" loading="lazy" decoding="async">
            </div>
            <?php if ($img['caption']): ?>
              <figcaption><?= esc($img['caption']) ?></figcaption>
            <?php endif; ?>
          </figure>
        <?php endforeach; ?>
      </div>
    </div>
  </section>
  <?php endif; ?>

  <!-- More work -->
  <?php if ($others): ?>
  <section class="band band--paper">
    <div class="wrap">
      <div class="opener" data-reveal>
        <h2 class="d2">More work.</h2>
        <p class="opener__copy lede">Other builds and studies from the same practice.</p>
      </div>
      <div class="posts">
        <?php foreach ($others as $other): ?>
          <?php $ob = project_badge($other); ?>
          <article class="acard" data-reveal>
            <a href="project?slug=<?= urlencode($other['slug']) ?>" style="display:flex;flex-direction:column;height:100%">
              <div class="acard__media" style="position:relative">
                <span class="chip chip--<?= esc($ob['tone']) ?> pcard__badge"><?= esc($ob['label']) ?></span>
                <?= visual_or_image($other['image'], $other['visual'], $other['name']) ?>
              </div>
              <div class="artmeta"><strong><?= esc($other['project_type'] ?: 'Project') ?></strong></div>
              <h3 class="acard__title"><?= esc($other['name']) ?></h3>
              <p class="acard__excerpt"><?= esc(excerpt_text($other['short_description'], 110)) ?></p>
              <div class="acard__foot">
                <span class="artmeta"><?= esc($other['technology'] ? explode(',', $other['technology'])[0] : '') ?></span>
                <span class="acard__arrow"><?= icon('arrow-up-right') ?></span>
              </div>
            </a>
          </article>
        <?php endforeach; ?>
      </div>
      <div style="margin-top:clamp(2rem,4vw,3rem)" data-reveal>
        <a href="projects" class="btn btn--ghost">All projects <?= icon('arrow-right') ?></a>
      </div>
    </div>
  </section>
  <?php endif; ?>

</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
