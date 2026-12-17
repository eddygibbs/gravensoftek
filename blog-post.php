<?php
require_once __DIR__ . '/includes/config.php';

$s    = settings();
$slug = get_str('slug');
$post = $slug !== '' ? get_post($slug) : null;

if (!$post) {
    http_response_code(404);
    $page_title       = 'Article not found | Gravensoft Tech';
    $page_description = 'The article you are looking for is not available.';
    $page_path        = 'blog.php';
    require __DIR__ . '/includes/header.php';
    require __DIR__ . '/includes/navbar.php';
    ?>
    <main id="main">
      <section class="band">
        <div class="wrap wrap--narrow" style="text-align:center">
          <h1 class="d2">That article isn't here.</h1>
          <p class="lede" style="margin:1.25rem auto 2rem">
            It may have been renamed or unpublished. Everything we have written is on the
            Insights page.
          </p>
          <a href="blog" class="btn">All insights <?= icon('arrow-right') ?></a>
        </div>
      </section>
    </main>
    <?php
    require __DIR__ . '/includes/footer.php';
    exit;
}

$related = get_related_posts($post, 3);
$author  = $post['author_name'] ?: $s['company_name'];

$page_title       = $post['seo_title'] ?: ($post['title'] . ' | Gravensoft Tech');
$page_description = $post['seo_description'] ?: excerpt_text($post['excerpt'] ?: $post['content'], 175);
$page_path        = 'blog-post.php?slug=' . $post['slug'];
$page_type        = 'article';
if ($post['featured_image']) {
    $og_image_path = $post['featured_image'];
}

$breadcrumbs = [
    ['label' => 'Home',     'href' => ''],
    ['label' => 'Insights', 'href' => 'blog'],
    ['label' => $post['title'], 'href' => 'blog-post?slug=' . $post['slug']],
];

$article_schema = [
    '@context'         => 'https://schema.org',
    '@type'            => 'BlogPosting',
    'headline'         => $post['title'],
    'description'      => $post['excerpt'],
    'articleBody'      => excerpt_text($post['content'], 5000),
    'url'              => site_url('blog-post.php?slug=' . $post['slug']),
    'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => site_url('blog-post.php?slug=' . $post['slug'])],
    'datePublished'    => $post['published_at'] ? date('c', strtotime($post['published_at'])) : null,
    'dateModified'     => $post['updated_at'] ? date('c', strtotime($post['updated_at'])) : null,
    'author'           => ['@type' => 'Organization', 'name' => $author, '@id' => site_url('#organization')],
    'publisher'        => ['@id' => site_url('#organization')],
    'inLanguage'       => 'en-UG',
    'isPartOf'         => ['@id' => site_url('blog.php#blog')],
    'wordCount'        => str_word_count(strip_tags((string) $post['content'])),
];
if ($post['category_name']) {
    $article_schema['articleSection'] = $post['category_name'];
}
if ($post['tags']) {
    $article_schema['keywords'] = $post['tags'];
}
if ($post['featured_image']) {
    $article_schema['image'] = site_url($post['featured_image']);
}
$extra_schema = json_ld($article_schema);

$share_url   = rawurlencode(site_url('blog-post.php?slug=' . $post['slug']));
$share_title = rawurlencode($post['title']);

require __DIR__ . '/includes/header.php';
require __DIR__ . '/includes/navbar.php';
?>

<main id="main">

  <!-- ========================= ARTICLE HEAD ======================= -->
  <article>
  <header class="phero">
    <div class="wrap">
      <nav class="crumbs" aria-label="Breadcrumb">
        <a href="./">Home</a> <?= icon('chevron-right') ?>
        <a href="blog">Insights</a> <?= icon('chevron-right') ?>
        <span aria-current="page"><?= esc(excerpt_text($post['title'], 48)) ?></span>
      </nav>

      <div class="wrap--narrow" style="margin-inline:auto; padding-inline:0">
        <div class="artmeta" data-reveal>
          <?php if ($post['category_name']): ?>
            <a href="blog?category=<?= urlencode($post['category_slug']) ?>"><strong><?= esc($post['category_name']) ?></strong></a>
          <?php endif; ?>
        </div>

        <h1 class="d2" style="margin-block:1rem 1.35rem; max-width:20ch" data-reveal><?= esc($post['title']) ?></h1>

        <?php if ($post['excerpt']): ?>
          <p class="lede lede--wide" data-reveal style="--reveal-delay:70ms"><?= esc($post['excerpt']) ?></p>
        <?php endif; ?>

        <div class="artmeta" style="margin-top:1.75rem; padding-top:1.25rem; border-top:1px solid var(--line)" data-reveal>
          <span><?= esc($author) ?></span>
          <span class="dot-sep">·</span>
          <time datetime="<?= esc($post['published_at'] ? date('Y-m-d', strtotime($post['published_at'])) : '') ?>">
            <?= esc(format_date($post['published_at'], 'j F Y')) ?>
          </time>
          <span class="dot-sep">·</span>
          <span><?= (int) $post['reading_minutes'] ?> min read</span>
        </div>
      </div>
    </div>
  </header>

  <!-- ========================= LEAD VISUAL ======================== -->
  <div class="wrap">
    <div class="gt-visual" style="background:var(--paper-2)" data-reveal>
      <?= visual_or_image($post['featured_image'], $post['visual'], $post['title'], true, 'contain') ?>
    </div>
  </div>

  <!-- =========================== BODY ============================= -->
  <div class="band">
    <div class="wrap">
      <div class="article">
        <?= safe_html($post['content']) ?>


        <?php $tags = split_list($post['tags']); if ($tags): ?>
          <div style="margin-top:2.5rem; padding-top:1.5rem; border-top:1px solid var(--line)">
            <ul class="tcard__skills">
              <?php foreach ($tags as $tag): ?><li><?= esc($tag) ?></li><?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>

        <div style="margin-top:2rem; display:flex; flex-wrap:wrap; gap:1.25rem; align-items:center; justify-content:space-between">
          <span class="ui-label">Share this article</span>
          <div class="share">
            <a href="https://www.linkedin.com/sharing/share-offsite/?url=<?= $share_url ?>"
               target="_blank" rel="noopener" aria-label="Share on LinkedIn"><?= icon('linkedin') ?></a>
            <a href="https://x.com/intent/tweet?url=<?= $share_url ?>&text=<?= $share_title ?>"
               target="_blank" rel="noopener" aria-label="Share on X"><?= icon('x') ?></a>
            <a href="mailto:?subject=<?= $share_title ?>&body=<?= $share_url ?>"
               aria-label="Share by email"><?= icon('mail') ?></a>
            <a href="#" data-copy-link aria-label="Copy link"><?= icon('link') ?></a>
          </div>
        </div>
      </div>
    </div>
  </div>
  </article>

  <!-- ========================== RELATED =========================== -->
  <?php if ($related): ?>
  <section class="band band--paper">
    <div class="wrap">
      <div class="opener" data-reveal>
        <h2 class="d2">Related reading.</h2>
        <p class="opener__copy lede">More from the same line of thinking.</p>
      </div>
      <div class="posts">
        <?php foreach ($related as $i => $item): ?>
          <article class="acard" data-reveal style="--reveal-delay:<?= $i * 60 ?>ms">
            <a href="blog-post?slug=<?= urlencode($item['slug']) ?>" style="display:flex;flex-direction:column;height:100%">
              <div class="acard__media">
                <?= visual_or_image($item['featured_image'], $item['visual'], $item['title']) ?>
              </div>
              <div class="artmeta"><strong><?= esc($item['category_name'] ?? 'Insight') ?></strong></div>
              <h3 class="acard__title"><?= esc($item['title']) ?></h3>
              <p class="acard__excerpt"><?= esc(excerpt_text($item['excerpt'], 110)) ?></p>
              <div class="acard__foot">
                <span class="artmeta"><?= (int) $item['reading_minutes'] ?> min read</span>
                <span class="acard__arrow"><?= icon('arrow-up-right') ?></span>
              </div>
            </a>
          </article>
        <?php endforeach; ?>
      </div>
      <div style="margin-top:clamp(2rem,4vw,3rem)" data-reveal>
        <a href="blog" class="btn btn--ghost">All insights <?= icon('arrow-right') ?></a>
      </div>
    </div>
  </section>
  <?php endif; ?>

</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
