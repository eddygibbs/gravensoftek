<?php
$ADMIN_BASE = '../';
require __DIR__ . '/../includes/bootstrap.php';
require_admin($ADMIN_BASE);

$rows = db_all('SELECT * FROM site_settings ORDER BY setting_group, display_order, setting_key');

$groups = [];
foreach ($rows as $row) {
    $groups[$row['setting_group']][] = $row;
}
$group_labels = [
    'general' => 'Company',
    'contact' => 'Contact details',
    'social'  => 'Social links',
    'home'    => 'Homepage',
    'footer'  => 'Footer',
    'seo'     => 'SEO defaults',
    'mail'    => 'Email',
    'academy' => 'Academy: payments & support',
];

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    foreach ($rows as $row) {
        $key   = $row['setting_key'];
        $value = post_str($key);

        if ($row['input_type'] === 'email' && $value !== '' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
            $errors[$key] = 'That does not look like a valid email address.';
            continue;
        }
        if ($row['input_type'] === 'url' && $value !== '' && !filter_var($value, FILTER_VALIDATE_URL)) {
            $errors[$key] = 'That does not look like a valid URL.';
            continue;
        }

        db_run('UPDATE site_settings SET setting_value = ? WHERE setting_key = ?', [$value, $key]);
    }

    // Logo / favicon uploads, if provided, override the stored path.
    [$logo, $logoErr] = handle_image_upload('logo_upload', 'site');
    if ($logoErr) {
        $errors['logo_path'] = $logoErr;
    } elseif ($logo) {
        db_run('UPDATE site_settings SET setting_value = ? WHERE setting_key = "logo_path"', [$logo]);
    }

    if (!$errors) {
        flash('success', 'Site settings were saved.');
        redirect('./');
    }
    flash('error', 'Some values could not be saved: see the highlighted fields below.');
}

// Reload after any save so the form reflects what is actually stored.
$rows = db_all('SELECT * FROM site_settings ORDER BY setting_group, display_order, setting_key');
$groups = [];
foreach ($rows as $row) {
    $groups[$row['setting_group']][] = $row;
}

$admin_title = 'Site settings';
$admin_lead  = 'Centralised content used across every page: nothing here is hard-coded into a template.';
$crumbs = [['label' => 'Settings']];

require __DIR__ . '/../includes/header.php';
?>

<form method="post" enctype="multipart/form-data" action="./" data-dirty-guard novalidate>
  <?= csrf_field() ?>

  <?php foreach ($groups as $groupKey => $groupRows): ?>
    <section class="a-card mb-3">
      <div class="a-card__head"><h2><?= esc($group_labels[$groupKey] ?? ucfirst($groupKey)) ?></h2></div>
      <div class="a-card__body">
        <div class="row g-3">
          <?php foreach ($groupRows as $row): ?>
            <?php
              $key = $row['setting_key'];
              $wide = in_array($row['input_type'], ['textarea'], true) || $key === 'company_description';
            ?>
            <div class="col-12<?= $wide ? '' : ' col-md-6' ?>">
              <label class="form-label" for="<?= esc($key) ?>"><?= esc($row['label']) ?></label>

              <?php if ($key === 'logo_path'): ?>
                <div class="a-upload">
                  <div class="a-upload__preview" id="logoPreview">
                    <?php if ($row['setting_value']): ?>
                      <img src="<?= esc($SITE_BASE . $row['setting_value']) ?>" alt="">
                    <?php else: ?>
                      <i class="bi bi-image"></i>
                    <?php endif; ?>
                  </div>
                  <div class="a-upload__fields">
                    <input type="text" class="form-control form-control-sm mb-2" id="<?= esc($key) ?>"
                           name="<?= esc($key) ?>" value="<?= esc($row['setting_value']) ?>">
                    <input type="file" class="form-control form-control-sm" name="logo_upload"
                           accept="image/*" data-image-input="#logoPreview">
                    <div class="form-text">Upload a new logo, or edit the path directly.</div>
                    <?php if (isset($errors['logo_path'])): ?>
                      <div class="text-danger small mt-1"><?= esc($errors['logo_path']) ?></div>
                    <?php endif; ?>
                  </div>
                </div>

              <?php elseif ($row['input_type'] === 'textarea'): ?>
                <textarea class="form-control<?= isset($errors[$key]) ? ' is-invalid' : '' ?>"
                          id="<?= esc($key) ?>" name="<?= esc($key) ?>" rows="3"><?= esc($row['setting_value']) ?></textarea>

              <?php else: ?>
                <input type="<?= $row['input_type'] === 'email' ? 'email' : ($row['input_type'] === 'url' ? 'url' : 'text') ?>"
                       class="form-control<?= isset($errors[$key]) ? ' is-invalid' : '' ?>"
                       id="<?= esc($key) ?>" name="<?= esc($key) ?>" value="<?= esc($row['setting_value']) ?>">
              <?php endif; ?>

              <?php if (isset($errors[$key])): ?>
                <div class="invalid-feedback d-block"><?= esc($errors[$key]) ?></div>
              <?php endif; ?>

              <?php if ($key === 'site_url'): ?>
                <div class="form-text">Used for canonical tags, Open Graph and structured data. Set this to the real domain before launch.</div>
              <?php elseif ($key === 'mail_enabled'): ?>
                <div class="form-text">Enter <code>1</code> only once outbound email is actually configured on this server, until then, enquiries are stored in Messages and nothing is sent.</div>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </section>
  <?php endforeach; ?>

  <div class="a-formbar">
    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Save settings</button>
  </div>
</form>

<?php require __DIR__ . '/../includes/footer.php'; ?>
