<?php
/**
 * Site footer: a photo-led call to action, navigation, company details,
 * legal links and a large wordmark to close the page.
 */
$s = settings();
$footer_services = get_services(false, 6);
$footer_wa = whatsapp_number();
$footer_socials = array_filter([
    'linkedin' => ['LinkedIn', $s['social_linkedin']],
    'x' => ['X', $s['social_x']],
    'instagram' => ['Instagram', $s['social_instagram']],
    'github' => ['GitHub', $s['social_github']],
], static fn($v) => (string) $v[1] !== '');
?>
  <footer class="footer">
    <div class="wrap">

      <!-- Call to action -->
      <section class="fcta" data-reveal aria-labelledby="fctaTitle">
        <img class="fcta__img" src="assets/images/photos/kampala-skyline.jpg" alt="" loading="lazy" decoding="async">
        <div class="fcta__body">
          <p class="fcta__kicker"><span></span>Kampala studio, working across East Africa</p>
          <h2 class="fcta__title" id="fctaTitle"><?= esc($s['footer_statement']) ?></h2>
          <div class="fcta__row">
            <a href="contact" class="btn btn--on-ink">Start a project <?= icon('arrow-right') ?></a>
            <?php if ($footer_wa): ?>
              <a href="https://wa.me/<?= esc($footer_wa) ?>?text=<?= rawurlencode('Hello Gravensoft, I would like to talk about a project.') ?>" class="fcta__wa" target="_blank" rel="noopener"><?= icon('whatsapp') ?> Chat on WhatsApp</a>
            <?php endif; ?>
            <a href="mailto:<?= esc($s['contact_email']) ?>" class="fcta__mail"><?= esc($s['contact_email']) ?> <?= icon('arrow-up-right') ?></a>
          </div>
        </div>
        <ul class="fcta__facts" aria-label="Studio details">
          <li><?= icon('pin') ?><span><strong><?= esc($s['contact_city'] ?: 'Kampala') ?>, Uganda</strong>Studio and team</span></li>
          <li><?= icon('clock') ?><span><strong>Mon to Fri</strong>East Africa Time</span></li>
          <?php if ($s['contact_phone']): ?>
            <li><?= icon('phone') ?><span><strong><a href="tel:<?= esc(preg_replace('/\s+/', '', $s['contact_phone'])) ?>"><?= esc($s['contact_phone']) ?></a></strong>Call or WhatsApp</span></li>
          <?php endif; ?>
        </ul>
      </section>

      <!-- Navigation -->
      <div class="footer__nav">
        <div class="footer__col footer__brand-col">
          <a class="footer__brand" href="./">
            <img src="<?= esc($s['logo_path']) ?>" alt="" width="40" height="40" loading="lazy">
            <span>Gravensoft <b>Tech</b></span>
          </a>
          <p class="footer__about"><?= esc(excerpt_text($s['company_description'], 140)) ?></p>
          <?php if ($footer_socials): ?>
            <div class="footer__social">
              <?php foreach ($footer_socials as $key => [$label, $url]): ?>
                <a href="<?= esc($url) ?>" rel="noopener me" aria-label="<?= esc($label) ?>"><?= icon($key) ?></a>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>

        <nav class="footer__col" aria-label="Company">
          <h3>Company</h3>
          <a href="about">About</a>
          <a href="team">Team</a>
          <a href="projects">Projects</a>
          <a href="blog">Insights</a>
          <a href="contact">Contact</a>
        </nav>

        <nav class="footer__col" aria-label="Solutions">
          <h3>Solutions</h3>
          <?php foreach ($footer_services as $svc): ?>
            <a href="services#<?= esc($svc['slug']) ?>"><?= esc($svc['name']) ?></a>
          <?php endforeach; ?>
          <?php if (!$footer_services): ?><a href="services">All services</a><?php endif; ?>
        </nav>

        <nav class="footer__col" aria-label="Academy">
          <h3>Academy</h3>
          <a href="academy">All courses</a>
          <a href="showcase">Learner showcase</a>
          <a href="verify">Verify a certificate</a>
          <a href="teach">Teach with us</a>
          <a href="learn/login">Learner sign in</a>
        </nav>
      </div>

      <div class="footer__base">
        <p>&copy; <?= date('Y') ?> <?= esc($s['company_name']) ?>. <?= esc($s['footer_note']) ?></p>
        <div class="footer__base-links">
          <a href="privacy">Privacy policy</a>
          <a href="terms">Terms of use</a>
          <a href="refunds">Refund policy</a>
        </div>
      </div>
    </div>
  </footer>

  <?= whatsapp_widget($wa_context ?? '') ?>
  <script src="<?= esc(asset('assets/js/main.js')) ?>" defer></script>
</body>
</html>
