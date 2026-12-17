<?php
/**
 * Portal shell: sidebar, top bar (search, notifications, theme, account)
 * and the shared <head>. Pages call portal_start([...]) and portal_end().
 */

declare(strict_types=1);

/** Shared <head>; also used by the sign-in pages, which have no shell. */
function portal_head(string $title, string $bodyClass = ''): void
{
    global $BASE, $SITE;
    $nonce = csp_nonce();
    ?>
<!DOCTYPE html>
<html lang="en-UG">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow">
<meta name="theme-color" content="#7A1728" media="(prefers-color-scheme: light)">
<meta name="theme-color" content="#131517" media="(prefers-color-scheme: dark)">
<title><?= esc($title) ?> · Gravensoft Academy</title>
<link rel="manifest" href="<?= esc($SITE) ?>learn/manifest.webmanifest">
<link rel="icon" type="image/png" sizes="32x32" href="<?= esc($SITE) ?>assets/images/favicon-32.png">
<link rel="apple-touch-icon" href="<?= esc($SITE) ?>assets/images/academy-icon-192.png">
<link rel="preload" href="<?= esc($SITE) ?>assets/fonts/files/inter-400.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= esc($SITE . asset('assets/fonts/fonts.css')) ?>">
<link rel="stylesheet" href="<?= esc($SITE . asset('assets/css/style.css')) ?>">
<link rel="stylesheet" href="<?= esc($SITE . asset('assets/css/academy.css')) ?>">
<link rel="stylesheet" href="<?= esc($SITE . asset('assets/css/portal.css')) ?>">
<script nonce="<?= esc($nonce) ?>">
(function(){try{var t=localStorage.getItem('gs-theme');if(t==='dark'||t==='light'){document.documentElement.setAttribute('data-theme',t);}}catch(e){}})();
</script>
<script src="<?= esc($SITE . asset('assets/js/portal.js')) ?>" defer></script>
</head>
<body class="portal<?= $bodyClass !== '' ? ' ' . esc($bodyClass) : '' ?>" data-base="<?= esc($BASE) ?>" data-site="<?= esc($SITE) ?>">
<a class="skip-link" href="#main">Skip to content</a>
<?php
}

/**
 * Open the shell.
 *
 * @param array{title:string, active?:string, me:array, area?:string, crumbs?:list<array{label:string,href?:string}>, actions?:string, lead?:string, wide?:bool} $o
 */
function portal_start(array $o): void
{
    global $BASE, $SITE;
    $me = $o['me'];
    // Instructor accounts only ever see the teaching area; learners only the learning area.
    $area = is_instructor($me) ? 'teach' : 'learn';
    $active = $o['active'] ?? '';
    portal_head($o['title'], 'portal--' . $area);

    $unread = notifications_unread((int) $me['id']);
    $recent = notifications_recent((int) $me['id'], 6);
    $L = $BASE;   // learn/ root

    // [label, href, icon, key] grouped under small headings. $tabs are the
    // four destinations on the phone tab bar; everything else is under More.
    $nav = $area === 'teach'
        ? [
            'Teach' => [
                ['Studio', $L . 'teach/', 'grid', 'studio'],
                ['My courses', $L . 'teach/courses', 'book', 'courses'],
                ['Live sessions', $L . 'teach/sessions', 'signal', 'sessions'],
            ],
            'Learners' => [
                ['Grading', $L . 'teach/grading', 'check', 'grading'],
                ['Learners', $L . 'teach/roster', 'users', 'roster'],
                ['Questions', $L . 'teach/questions', 'mail', 'questions'],
                ['Announcements', $L . 'teach/announcements', 'layers', 'announcements'],
            ],
        ]
        : [
            'Learn' => [
                ['Dashboard', $L . './', 'grid', 'dashboard'],
                ['My courses', $L . 'courses', 'book', 'courses'],
                ['Assignments', $L . 'assignments', 'check', 'assignments'],
                ['Live sessions', $L . 'sessions', 'signal', 'sessions'],
            ],
            'Discover' => [
                ['Explore courses', $L . 'explore', 'search', 'explore'],
                ['Certificates', $L . 'certificates', 'layers', 'certificates'],
                ['Billing', $L . 'billing', 'chart', 'billing'],
            ],
        ];
    $tabs = $area === 'teach' ? ['studio' => 'Studio', 'courses' => 'Courses', 'grading' => 'Grading', 'roster' => 'Learners']
                              : ['dashboard' => 'Home', 'courses' => 'Courses', 'assignments' => 'Tasks', 'sessions' => 'Live'];
    $queueCount = $area === 'teach' ? teach_queue_count((int) $me['id']) : 0;
    $flat = array_merge(...array_values($nav));
    $flashes = take_flashes();
    ?>
<div class="shell">
  <aside class="side" id="side" aria-label="Portal navigation">
    <a class="side__brand" href="<?= esc($L) ?><?= $area === 'teach' ? 'teach/' : '' ?>">
      <img src="<?= esc($SITE) ?>assets/images/logo-mark.png" alt="" width="30" height="30">
      <span>Gravensoft <strong>Academy</strong></span>
    </a>
    <?php foreach ($nav as $group => $items): ?>
      <nav class="side__nav" aria-label="<?= esc($group) ?>">
        <p class="side__label"><?= esc($group) ?></p>
        <?php foreach ($items as [$label, $href, $ic, $key]): ?>
          <a href="<?= esc($href) ?>" class="side__link<?= $active === $key ? ' is-active' : '' ?>"<?= $active === $key ? ' aria-current="page"' : '' ?>>
            <?= icon($ic) ?><span><?= esc($label) ?></span>
            <?php if ($key === 'grading' && $queueCount): ?><span class="side__count"><?= $queueCount ?></span><?php endif; ?>
          </a>
        <?php endforeach; ?>
      </nav>
    <?php endforeach; ?>
    <div class="side__foot">
      <a class="side__me" href="<?= esc($L) ?>profile">
        <?= avatar($me, 'avatar avatar--sm') ?>
        <span><strong><?= esc($me['name']) ?></strong><small><?= $area === 'teach' ? 'Instructor' : 'Learner' ?></small></span>
      </a>
      <a class="side__link side__link--quiet" href="<?= esc($SITE) ?>"><?= icon('arrow-left') ?><span>Gravensoft website</span></a>
    </div>
  </aside>
  <div class="side__scrim" data-side-close hidden></div>

  <nav class="tabbar" aria-label="Quick navigation">
    <?php foreach ($flat as [$label, $href, $ic, $key]): if (!isset($tabs[$key])) { continue; } ?>
      <a href="<?= esc($href) ?>" class="tabbar__item<?= $active === $key ? ' is-active' : '' ?>"<?= $active === $key ? ' aria-current="page"' : '' ?>>
        <span class="tabbar__icon"><?= icon($ic) ?><?php if ($key === 'grading' && $queueCount): ?><b class="tabbar__badge"><?= $queueCount > 9 ? '9+' : $queueCount ?></b><?php endif; ?></span>
        <span class="tabbar__label"><?= esc($tabs[$key]) ?></span>
      </a>
    <?php endforeach; ?>
    <button class="tabbar__item<?= !isset($tabs[$active]) && $active !== '' ? ' is-active' : '' ?>" type="button" data-side-toggle aria-controls="side" aria-expanded="false">
      <span class="tabbar__icon"><svg viewBox="0 0 16 16" aria-hidden="true"><circle cx="3" cy="8" r="1.4" fill="currentColor"/><circle cx="8" cy="8" r="1.4" fill="currentColor"/><circle cx="13" cy="8" r="1.4" fill="currentColor"/></svg></span>
      <span class="tabbar__label">More</span>
    </button>
  </nav>

  <div class="shell__main">
    <header class="top">
      <button class="top__icon top__burger" type="button" data-side-toggle aria-controls="side" aria-expanded="false" aria-label="Open navigation">
        <span></span><span></span><span></span>
      </button>
      <a class="top__brand" href="<?= esc($L) ?><?= $area === 'teach' ? 'teach/' : '' ?>" aria-label="Gravensoft Academy home">
        <img src="<?= esc($SITE) ?>assets/images/logo-mark.png" alt="" width="28" height="28"><span><?= $area === 'teach' ? 'Studio' : 'Academy' ?></span>
      </a>
      <button class="top__search" type="button" data-palette-open aria-haspopup="dialog">
        <?= icon('search') ?><span>Search lessons, courses…</span><kbd data-kbd>Ctrl K</kbd>
      </button>
      <div class="top__actions">
        <button class="top__icon" type="button" data-theme-toggle aria-label="Switch colour theme">
          <svg viewBox="0 0 16 16" class="i-sun" aria-hidden="true"><circle cx="8" cy="8" r="3" fill="none" stroke="currentColor" stroke-width="1.5"/><path d="M8 1.5v1.5M8 13v1.5M1.5 8H3M13 8h1.5M3.4 3.4l1 1M11.6 11.6l1 1M3.4 12.6l1-1M11.6 4.4l1-1" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
          <svg viewBox="0 0 16 16" class="i-moon" aria-hidden="true"><path d="M13.5 9.6A5.6 5.6 0 0 1 6.4 2.5a5.6 5.6 0 1 0 7.1 7.1Z" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/></svg>
        </button>

        <details class="menu" data-menu>
          <summary class="top__icon" aria-label="Notifications<?= $unread ? ', ' . $unread . ' unread' : '' ?>">
            <svg viewBox="0 0 16 16" aria-hidden="true"><path d="M4 11.5V7a4 4 0 1 1 8 0v4.5l1 1.5H3l1-1.5ZM6.5 14.5a1.6 1.6 0 0 0 3 0" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
            <?php if ($unread): ?><span class="badge-dot"><?= $unread > 9 ? '9+' : $unread ?></span><?php endif; ?>
          </summary>
          <div class="menu__panel menu__panel--wide">
            <div class="menu__head"><strong>Notifications</strong>
              <?php if ($unread): ?>
                <form method="post" action="<?= esc($L) ?>notifications"><?= csrf_field() ?><input type="hidden" name="action" value="read_all"><button class="linkbtn" type="submit">Mark all read</button></form>
              <?php endif; ?>
            </div>
            <?php if ($recent): ?>
              <ul class="notes">
                <?php foreach ($recent as $n): ?>
                  <li class="<?= $n['read_at'] ? '' : 'is-unread' ?>">
                    <a href="<?= esc($L) ?>notifications?open=<?= (int) $n['id'] ?>">
                      <strong><?= esc($n['title']) ?></strong>
                      <?php if ($n['body']): ?><span><?= esc(excerpt_text($n['body'], 90)) ?></span><?php endif; ?>
                      <time datetime="<?= esc($n['created_at']) ?>"><?= esc(time_ago($n['created_at'])) ?></time>
                    </a>
                  </li>
                <?php endforeach; ?>
              </ul>
            <?php else: ?>
              <p class="menu__empty">Nothing new. Updates on grades, payments and sessions appear here.</p>
            <?php endif; ?>
            <a class="menu__all" href="<?= esc($L) ?>notifications">All notifications</a>
          </div>
        </details>

        <details class="menu" data-menu>
          <summary class="top__me" aria-label="Account menu"><?= avatar($me, 'avatar avatar--sm') ?><span class="top__name"><?= esc(strtok($me['name'], ' ')) ?></span></summary>
          <div class="menu__panel">
            <div class="menu__who"><strong><?= esc($me['name']) ?></strong><span><?= esc($me['email']) ?></span></div>
            <a href="<?= esc($L) ?>profile"><?= $area === 'teach' ? 'Profile' : 'Profile &amp; portfolio' ?></a>
            <a href="<?= esc($L) ?>notifications">Notifications</a>
            <form method="post" action="<?= esc($L) ?>logout"><?= csrf_field() ?><button type="submit">Sign out</button></form>
          </div>
        </details>
      </div>
    </header>

    <main id="main" class="page<?= !empty($o['wide']) ? ' page--wide' : '' ?>">
      <?php foreach ($flashes as $f): ?>
        <div class="flash flash--<?= esc($f['type'] === 'error' ? 'error' : ($f['type'] === 'info' ? 'info' : 'ok')) ?>" role="<?= $f['type'] === 'error' ? 'alert' : 'status' ?>"><?= esc($f['message']) ?></div>
      <?php endforeach; ?>
      <?php if (!empty($o['crumbs'])): ?>
        <nav class="pcrumbs" aria-label="Breadcrumb">
          <?php foreach ($o['crumbs'] as $i => $c): ?>
            <?= $i ? '<span aria-hidden="true">/</span>' : '' ?>
            <?php if (!empty($c['href'])): ?><a href="<?= esc($c['href']) ?>"><?= esc($c['label']) ?></a><?php else: ?><span aria-current="page"><?= esc($c['label']) ?></span><?php endif; ?>
          <?php endforeach; ?>
        </nav>
      <?php endif; ?>
      <?php if (empty($o['nohead'])): ?>
      <div class="phead">
        <div>
          <h1 class="phead__title"><?= esc($o['title']) ?></h1>
          <?php if (!empty($o['lead'])): ?><p class="phead__lead"><?= esc($o['lead']) ?></p><?php endif; ?>
        </div>
        <?php if (!empty($o['actions'])): ?><div class="phead__actions"><?= $o['actions'] ?></div><?php endif; ?>
      </div>
      <?php endif; ?>
<?php
}

function portal_end(): void
{
    global $BASE;
    ?>
    </main>
  </div>
</div>

<dialog class="palette" id="palette" aria-label="Search">
  <form method="dialog" class="palette__bar" role="search">
    <?= icon('search') ?>
    <input type="search" name="q" placeholder="Search your courses, lessons and pages" autocomplete="off" data-palette-input aria-controls="paletteResults" aria-autocomplete="list">
    <kbd>Esc</kbd>
  </form>
  <ul class="palette__results" id="paletteResults" role="listbox" data-palette-results data-endpoint="<?= esc($BASE) ?>search"></ul>
  <p class="palette__hint"><kbd>↑</kbd><kbd>↓</kbd> to move · <kbd>Enter</kbd> to open</p>
</dialog>
</body>
</html>
<?php
}

/** Minimal shell for sign-in, register and reset pages. */
function auth_start(string $title, string $heading, string $lead = ''): void
{
    global $BASE, $SITE;
    portal_head($title, 'portal--auth');
    $flashes = take_flashes();
    // The idle sign-out notice belongs on the sign-in screen only, and only once.
    if (!empty($_SESSION['learner_notice'])) {
        if (basename($_SERVER['PHP_SELF'] ?? '') === 'login.php') {
            array_unshift($flashes, ['type' => 'info', 'message' => $_SESSION['learner_notice']]);
        }
        unset($_SESSION['learner_notice']);
    }
    ?>
<main id="main" class="auth">
  <div class="auth__panel">
    <a class="auth__brand" href="<?= esc($SITE) ?>academy"><img src="<?= esc($SITE) ?>assets/images/logo-mark.png" alt="" width="34" height="34"><span>Gravensoft <strong>Academy</strong></span></a>
    <h1 class="auth__title"><?= esc($heading) ?></h1>
    <?php if ($lead !== ''): ?><p class="auth__lead"><?= esc($lead) ?></p><?php endif; ?>
    <?php foreach ($flashes as $f): ?>
      <div class="flash flash--<?= esc($f['type'] === 'error' ? 'error' : ($f['type'] === 'info' ? 'info' : 'ok')) ?>" role="<?= $f['type'] === 'error' ? 'alert' : 'status' ?>"><?= esc($f['message']) ?></div>
    <?php endforeach; ?>
<?php
}

function auth_end(): void
{
    global $SITE;
    ?>
  </div>
  <aside class="auth__art" aria-hidden="true">
    <div class="auth__line">
      <?php foreach (['Pick an intake', 'Pay by mobile money', 'Lessons & studios', 'Reviewed assignments', 'Capstone'] as $i => $stop): ?>
        <div class="auth__stop<?= $i === 4 ? ' is-end' : '' ?>"><span></span><?= esc($stop) ?></div>
      <?php endforeach; ?>
    </div>
    <p class="auth__quote">Small cohorts. Live studios. Real projects reviewed by the engineers who build Gravensoft's systems.</p>
  </aside>
</main>
</body>
</html>
<?php
}

/** Pending submissions for an instructor's courses (sidebar badge). */
function teach_queue_count(int $instructorId): int
{
    return (int) db_value(
        "SELECT COUNT(*) FROM submissions s JOIN courses c ON c.id = s.course_id
         WHERE c.instructor_id = ? AND s.status = 'submitted'",
        [$instructorId], 0
    );
}

/** Small form-field helper: label, control, error. */
function field_error(array $errors, string $key): string
{
    return isset($errors[$key]) ? '<p class="ferr" id="err-' . esc($key) . '">' . esc($errors[$key]) . '</p>' : '';
}
