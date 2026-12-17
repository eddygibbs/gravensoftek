<?php
$ADMIN_BASE = '../';
require __DIR__ . '/../includes/bootstrap.php';
require_login($ADMIN_BASE);

$id = (int) get_str('id');
$message = $id ? db_one('SELECT * FROM contact_messages WHERE id = ? LIMIT 1', [$id]) : null;

if (!$message) {
    flash('error', 'That enquiry no longer exists.');
    redirect('./');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = post_str('action');

    if ($action === 'status') {
        $newStatus = post_enum('status', ['unread', 'read', 'contacted', 'archived'], $message['status']);
        db_run('UPDATE contact_messages SET status = ? WHERE id = ?', [$newStatus, $id]);
        flash('success', 'Marked as ' . $newStatus . '.');
    } elseif ($action === 'note') {
        db_run('UPDATE contact_messages SET admin_note = ? WHERE id = ?', [post_str('admin_note') ?: null, $id]);
        flash('success', 'Note saved.');
    }
    redirect('view?id=' . $id);
}

// Opening an unread enquiry marks it read — the same behaviour as any inbox.
if ($message['status'] === 'unread') {
    db_run('UPDATE contact_messages SET status = "read" WHERE id = ?', [$id]);
    $message['status'] = 'read';
}

$admin_title = $message['name'];
$admin_lead  = 'Received ' . format_date($message['created_at'], 'j F Y, H:i') . '.';
$crumbs = [
    ['label' => 'Messages', 'href' => './'],
    ['label' => excerpt_text($message['name'], 42)],
];

require __DIR__ . '/../includes/header.php';
?>

<div class="row g-3">

  <div class="col-lg-8">
    <section class="a-card mb-3">
      <div class="a-card__head">
        <h2>The enquiry</h2>
        <?= status_badge($message['status']) ?>
      </div>
      <div class="a-card__body">
        <dl class="a-message__meta mb-4">
          <div>
            <dt>Name</dt>
            <dd><?= esc($message['name']) ?></dd>
          </div>
          <div>
            <dt>Email</dt>
            <dd><a href="mailto:<?= esc($message['email']) ?>"><?= esc($message['email']) ?></a></dd>
          </div>
          <?php if ($message['phone']): ?>
            <div><dt>Phone</dt><dd><a href="tel:<?= esc(preg_replace('/\s+/', '', $message['phone'])) ?>"><?= esc($message['phone']) ?></a></dd></div>
          <?php endif; ?>
          <?php if ($message['company']): ?>
            <div><dt>Company</dt><dd><?= esc($message['company']) ?></dd></div>
          <?php endif; ?>
          <?php if ($message['project_type']): ?>
            <div><dt>Project type</dt><dd><?= esc($message['project_type']) ?></dd></div>
          <?php endif; ?>
          <?php if ($message['budget']): ?>
            <div><dt>Budget</dt><dd><?= esc($message['budget']) ?></dd></div>
          <?php endif; ?>
        </dl>

        <h3 class="h6 mb-2">Message</h3>
        <div class="a-message__body"><?= esc($message['message']) ?></div>

        <div class="d-flex flex-wrap gap-2 mt-3">
          <a href="mailto:<?= esc($message['email']) ?>?subject=<?= rawurlencode('Re: your enquiry to ' . setting('company_name')) ?>"
             class="btn btn-primary"><i class="bi bi-reply me-1"></i>Reply by email</a>
          <?php if ($message['phone']): ?>
            <a href="tel:<?= esc(preg_replace('/\s+/', '', $message['phone'])) ?>" class="btn btn-outline-secondary">
              <i class="bi bi-telephone me-1"></i>Call
            </a>
          <?php endif; ?>
        </div>
      </div>
    </section>

    <section class="a-card">
      <div class="a-card__head"><h2>Internal note</h2></div>
      <div class="a-card__body">
        <form method="post" action="view?id=<?= (int) $id ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="note">
          <textarea class="form-control mb-3" name="admin_note" rows="3"
                    placeholder="Not shown to the sender: for your own reference."><?= esc($message['admin_note']) ?></textarea>
          <button type="submit" class="btn btn-outline-secondary btn-sm">Save note</button>
        </form>
      </div>
    </section>
  </div>

  <div class="col-lg-4">
    <section class="a-card mb-3">
      <div class="a-card__head"><h2>Status</h2></div>
      <div class="a-card__body">
        <form method="post" action="view?id=<?= (int) $id ?>" class="d-flex flex-column gap-2">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="status">
          <?php
          $options = [
              'unread'    => ['Unread', 'bi-envelope'],
              'read'      => ['Read', 'bi-envelope-open'],
              'contacted' => ['Contacted', 'bi-check-circle'],
              'archived'  => ['Archived', 'bi-archive'],
          ];
          foreach ($options as $key => [$label, $icon]):
          ?>
            <button type="submit" name="status" value="<?= esc($key) ?>"
                    class="btn <?= $message['status'] === $key ? 'btn-primary' : 'btn-outline-secondary' ?> text-start">
              <i class="bi <?= $icon ?> me-2"></i><?= esc($label) ?>
            </button>
          <?php endforeach; ?>
        </form>
      </div>
    </section>

    <section class="a-card">
      <div class="a-card__head"><h2>Technical</h2></div>
      <div class="a-card__body">
        <dl class="a-message__meta">
          <div><dt>Enquiry ID</dt><dd>#<?= (int) $message['id'] ?></dd></div>
          <div><dt>IP address</dt><dd><?= esc($message['ip_address'] ?: 'Not set') ?></dd></div>
          <div><dt>Received</dt><dd><?= esc(format_date($message['created_at'], 'j F Y, H:i')) ?></dd></div>
        </dl>
      </div>
    </section>
  </div>

</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
