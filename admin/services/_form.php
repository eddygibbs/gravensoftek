<?php
/**
 * Shared service form for create.php and edit.php.
 * Expects: $service, $errors, $is_edit.
 */
?>
<form method="post" enctype="multipart/form-data" data-dirty-guard novalidate>
  <?= csrf_field() ?>

  <div class="row g-3">

    <div class="col-lg-8">
      <section class="a-card mb-3">
        <div class="a-card__body">

          <div class="mb-3">
            <label class="form-label" for="name">Service name <span class="req">*</span></label>
            <input type="text" class="form-control form-control-lg<?= isset($errors['name']) ? ' is-invalid' : '' ?>"
                   id="name" name="name" data-slug-source required value="<?= esc($service['name']) ?>">
            <?php if (isset($errors['name'])): ?>
              <div class="invalid-feedback d-block"><?= esc($errors['name']) ?></div>
            <?php endif; ?>
          </div>

          <div class="mb-3">
            <label class="form-label" for="slug">Anchor slug</label>
            <div class="input-group">
              <span class="input-group-text">services.php#</span>
              <input type="text" class="form-control" id="slug" name="slug" data-slug-target value="<?= esc($service['slug']) ?>">
            </div>
            <div class="form-text">Used by the menu and footer links. Changing it breaks existing links.</div>
          </div>

          <div class="mb-3">
            <label class="form-label" for="short_description">Short description <span class="req">*</span></label>
            <textarea class="form-control<?= isset($errors['short_description']) ? ' is-invalid' : '' ?>"
                      id="short_description" name="short_description" rows="3" data-counter="220" required
                      placeholder="One or two sentences. Appears on the homepage, in the menu and at the top of the service."><?= esc($service['short_description']) ?></textarea>
            <?php if (isset($errors['short_description'])): ?>
              <div class="invalid-feedback d-block"><?= esc($errors['short_description']) ?></div>
            <?php endif; ?>
          </div>

          <div class="mb-3">
            <label class="form-label" for="full_description">Full description</label>
            <textarea class="form-control" id="full_description" name="full_description" rows="6"
                      placeholder="A paragraph explaining how the work actually runs."><?= esc($service['full_description']) ?></textarea>
          </div>

          <div class="mb-0">
            <label class="form-label" for="capabilities">Capabilities</label>
            <textarea class="form-control" id="capabilities" name="capabilities" rows="7"
                      placeholder="One capability per line&#10;Product discovery &amp; scoping&#10;Interface and interaction design"><?= esc($service['capabilities']) ?></textarea>
            <div class="form-text">One per line. Rendered as the bullet list on the Services page.</div>
          </div>

        </div>
      </section>
    </div>

    <div class="col-lg-4">

      <section class="a-card mb-3">
        <div class="a-card__head"><h2>Publishing</h2></div>
        <div class="a-card__body">
          <div class="mb-3">
            <label class="form-label" for="status">Status</label>
            <select class="form-select" id="status" name="status">
              <option value="draft" <?= $service['status'] === 'draft' ? 'selected' : '' ?>>Draft: hidden</option>
              <option value="published" <?= $service['status'] === 'published' ? 'selected' : '' ?>>Published: live</option>
            </select>
            <div class="form-text">Drafts disappear from the Services page, the Solutions menu and the footer.</div>
          </div>

          <div class="mb-3">
            <label class="form-label" for="category">Category label</label>
            <input type="text" class="form-control" id="category" name="category"
                   value="<?= esc($service['category']) ?>" placeholder="Software, Intelligence, Engineering, Design…">
          </div>

          <div class="mb-3">
            <label class="form-label" for="display_order">Display order</label>
            <input type="number" class="form-control" id="display_order" name="display_order"
                   value="<?= (int) $service['display_order'] ?>" min="0" max="999">
          </div>

          <div class="form-check mb-0">
            <input class="form-check-input" type="checkbox" id="featured" name="featured" value="1"
                   <?= (int) $service['featured'] === 1 ? 'checked' : '' ?>>
            <label class="form-check-label" for="featured">Mark as a core capability</label>
          </div>
        </div>
      </section>

      <section class="a-card mb-3">
        <div class="a-card__head"><h2>Icon &amp; artwork</h2></div>
        <div class="a-card__body">

          <div class="mb-3">
            <label class="form-label" for="icon">Menu icon</label>
            <select class="form-select" id="icon" name="icon">
              <?php foreach (icon_options() as $key => $label): ?>
                <option value="<?= esc($key) ?>" <?= $service['icon'] === $key ? 'selected' : '' ?>><?= esc($label) ?></option>
              <?php endforeach; ?>
            </select>
            <div class="form-text">Shown in the Solutions dropdown and on the homepage tiles.</div>
          </div>

          <div class="a-upload mb-3">
            <div class="a-upload__preview" id="serviceImagePreview">
              <?php if ($service['image']): ?>
                <img src="<?= esc($SITE_BASE . $service['image']) ?>" alt="">
              <?php else: ?>
                <i class="bi bi-image"></i>
              <?php endif; ?>
            </div>
            <div class="a-upload__fields">
              <label class="form-label" for="image">Image</label>
              <input type="file" class="form-control form-control-sm" id="image" name="image"
                     accept="image/*" data-image-input="#serviceImagePreview">
              <?php if ($service['image']): ?>
                <div class="form-check mt-2">
                  <input class="form-check-input" type="checkbox" id="remove_image" name="remove_image" value="1">
                  <label class="form-check-label small" for="remove_image">Remove the current image</label>
                </div>
              <?php endif; ?>
            </div>
          </div>

          <label class="form-label" for="visual">Fallback artwork</label>
          <select class="form-select" id="visual" name="visual">
            <?php foreach (visual_options() as $group => $options): ?>
              <optgroup label="<?= esc($group) ?>">
                <?php foreach ($options as $key => $label): ?>
                  <option value="<?= esc($key) ?>" <?= $service['visual'] === $key ? 'selected' : '' ?>><?= esc($label) ?></option>
                <?php endforeach; ?>
              </optgroup>
            <?php endforeach; ?>
          </select>
          <div class="form-text">Pick the illustration that best shows what this capability produces.</div>
        </div>
      </section>

    </div>
  </div>

  <div class="a-formbar">
    <button type="submit" class="btn btn-primary">
      <i class="bi bi-check-lg me-1"></i><?= $is_edit ? 'Save changes' : 'Create service' ?>
    </button>
    <a href="./" class="btn btn-link">Cancel</a>
  </div>
</form>
