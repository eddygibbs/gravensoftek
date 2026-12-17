<?php
$ADMIN_BASE = '';
require __DIR__ . '/includes/bootstrap.php';
require_login($ADMIN_BASE);

// Every figure below is counted from the database. Nothing is estimated
// or filled in for effect — an empty site shows zeros.
$stats = [
    'posts_published'  => (int) db_value('SELECT COUNT(*) c FROM posts WHERE status = "published"', [], 0),
    'posts_draft'      => (int) db_value('SELECT COUNT(*) c FROM posts WHERE status = "draft"', [], 0),
    'projects_total'   => (int) db_value('SELECT COUNT(*) c FROM projects WHERE status = "published"', [], 0),
    'projects_draft'   => (int) db_value('SELECT COUNT(*) c FROM projects WHERE status = "draft"', [], 0),
    'projects_real'    => (int) db_value('SELECT COUNT(*) c FROM projects WHERE status = "published" AND nature = "real"', [], 0),
    'services_total'   => (int) db_value('SELECT COUNT(*) c FROM services WHERE status = "published"', [], 0),
    'team_total'       => (int) db_value('SELECT COUNT(*) c FROM team_members WHERE status = "published"', [], 0),
    'team_open'        => (int) db_value('SELECT COUNT(*) c FROM team_members WHERE status = "published" AND (is_placeholder = 1 OR name = "")', [], 0),
    'messages_unread'  => (int) db_value('SELECT COUNT(*) c FROM contact_messages WHERE status = "unread"', [], 0),
    'messages_total'   => (int) db_value('SELECT COUNT(*) c FROM contact_messages WHERE status <> "archived"', [], 0),
];

$recent_posts = db_all(
    'SELECT p.id, p.title, p.slug, p.status, p.published_at, p.updated_at, c.name AS category_name
     FROM posts p LEFT JOIN categories c ON c.id = p.category_id
     ORDER BY p.updated_at DESC LIMIT 5'
);

$recent_messages = db_all(
    'SELECT id, name, email, project_type, status, created_at
     FROM contact_messages WHERE status <> "archived"
     ORDER BY created_at DESC LIMIT 6'
);

$drafts = db_all(
    'SELECT "Insight" AS kind, id, title AS label, updated_at, "posts" AS section FROM posts WHERE status = "draft"
     UNION ALL
     SELECT "Project", id, name, updated_at, "projects" FROM projects WHERE status = "draft"
     UNION ALL
     SELECT "Service", id, name, updated_at, "services" FROM services WHERE status = "draft"
     ORDER BY updated_at DESC LIMIT 6'
);

$me = current_user();

// Academy figures and the work waiting on an admin.
require_once __DIR__ . '/includes/academy.php';
$ac = academy_admin_counts();
$academy = academy_ready() ? [
    'learners' => (int) db_value("SELECT COUNT(DISTINCT learner_id) FROM enrolments WHERE status IN ('active','completed')", [], 0),
    'revenue'  => (int) db_value("SELECT COALESCE(SUM(amount_ugx), 0) FROM payments WHERE status = 'approved' AND reviewed_at >= ?", [date('Y-m-01 00:00:00')], 0),
    'courses'  => (int) db_value("SELECT COUNT(*) FROM courses WHERE status = 'published'", [], 0),
] : null;
$drafts_total = $stats['posts_draft'] + $stats['projects_draft'];
$attention = array_values(array_filter([
    ['n' => $ac['payments'], 'label' => 'Payments to confirm', 'sub' => 'Check against the statement', 'href' => 'academy/payments', 'hot' => true],
    ['n' => $ac['courses'], 'label' => 'Courses in review', 'sub' => 'Submitted by instructors', 'href' => 'academy/courses', 'hot' => true],
    ['n' => $stats['messages_unread'], 'label' => 'Unread enquiries', 'sub' => 'Including teaching enquiries', 'href' => 'messages/', 'hot' => true],
    ['n' => $ac['showcase'], 'label' => 'Showcase requests', 'sub' => 'Learner capstones', 'href' => 'academy/showcase', 'hot' => false],
    ['n' => $drafts_total, 'label' => 'Drafts waiting', 'sub' => 'Insights and projects', 'href' => 'posts/', 'hot' => false],
], static fn(array $a): bool => $a['n'] > 0));

$hour = (int) date('G');
$first = trim((string) strtok((string) ($me['name'] ?: 'there'), ' '));
$admin_title = ($hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening')) . ', ' . $first . '.';
$admin_lead  = date('l j F') . ' · every figure below is counted live from the database.';
$header_actions = '<a href="posts/create" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>New insight</a>'
                . '<a href="projects/create" class="btn btn-outline-secondary"><i class="bi bi-plus-lg me-1"></i>New project</a>';

require __DIR__ . '/includes/header.php';
?>

<!-- ======================= NEEDS ATTENTION ======================== -->
<p class="a-section-label">Needs attention</p>
<?php if ($attention): ?>
  <div class="a-attn">
    <?php foreach ($attention as $a): ?>
      <a class="a-attn__item<?= $a['hot'] ? ' is-hot' : '' ?>" href="<?= esc($a['href']) ?>">
        <span class="a-attn__n"><?= (int) $a['n'] ?></span>
        <span><strong><?= esc($a['label']) ?></strong><span><?= esc($a['sub']) ?></span></span>
      </a>
    <?php endforeach; ?>
  </div>
<?php else: ?>
  <div class="a-attn"><div class="a-attn__clear"><i class="bi bi-check2-circle"></i> Nothing waiting. Payments, courses and enquiries are all handled.</div></div>
<?php endif; ?>

<?php if ($academy): ?>
<p class="a-section-label">Academy</p>
<div class="a-stats">
  <a href="academy/learners" class="a-stat">
    <span class="a-stat__label"><i class="bi bi-mortarboard"></i> Active learners</span>
    <span class="a-stat__value"><?= $academy['learners'] ?></span>
    <span class="a-stat__note">Enrolled or completed</span>
  </a>
  <a href="academy/payments?status=approved" class="a-stat">
    <span class="a-stat__label"><i class="bi bi-cash-coin"></i> Confirmed this month</span>
    <span class="a-stat__value" style="font-size:1.6rem"><?= esc(ugx($academy['revenue'])) ?></span>
    <span class="a-stat__note">Approved payments since the 1st</span>
  </a>
  <a href="academy/courses" class="a-stat">
    <span class="a-stat__label"><i class="bi bi-collection"></i> Live courses</span>
    <span class="a-stat__value"><?= $academy['courses'] ?></span>
    <span class="a-stat__note"><?= $ac['courses'] ? '<strong>' . $ac['courses'] . '</strong> waiting for review' : 'None waiting for review' ?></span>
  </a>
</div>
<?php endif; ?>

<!-- =========================== FIGURES ============================ -->
<p class="a-section-label">Website</p>
<div class="a-stats">

  <a href="posts/" class="a-stat">
    <span class="a-stat__label"><i class="bi bi-journal-text"></i> Published insights</span>
    <span class="a-stat__value"><?= $stats['posts_published'] ?></span>
    <span class="a-stat__note">
      <?= $stats['posts_draft'] ? '<strong>' . $stats['posts_draft'] . ' draft' . ($stats['posts_draft'] === 1 ? '' : 's') . '</strong> waiting' : 'No drafts' ?>
    </span>
  </a>

  <a href="projects/" class="a-stat">
    <span class="a-stat__label"><i class="bi bi-grid-1x2"></i> Published projects</span>
    <span class="a-stat__value"><?= $stats['projects_total'] ?></span>
    <span class="a-stat__note">
      <?= $stats['projects_real'] ?> client &middot; <?= $stats['projects_total'] - $stats['projects_real'] ?> in-house
    </span>
  </a>

  <a href="services/" class="a-stat">
    <span class="a-stat__label"><i class="bi bi-stack"></i> Published services</span>
    <span class="a-stat__value"><?= $stats['services_total'] ?></span>
    <span class="a-stat__note">Shown on the Services page and in the menu</span>
  </a>

  <a href="team/" class="a-stat">
    <span class="a-stat__label"><i class="bi bi-people"></i> Team members</span>
    <span class="a-stat__value"><?= $stats['team_total'] ?></span>
    <span class="a-stat__note">
      <?= $stats['team_open'] ? '<strong>' . $stats['team_open'] . '</strong> unfilled seat' . ($stats['team_open'] === 1 ? '' : 's') . ' (hidden publicly)' : 'All profiles filled in' ?>
    </span>
  </a>

  <a href="messages/" class="a-stat<?= $stats['messages_unread'] ? ' a-stat--alert' : '' ?>">
    <span class="a-stat__label"><i class="bi bi-inbox"></i> Unread enquiries</span>
    <span class="a-stat__value"><?= $stats['messages_unread'] ?></span>
    <span class="a-stat__note"><?= $stats['messages_total'] ?> in the inbox in total</span>
  </a>

</div>

<div class="row g-3">

  <!-- ====================== RECENT ENQUIRIES ====================== -->
  <div class="col-lg-7">
    <section class="a-card h-100">
      <div class="a-card__head">
        <h2>Recent enquiries</h2>
        <a href="messages/" class="small">View all <i class="bi bi-arrow-right"></i></a>
      </div>

      <?php if ($recent_messages): ?>
        <div class="table-responsive">
          <table class="table a-table">
            <thead>
              <tr><th>From</th><th>Project type</th><th>Received</th><th>Status</th></tr>
            </thead>
            <tbody>
              <?php foreach ($recent_messages as $m): ?>
                <tr>
                  <td>
                    <a href="messages/view?id=<?= (int) $m['id'] ?>" class="a-table__title"><?= esc($m['name']) ?></a>
                    <span class="a-table__sub"><?= esc($m['email']) ?></span>
                  </td>
                  <td><span class="a-table__sub"><?= esc($m['project_type'] ?: 'Not set') ?></span></td>
                  <td><span class="a-table__sub"><?= esc(time_ago($m['created_at'])) ?></span></td>
                  <td><?= status_badge($m['status']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <div class="a-empty">
          <i class="bi bi-inbox"></i>
          <p>No enquiries yet. Submissions from the contact page appear here.</p>
          <a href="../contact" target="_blank" rel="noopener" class="btn btn-outline-secondary btn-sm">
            Open the contact page
          </a>
        </div>
      <?php endif; ?>
    </section>
  </div>

  <!-- ======================== RECENT POSTS ======================== -->
  <div class="col-lg-5">
    <section class="a-card h-100">
      <div class="a-card__head">
        <h2>Recently edited insights</h2>
        <a href="posts/" class="small">View all <i class="bi bi-arrow-right"></i></a>
      </div>

      <?php if ($recent_posts): ?>
        <div class="table-responsive">
          <table class="table a-table">
            <tbody>
              <?php foreach ($recent_posts as $p): ?>
                <tr>
                  <td>
                    <a href="posts/edit?id=<?= (int) $p['id'] ?>" class="a-table__title"><?= esc(excerpt_text($p['title'], 58)) ?></a>
                    <span class="a-table__sub">
                      <?= esc($p['category_name'] ?: 'Uncategorised') ?> &middot; edited <?= esc(time_ago($p['updated_at'])) ?>
                    </span>
                  </td>
                  <td class="text-end"><?= status_badge($p['status']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <div class="a-empty">
          <i class="bi bi-journal-text"></i>
          <p>Nothing written yet.</p>
          <a href="posts/create" class="btn btn-primary btn-sm">Write the first insight</a>
        </div>
      <?php endif; ?>
    </section>
  </div>

  <!-- ========================== DRAFTS ============================ -->
  <div class="col-lg-7">
    <section class="a-card h-100">
      <div class="a-card__head">
        <h2>Unpublished drafts</h2>
      </div>

      <?php if ($drafts): ?>
        <div class="table-responsive">
          <table class="table a-table">
            <tbody>
              <?php foreach ($drafts as $d): ?>
                <tr>
                  <td style="width:110px"><span class="badge badge-secondary"><?= esc($d['kind']) ?></span></td>
                  <td>
                    <a href="<?= esc($d['section']) ?>/edit?id=<?= (int) $d['id'] ?>" class="a-table__title">
                      <?= esc(excerpt_text($d['label'], 60)) ?>
                    </a>
                  </td>
                  <td class="text-end"><span class="a-table__sub">edited <?= esc(time_ago($d['updated_at'])) ?></span></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <div class="a-empty">
          <i class="bi bi-check2-circle"></i>
          <p class="mb-0">Nothing sitting in draft. Everything written is published.</p>
        </div>
      <?php endif; ?>
    </section>
  </div>

  <!-- ======================= WHERE TO START ======================= -->
  <div class="col-lg-5">
    <section class="a-card h-100">
      <div class="a-card__head"><h2>Things worth doing</h2></div>
      <div class="a-card__body">
        <ul class="list-unstyled mb-0 small">
          <?php
          $todo = [];
          if ($stats['team_open'] > 0) {
              $todo[] = ['team/index.php', 'Fill or remove ' . $stats['team_open'] . ' unfilled team seat' . ($stats['team_open'] === 1 ? '' : 's')];
          }
          if ($stats['projects_real'] === 0) {
              $todo[] = ['projects/create.php', 'Add your first client project'];
          }
          if ($stats['posts_draft'] > 0) {
              $todo[] = ['posts/index.php', 'Finish and publish ' . $stats['posts_draft'] . ' draft insight' . ($stats['posts_draft'] === 1 ? '' : 's')];
          }
          if (is_admin() && setting('contact_phone') === '+256 700 000 000') {
              $todo[] = ['settings/index.php', 'Set the real contact phone number in site settings'];
          }
          if (is_admin() && strpos(setting('site_url'), 'localhost') !== false) {
              $todo[] = ['settings/index.php', 'Set the public site URL before launch: it drives canonical tags and structured data'];
          }
          $todo[] = ['settings/password.php', 'Change your password if you are still on the default one'];
          ?>
          <?php foreach ($todo as [$href, $label]): ?>
            <li class="d-flex gap-2 py-2 border-bottom">
              <i class="bi bi-dot" style="color:var(--a-maroon)"></i>
              <a href="<?= esc($href) ?>"><?= esc($label) ?></a>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>
    </section>
  </div>

</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
