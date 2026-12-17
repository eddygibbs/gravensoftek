<?php
/**
 * Shared layout for the legal pages (privacy, terms, refunds): a quiet
 * hero, a sticky table of contents and the article. Each page passes its
 * sections as [id, heading, html] and calls legal_render().
 */

declare(strict_types=1);

/**
 * @param list<array{0:string,1:string,2:string}> $sections
 */
function legal_render(string $path, string $title, string $lead, string $updated, array $sections): void
{
    global $page_title, $page_description, $page_path, $breadcrumbs;
    $s = settings();
    $page_title       = $title . ' | Gravensoft Tech';
    $page_description = $lead;
    $page_path        = $path;
    $breadcrumbs = [['label' => 'Home', 'href' => ''], ['label' => $title, 'href' => preg_replace('/\.php$/', '', $path)]];
    $others = ['privacy.php' => 'Privacy policy', 'terms.php' => 'Terms of use', 'refunds.php' => 'Refund policy'];

    require APP_ROOT . '/includes/header.php';
    require APP_ROOT . '/includes/navbar.php';
    ?>
<main id="main">
  <section class="phero phero--legal">
    <div class="wrap">
      <nav class="crumbs" aria-label="Breadcrumb">
        <a href="./">Home</a> <?= icon('chevron-right') ?> <span aria-current="page"><?= esc($title) ?></span>
      </nav>
      <h1 class="d2 phero__title" data-reveal><?= esc($title) ?></h1>
      <p class="lede" style="margin-top:1.25rem;max-width:60ch" data-reveal><?= esc($lead) ?></p>
      <p class="legal__updated" data-reveal>Last updated <?= esc($updated) ?></p>
    </div>
  </section>

  <section class="band band--tight">
    <div class="wrap legal">
      <aside class="legal__toc" aria-label="On this page">
        <p class="ui-label">On this page</p>
        <ol>
          <?php foreach ($sections as [$id, $heading]): ?><li><a href="#<?= esc($id) ?>"><?= esc($heading) ?></a></li><?php endforeach; ?>
        </ol>
        <div class="legal__others">
          <?php foreach ($others as $file => $label): if ($file === $path) { continue; } ?>
            <a class="tlink" href="<?= esc(preg_replace('/\.php$/', '', $file)) ?>"><?= esc($label) ?> <?= icon('arrow-right') ?></a>
          <?php endforeach; ?>
        </div>
      </aside>
      <article class="article legal__body">
        <?php foreach ($sections as [$id, $heading, $html]): ?>
          <section id="<?= esc($id) ?>"><h2><?= esc($heading) ?></h2><?= $html ?></section>
        <?php endforeach; ?>
        <section id="contact-us"><h2>Contact us</h2>
          <p>Questions about this page go to <a href="mailto:<?= esc($s['contact_email']) ?>"><?= esc($s['contact_email']) ?></a><?= $s['contact_phone'] ? ' or ' . esc($s['contact_phone']) : '' ?>. Post: <?= esc($s['company_name']) ?>, <?= esc($s['contact_address']) ?>.</p>
        </section>
      </article>
    </div>
  </section>
</main>
<?php
    require APP_ROOT . '/includes/footer.php';
}
