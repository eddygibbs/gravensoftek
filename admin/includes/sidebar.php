<?php
/**
 * Admin sidebar.
 *
 * Included by includes/header.php, which has already prepared
 * $ADMIN_BASE, $SITE_BASE, $unread_count, $draft_count and $section_active.
 */
?>
<!-- ============================ SIDEBAR =========================== -->
<aside class="a-sidebar" id="adminSidebar">
  <div class="a-sidebar__brand">
    <img src="<?= esc($SITE_BASE) ?>assets/images/logo-mark.png" alt="" width="30" height="30">
    <span>Gravensoft<strong>Tech</strong></span>
  </div>

  <nav class="a-nav" aria-label="Admin sections">
    <p class="a-nav__label">Overview</p>
    <a href="<?= esc($ADMIN_BASE) ?>dashboard" class="a-nav__link<?= $section_active('dashboard') ? ' is-active' : '' ?>">
      <i class="bi bi-speedometer2"></i> Dashboard
    </a>

    <p class="a-nav__label">Content</p>
    <a href="<?= esc($ADMIN_BASE) ?>posts/" class="a-nav__link<?= $section_active('posts') ? ' is-active' : '' ?>">
      <i class="bi bi-journal-text"></i> Insights
      <?php if ($draft_count): ?><span class="a-nav__count"><?= $draft_count ?></span><?php endif; ?>
    </a>
    <a href="<?= esc($ADMIN_BASE) ?>projects/" class="a-nav__link<?= $section_active('projects') ? ' is-active' : '' ?>">
      <i class="bi bi-grid-1x2"></i> Projects
    </a>
    <a href="<?= esc($ADMIN_BASE) ?>services/" class="a-nav__link<?= $section_active('services') ? ' is-active' : '' ?>">
      <i class="bi bi-stack"></i> Services
    </a>
    <a href="<?= esc($ADMIN_BASE) ?>team/" class="a-nav__link<?= $section_active('team') ? ' is-active' : '' ?>">
      <i class="bi bi-people"></i> Team
    </a>

    <p class="a-nav__label">Enquiries</p>
    <a href="<?= esc($ADMIN_BASE) ?>messages/" class="a-nav__link<?= $section_active('messages') ? ' is-active' : '' ?>">
      <i class="bi bi-inbox"></i> Messages
      <?php if ($unread_count): ?><span class="a-nav__count a-nav__count--alert"><?= $unread_count ?></span><?php endif; ?>
    </a>

    <?php if (is_admin()): ?>
      <?php
        require_once __DIR__ . '/academy.php';
        $ac = academy_admin_counts();
        $academy_here = $here === 'academy' ? basename($_SERVER['PHP_SELF'] ?? '') : '';
        $academy_links = [
            ['index.php', 'bi-mortarboard', 'Overview', 0],
            ['payments.php', 'bi-cash-coin', 'Payments', $ac['payments']],
            ['courses.php', 'bi-collection', 'Courses', $ac['courses']],
            ['learners.php', 'bi-person-badge', 'Learners', 0],
            ['instructors.php', 'bi-person-workspace', 'Instructors', 0],
            ['enrolments.php', 'bi-person-check', 'Enrolments', 0],
            ['coupons.php', 'bi-ticket-perforated', 'Coupons', 0],
            ['showcase.php', 'bi-easel', 'Showcase', $ac['showcase']],
            ['announcements.php', 'bi-megaphone', 'Announcements', 0],
            ['categories.php', 'bi-tags', 'Categories', 0],
            ['audit.php', 'bi-shield-check', 'Audit log', 0],
        ];
      ?>
      <p class="a-nav__label">Academy</p>
      <?php foreach ($academy_links as [$file, $bi, $label, $count]): ?>
        <a href="<?= esc($ADMIN_BASE) ?>academy/<?= $file ?>" class="a-nav__link<?= $academy_here === $file ? ' is-active' : '' ?>">
          <i class="bi <?= $bi ?>"></i> <?= esc($label) ?>
          <?php if ($count): ?><span class="a-nav__count a-nav__count--alert"><?= (int) $count ?></span><?php endif; ?>
        </a>
      <?php endforeach; ?>

      <p class="a-nav__label">Configuration</p>
      <a href="<?= esc($ADMIN_BASE) ?>settings/" class="a-nav__link<?= $section_active('settings') ? ' is-active' : '' ?>">
        <i class="bi bi-sliders"></i> Site settings
      </a>
    <?php endif; ?>
  </nav>

  <div class="a-sidebar__foot">
    <a href="<?= esc($SITE_BASE) ?>" target="_blank" rel="noopener" class="a-nav__link">
      <i class="bi bi-box-arrow-up-right"></i> View website
    </a>
  </div>
</aside>
