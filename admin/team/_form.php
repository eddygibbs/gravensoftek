<?php
/**
 * Shared team-member form for create.php and edit.php.
 * Expects: $member, $errors, $is_edit.
 */
?>
<form method="post" enctype="multipart/form-data" data-dirty-guard novalidate>
  <?= csrf_field() ?>

  <div class="row g-3">

    <div class="col-lg-8">
      <section class="a-card mb-3">
        <div class="a-card__body">

          <div class="mb-3">
            <label class="form-label" for="role">Role <span class="req">*</span></label>
            <input type="text" class="form-control form-control-lg<?= isset($errors['role']) ? ' is-invalid' : '' ?>"
                   id="role" name="role" required value="<?= esc($member['role']) ?>"
                   placeholder="Founder / Technical Lead">
            <?php if (isset($errors['role'])): ?>
              <div class="invalid-feedback d-block"><?= esc($errors['role']) ?></div>
            <?php endif; ?>
          </div>

          <div class="form-check mb-3">
            <input class="form-check-input" type="checkbox" id="is_placeholder" name="is_placeholder" value="1"
                   <?= (int) $member['is_placeholder'] === 1 ? 'checked' : '' ?>>
            <label class="form-check-label" for="is_placeholder">
              This seat is not filled yet
              <span class="form-text d-block">
                Unfilled seats are kept for planning and are hidden from the public Team page.
              </span>
            </label>
          </div>

          <div class="mb-3">
            <label class="form-label" for="name">Name</label>
            <input type="text" class="form-control<?= isset($errors['name']) ? ' is-invalid' : '' ?>"
                   id="name" name="name" value="<?= esc($member['name']) ?>" placeholder="Leave blank for an open role">
            <?php if (isset($errors['name'])): ?>
              <div class="invalid-feedback d-block"><?= esc($errors['name']) ?></div>
            <?php endif; ?>
          </div>

          <div class="mb-0">
            <label class="form-label" for="bio">Bio</label>
            <textarea class="form-control" id="bio" name="bio" rows="4" data-counter="220"
                      placeholder="A short, specific description of what this person actually does."><?= esc($member['bio']) ?></textarea>
          </div>

        </div>
      </section>

      <section class="a-card mb-3">
        <div class="a-card__head"><h2>Contact &amp; links</h2></div>
        <div class="a-card__body">
          <div class="row g-3">
            <div class="col-md-4">
              <label class="form-label" for="email">Email</label>
              <input type="email" class="form-control<?= isset($errors['email']) ? ' is-invalid' : '' ?>"
                     id="email" name="email" value="<?= esc($member['email']) ?>">
              <?php if (isset($errors['email'])): ?><div class="invalid-feedback d-block"><?= esc($errors['email']) ?></div><?php endif; ?>
            </div>
            <div class="col-md-4">
              <label class="form-label" for="linkedin">LinkedIn</label>
              <input type="url" class="form-control" id="linkedin" name="linkedin" value="<?= esc($member['linkedin']) ?>" placeholder="https://…">
            </div>
            <div class="col-md-4">
              <label class="form-label" for="other_link">Other profile link</label>
              <input type="url" class="form-control" id="other_link" name="other_link" value="<?= esc($member['other_link']) ?>" placeholder="https://…">
            </div>
            <div class="col-12">
              <label class="form-label" for="skills">Skills</label>
              <input type="text" class="form-control" id="skills" name="skills"
                     value="<?= esc($member['skills']) ?>" placeholder="Systems architecture, Product strategy, Engineering leadership">
              <div class="form-text">Comma separated.</div>
            </div>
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
              <option value="draft" <?= $member['status'] === 'draft' ? 'selected' : '' ?>>Draft: hidden</option>
              <option value="published" <?= $member['status'] === 'published' ? 'selected' : '' ?>>Published: on the Team page</option>
            </select>
          </div>
          <div class="mb-0">
            <label class="form-label" for="display_order">Display order</label>
            <input type="number" class="form-control" id="display_order" name="display_order"
                   value="<?= (int) $member['display_order'] ?>" min="0" max="999">
          </div>
        </div>
      </section>

      <section class="a-card mb-3">
        <div class="a-card__head"><h2>Photo</h2></div>
        <div class="a-card__body">
          <div class="a-upload">
            <div class="a-upload__preview" id="teamImagePreview">
              <?php if ($member['photo']): ?>
                <img src="<?= esc($SITE_BASE . $member['photo']) ?>" alt="">
              <?php else: ?>
                <i class="bi bi-person"></i>
              <?php endif; ?>
            </div>
            <div class="a-upload__fields">
              <label class="form-label" for="photo">Upload</label>
              <input type="file" class="form-control form-control-sm" id="photo" name="photo"
                     accept="image/*" data-image-input="#teamImagePreview">
              <div class="form-text">A real photograph, portrait (4:5) works best. Displayed in grayscale, colour on hover.</div>
              <?php if ($member['photo']): ?>
                <div class="form-check mt-2">
                  <input class="form-check-input" type="checkbox" id="remove_photo" name="remove_photo" value="1">
                  <label class="form-check-label small" for="remove_photo">Remove the current photo</label>
                </div>
              <?php endif; ?>
            </div>
          </div>
          <p class="form-text mt-3 mb-0">
            No photo yet? Leave it blank: the public page shows a monogram portrait in the person's discipline colour
            rather than a stock or generated face.
          </p>
        </div>
      </section>

    </div>
  </div>

  <div class="a-formbar">
    <button type="submit" class="btn btn-primary">
      <i class="bi bi-check-lg me-1"></i><?= $is_edit ? 'Save changes' : 'Add to team' ?>
    </button>
    <a href="./" class="btn btn-link">Cancel</a>
  </div>
</form>
