<?php
/**
 * Admin shell — opening markup, top bar and sidebar.
 *
 * Pages set before including:
 *   $admin_title  (string)  page heading
 *   $admin_lead   (string, optional) one line under the heading
 *   $crumbs       (array, optional)  [['label'=>..,'href'=>..], ..]
 *   $header_actions (string, optional) HTML for the buttons on the right
 */

require_login($ADMIN_BASE);

$me      = current_user();
$flashes = take_flashes();

// Live counts for the sidebar badges.
$unread_count = (int) db_value('SELECT COUNT(*) c FROM contact_messages WHERE status = "unread"', [], 0);
$draft_count  = (int) db_value('SELECT COUNT(*) c FROM posts WHERE status = "draft"', [], 0);

$here = basename(dirname($_SERVER['PHP_SELF'] ?? ''));
$file = basename($_SERVER['PHP_SELF'] ?? '');

/** Is this sidebar section the one being viewed? */
$section_active = static function (string $section) use ($here, $file): bool {
    if ($section === 'dashboard') {
        return $file === 'dashboard.php';
    }
    return $here === $section;
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= esc($admin_title ?? 'Admin') ?> · Gravensoft Tech</title>

<link rel="icon" type="image/png" sizes="32x32" href="<?= esc($SITE_BASE) ?>assets/images/favicon-32.png">
<link rel="stylesheet" href="<?= esc($SITE_BASE) ?>assets/fonts/fonts.css">
<link rel="stylesheet" href="<?= esc($SITE_BASE) ?>assets/vendor/bootstrap/css/bootstrap.min.css">
<link rel="stylesheet" href="<?= esc($SITE_BASE) ?>assets/vendor/bootstrap-icons/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="<?= esc($SITE_BASE . asset('assets/css/admin.css')) ?>">
</head>
<body class="admin">

<a class="visually-hidden-focusable" href="#adminMain">Skip to content</a>

<?php require __DIR__ . '/sidebar.php'; ?>

<div class="a-sidebar__scrim" data-sidebar-close hidden></div>

<!-- ============================ MAIN ============================== -->
<div class="a-main">

  <header class="a-topbar">
    <button class="a-topbar__burger" type="button" data-sidebar-toggle aria-label="Open menu" aria-expanded="false">
      <i class="bi bi-list"></i>
    </button>

    <nav class="a-crumbs" aria-label="Breadcrumb">
      <a href="<?= esc($ADMIN_BASE) ?>dashboard">Admin</a>
      <?php foreach ($crumbs ?? [] as $crumb): ?>
        <i class="bi bi-chevron-right"></i>
        <?php if (!empty($crumb['href'])): ?>
          <a href="<?= esc($crumb['href']) ?>"><?= esc($crumb['label']) ?></a>
        <?php else: ?>
          <span aria-current="page"><?= esc($crumb['label']) ?></span>
        <?php endif; ?>
      <?php endforeach; ?>
    </nav>

    <div class="a-topbar__user dropdown">
      <button class="a-user" type="button" data-bs-toggle="dropdown" aria-expanded="false">
        <span class="a-user__avatar"><?= esc(initials($me['name'] ?: $me['email'])) ?></span>
        <span class="a-user__meta">
          <span class="a-user__name"><?= esc($me['name']) ?></span>
          <span class="a-user__role"><?= esc(ucfirst($me['role'])) ?></span>
        </span>
        <i class="bi bi-chevron-down"></i>
      </button>
      <ul class="dropdown-menu dropdown-menu-end">
        <li><span class="dropdown-item-text small text-muted"><?= esc($me['email']) ?></span></li>
        <li><hr class="dropdown-divider"></li>
        <?php if (is_admin()): ?>
          <li><a class="dropdown-item" href="<?= esc($ADMIN_BASE) ?>settings/"><i class="bi bi-sliders me-2"></i>Site settings</a></li>
        <?php endif; ?>
        <li><a class="dropdown-item" href="<?= esc($ADMIN_BASE) ?>settings/password"><i class="bi bi-key me-2"></i>Change password</a></li>
        <li><a class="dropdown-item text-danger" href="<?= esc($ADMIN_BASE) ?>logout"><i class="bi bi-box-arrow-right me-2"></i>Sign out</a></li>
      </ul>
    </div>
  </header>

  <main class="a-content" id="adminMain">

    <?php foreach ($flashes as $flash): ?>
      <div class="alert alert-<?= $flash['type'] === 'error' ? 'danger' : 'success' ?> alert-dismissible fade show" role="alert">
        <i class="bi bi-<?= $flash['type'] === 'error' ? 'exclamation-triangle' : 'check-circle' ?> me-2"></i>
        <?= esc($flash['message']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
    <?php endforeach; ?>

    <div class="a-pagehead">
      <div>
        <h1 class="a-pagehead__title"><?= esc($admin_title ?? 'Admin') ?></h1>
        <?php if (!empty($admin_lead)): ?>
          <p class="a-pagehead__lead"><?= esc($admin_lead) ?></p>
        <?php endif; ?>
      </div>
      <?php if (!empty($header_actions)): ?>
        <div class="a-pagehead__actions"><?= $header_actions ?></div>
      <?php endif; ?>
    </div>
