<?php
require_once __DIR__ . '/includes/config.php';

$s = settings();

$category_slug = get_str('category');
$category = null;
if ($category_slug !== '') {
    $category = db_one('SELECT * FROM categories WHERE kind = "post" AND slug = ? LIMIT 1', [$category_slug]);
    if (!$category) {
        $category_slug = '';
    }
}

$page_title = $category
    ? $category['name'] . ' | Insights | Gravensoft Tech'
    : 'Insights | Technology writing from Gravensoft Tech';

$page_description = $category
    ? 'Writing on ' . strtolower($category['name']) . ' from Gravensoft Tech: practical technology perspective from an engineering studio in Kampala, Uganda.'
    : 'Insights from Gravensoft Tech on building software, AI and data systems, IoT and digital transformation for organisations working in real-world conditions.';
$page_path = $category ? 'blog.php?category=' . $category['slug'] : 'blog.php';

$breadcrumbs = [
    ['label' => 'Home',     'href' => ''],
    ['label' => 'Insights', 'href' => 'blog'],
];
if ($category) {
    $breadcrumbs[] = ['label' => $category['name'], 'href' => 'blog?category=' . $category['slug']];
}

$query_options = $category ? ['category_id' => (int) $category['id']] : [];
$all_posts = get_posts($query_options);

// The newest article leads the page; the rest fall into a mixed rhythm.
$featured = null;
$rest = $all_posts;
if (!$category && $all_posts) {
    foreach ($all_posts as $i => $p) {
        if ((int) $p['featured'] === 1) {
            $featured = $p;
            unset($rest[$i]);
            break;
        }
    }
    if (!$featured) {
        $featured = array_shift($rest);
    }
    $rest = array_values($rest);
}

$categories = get_categories('post');

$extra_schema = json_ld([
    '@context'    => 'https://schema.org',
    '@type'       => 'Blog',
    '@id'         => site_url('blog.php#blog'),
    'url'         => site_url('blog.php'),
    'name'        => 'Insights | Gravensoft Tech',
    'description' => $page_description,
    'publisher'   => ['@id' => site_url('#organization')],
    'inLanguage'  => 'en-UG',
    'blogPost'    => array_map(static fn($p) => [
        '@type'         => 'BlogPosting',
        'headline'      => $p['title'],
        'description'   => $p['excerpt'],
        'url'           => site_url('blog-post.php?slug=' . $p['slug']),
        'datePublished' => $p['published_at'] ? date('c', strtotime($p['published_at'])) : null,
        'author'        => ['@type' => 'Organization', 'name' => $p['author_name'] ?: $s['company_name']],
        'publisher'     => ['@id' => site_url('#organization')],
    ], $all_posts),
]);

require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';

/** Card markup shared by every article tile on the page. */
function article_card(array $post, string $modifier = '', int $excerptLength = 130, int $delay = 0): void
{
    ?>
    <article class="acard <?= $modifier ?>" data-reveal style="--reveal-delay:<?= $delay ?>ms">
      <a href="blog-post?slug=<?= urlencode($post['slug']) ?>" style="display:flex;flex-direction:column;height:100%">
        <div class="acard__media">
          <?= visual_or_image($post['featured_image'], $post['visual'], $post['title']) ?>
        </div>
        <div class="artmeta">
          <strong><?= esc($post['category_name'] ?? 'Insight') ?></strong>
        </div>
        <h3 class="acard__title"><?= esc($post['title']) ?></h3>
        <p class="acard__excerpt"><?= esc(excerpt_text($post['excerpt'], $excerptLength)) ?></p>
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
    <?php
}
?>

<main id="main">

  <!-- ============================ HERO ============================ -->
  <section class="phero">
    <div class="wrap">
      <nav class="crumbs" aria-label="Breadcrumb">
        <a href="./">Home</a> <?= icon('chevron-right') ?>
        <?php if ($category): ?>
          <a href="blog">Insights</a> <?= icon('chevron-right') ?>
          <span aria-current="page"><?= esc($category['name']) ?></span>
        <?php else: ?>
          <span aria-current="page">Insights</span>
        <?php endif; ?>
      </nav>

      <div class="phero__grid">
        <h1 class="d1 phero__title" data-reveal>
          <?php if ($category): ?>
            <?= esc($category['name']) ?>
          <?php else: ?>
            Thinking about what comes <span class="em">next.</span>
          <?php endif; ?>
        </h1>
        <div class="phero__copy" data-reveal style="--reveal-delay:80ms">
          <p class="lede">
            <?php if ($category && $category['description']): ?>
              <?= esc($category['description']) ?>
            <?php else: ?>
              What we have learned building systems that have to survive real conditions: 
              written for the people commissioning technology as much as the people
              building it.
            <?php endif; ?>
          </p>
        </div>
      </div>
    </div>
  </section>

  <!-- ========================= CATEGORIES ========================= -->
  <?php if ($categories): ?>
  <section class="wrap">
    <nav class="filters" aria-label="Filter insights by topic">
      <a href="blog" class="filters__btn<?= $category ? '' : ' is-active' ?>">All</a>
      <?php foreach ($categories as $cat): ?>
        <a href="blog?category=<?= urlencode($cat['slug']) ?>"
           class="filters__btn<?= ($category && $category['id'] === $cat['id']) ? ' is-active' : '' ?>">
          <?= esc($cat['name']) ?>
        </a>
      <?php endforeach; ?>
      <span class="filters__count"><?= count($all_posts) ?> <?= count($all_posts) === 1 ? 'article' : 'articles' ?></span>
    </nav>
  </section>
  <?php endif; ?>

  <!-- ====================== FEATURED ARTICLE ====================== -->
  <?php if ($featured): ?>
  <section class="band band--tight">
    <div class="wrap">
      <a href="blog-post?slug=<?= urlencode($featured['slug']) ?>" class="feature" data-reveal>
        <div>
          <div class="artmeta">
            <strong><?= esc($featured['category_name'] ?? 'Insight') ?></strong>
          </div>
          <h2 class="feature__title"><?= esc($featured['title']) ?></h2>
          <p class="lede"><?= esc(excerpt_text($featured['excerpt'], 230)) ?></p>
          <div class="acard__foot" style="justify-content:flex-start; gap:1.25rem">
            <span class="artmeta">
              <?= esc(format_date($featured['published_at'], 'j F Y')) ?>
              <span class="dot-sep">·</span>
              <?= (int) $featured['reading_minutes'] ?> min read
            </span>
            <span class="tlink">Read the article <?= icon('arrow-up-right') ?></span>
          </div>
        </div>
        <div class="feature__media">
          <?= visual_or_image($featured['featured_image'], $featured['visual'], $featured['title'], true) ?>
        </div>
      </a>
    </div>
  </section>
  <?php endif; ?>

  <!-- ======================= LATEST INSIGHTS ====================== -->
  <?php if ($rest): ?>
  <section class="band band--paper">
    <div class="wrap">

      <div class="opener" data-reveal>
        <h2 class="d2"><?= $category ? 'More on this topic.' : 'Latest insights.' ?></h2>
        <p class="opener__copy lede">
          Practical writing on software, data, connected systems and the organisational
          work that decides whether any of it gets used.
        </p>
      </div>

      <div class="posts">
        <?php foreach ($rest as $i => $post): ?>
          <?php
            // A deliberately uneven rhythm: one wide card, two standard,
            // then compact rows — so the page never reads as a card grid.
            $cycle = $i % 5;
            $modifier = ['acard--wide', '', '', 'acard--row', 'acard--row'][$cycle];
            $length   = $cycle === 0 ? 190 : 120;
          ?>
          <?php article_card($post, $modifier, $length, min($i, 5) * 60); ?>
        <?php endforeach; ?>
      </div>

    </div>
  </section>
  <?php endif; ?>

  <?php if (!$all_posts): ?>
  <section class="band">
    <div class="wrap">
      <p class="lede">
        <?= $category ? 'Nothing published under this topic yet.' : 'No articles have been published yet. Add them through the admin panel under Posts.' ?>
      </p>
      <p style="margin-top:1.5rem"><a href="blog" class="btn btn--ghost">All insights <?= icon('arrow-right') ?></a></p>
    </div>
  </section>
  <?php endif; ?>

  <!-- ============================ CTA ============================= -->
  <section class="band band--tight">
    <div class="wrap">
      <div class="split split--top" data-reveal>
        <h2 class="d3">Working on something this touches?</h2>
        <div>
          <p class="lede">
            If any of the above describes a problem you are living with, we would rather
            talk about your version of it than write about ours.
          </p>
          <div style="margin-top:1.75rem">
            <a href="contact" class="btn">Start a conversation <?= icon('arrow-right') ?></a>
          </div>
        </div>
      </div>
    </div>
  </section>

</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
