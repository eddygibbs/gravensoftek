<?php
/**
 * Shared project form for create.php and edit.php.
 * Expects: $project, $errors, $categories, $is_edit, $gallery (edit only).
 */
$filter_options = [
    'software'           => 'Software',
    'ai'                 => 'AI',
    'iot'                => 'IoT',
    'data'               => 'Data',
    'digital-experience' => 'Digital experience',
];
$current_filters = array_map('strtolower', split_list($project['filters'] ?? ''));
?>
<form method="post" enctype="multipart/form-data" data-dirty-guard novalidate>
  <?= csrf_field() ?>

  <div class="row g-3">

    <!-- ===================== MAIN COLUMN ===================== -->
    <div class="col-lg-8">

      <section class="a-card mb-3">
        <div class="a-card__body">

          <div class="mb-3">
            <label class="form-label" for="name">Project name <span class="req">*</span></label>
            <input type="text" class="form-control form-control-lg<?= isset($errors['name']) ? ' is-invalid' : '' ?>"
                   id="name" name="name" data-slug-source required value="<?= esc($project['name']) ?>">
            <?php if (isset($errors['name'])): ?>
              <div class="invalid-feedback d-block"><?= esc($errors['name']) ?></div>
            <?php endif; ?>
          </div>

          <div class="mb-3">
            <label class="form-label" for="slug">URL slug</label>
            <div class="input-group">
              <span class="input-group-text">project.php?slug=</span>
              <input type="text" class="form-control" id="slug" name="slug" data-slug-target value="<?= esc($project['slug']) ?>">
            </div>
          </div>

          <div class="mb-3">
            <label class="form-label" for="short_description">Short description <span class="req">*</span></label>
            <textarea class="form-control<?= isset($errors['short_description']) ? ' is-invalid' : '' ?>"
                      id="short_description" name="short_description" rows="3" data-counter="260" required
                      placeholder="One or two sentences. This is what appears on the Projects page."><?= esc($project['short_description']) ?></textarea>
            <?php if (isset($errors['short_description'])): ?>
              <div class="invalid-feedback d-block"><?= esc($errors['short_description']) ?></div>
            <?php endif; ?>
          </div>

          <div class="mb-0">
            <label class="form-label" for="full_description">Full description</label>
            <textarea class="form-control" id="full_description" name="full_description" rows="10"
                      placeholder="The thinking behind the project. Separate paragraphs with a blank line."><?= esc($project['full_description']) ?></textarea>
            <div class="form-text">Plain text. A blank line starts a new paragraph on the project page.</div>
          </div>

        </div>
      </section>

      <section class="a-card mb-3">
        <div class="a-card__head"><h2>Details</h2></div>
        <div class="a-card__body">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label" for="project_type">Project type</label>
              <input type="text" class="form-control" id="project_type" name="project_type"
                     value="<?= esc($project['project_type']) ?>" placeholder="Business system, Data platform, Concept study…">
            </div>
            <div class="col-md-6">
              <label class="form-label" for="category_id">Discipline</label>
              <select class="form-select" id="category_id" name="category_id">
                <option value="">None</option>
                <?php foreach ($categories as $cat): ?>
                  <option value="<?= (int) $cat['id'] ?>" <?= (int) $project['category_id'] === (int) $cat['id'] ? 'selected' : '' ?>>
                    <?= esc($cat['name']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-12">
              <label class="form-label" for="technology">Technology</label>
              <input type="text" class="form-control" id="technology" name="technology"
                     value="<?= esc($project['technology']) ?>" placeholder="PHP, MySQL, ESP32, MQTT">
              <div class="form-text">Comma separated. Shown under the project on the Projects page.</div>
            </div>
            <div class="col-12">
              <label class="form-label" for="external_url">External link</label>
              <input type="url" class="form-control" id="external_url" name="external_url"
                     value="<?= esc($project['external_url']) ?>" placeholder="https://…">
              <div class="form-text">Optional: a live site or repository, if there is one to show.</div>
            </div>
          </div>
        </div>
      </section>

      <?php if ($is_edit): ?>
      <section class="a-card mb-3">
        <div class="a-card__head">
          <h2>Gallery</h2>
          <span class="a-table__sub"><?= count($gallery) ?> image<?= count($gallery) === 1 ? '' : 's' ?></span>
        </div>
        <div class="a-card__body">
          <?php if ($gallery): ?>
            <div class="row g-2 mb-3">
              <?php foreach ($gallery as $img): ?>
                <div class="col-6 col-md-3">
                  <div class="a-card">
                    <img src="<?= esc($SITE_BASE . $img['image_path']) ?>" alt=""
                         style="width:100%;height:110px;object-fit:cover">
                    <div class="p-2">
                      <input type="text" class="form-control form-control-sm mb-2"
                             name="gallery_caption[<?= (int) $img['id'] ?>]"
                             value="<?= esc($img['caption']) ?>" placeholder="Caption">
                      <div class="form-check">
                        <input class="form-check-input" type="checkbox" value="1"
                               id="gdel<?= (int) $img['id'] ?>" name="gallery_delete[<?= (int) $img['id'] ?>]">
                        <label class="form-check-label small text-danger" for="gdel<?= (int) $img['id'] ?>">Remove</label>
                      </div>
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>

          <label class="form-label" for="gallery_images">Add images</label>
          <input type="file" class="form-control" id="gallery_images" name="gallery_images[]" accept="image/*" multiple>
          <div class="form-text">Shown below the project description. Up to 4&nbsp;MB each.</div>
        </div>
      </section>
      <?php endif; ?>
    </div>

    <!-- ===================== SIDE COLUMN ===================== -->
    <div class="col-lg-4">

      <section class="a-card mb-3">
        <div class="a-card__head"><h2>Project status</h2></div>
        <div class="a-card__body">
          <div class="mb-3">
            <label class="form-label" for="nature">Project origin <span class="req">*</span></label>
            <select class="form-select" id="nature" name="nature">
              <option value="real" <?= $project['nature'] === 'real' ? 'selected' : '' ?>>Client project</option>
              <option value="demo" <?= $project['nature'] === 'demo' ? 'selected' : '' ?>>In-house build</option>
              <option value="concept" <?= $project['nature'] === 'concept' ? 'selected' : '' ?>>Design study</option>
            </select>
            <div class="form-text">
              For internal reference only. The public site shows the delivery stage.
            </div>
          </div>

          <div class="mb-0">
            <label class="form-label" for="stage">Delivery stage</label>
            <select class="form-select" id="stage" name="stage">
              <option value="in_development" <?= $project['stage'] === 'in_development' ? 'selected' : '' ?>>In development</option>
              <option value="completed" <?= $project['stage'] === 'completed' ? 'selected' : '' ?>>Completed</option>
            </select>
          </div>
        </div>
      </section>

      <section class="a-card mb-3">
        <div class="a-card__head"><h2>Publishing</h2></div>
        <div class="a-card__body">
          <div class="mb-3">
            <label class="form-label" for="status">Status</label>
            <select class="form-select" id="status" name="status">
              <option value="draft" <?= $project['status'] === 'draft' ? 'selected' : '' ?>>Draft, not on the site</option>
              <option value="published" <?= $project['status'] === 'published' ? 'selected' : '' ?>>Published: live</option>
            </select>
          </div>

          <div class="mb-3">
            <label class="form-label" for="display_order">Display order</label>
            <input type="number" class="form-control" id="display_order" name="display_order"
                   value="<?= (int) $project['display_order'] ?>" min="0" max="999">
            <div class="form-text">Lower numbers appear first. The first project runs full width.</div>
          </div>

          <div class="mb-3">
            <label class="form-label" for="published_at">Publication date</label>
            <input type="date" class="form-control" id="published_at" name="published_at"
                   value="<?= esc($project['published_at'] ? date('Y-m-d', strtotime($project['published_at'])) : '') ?>">
          </div>

          <div class="form-check mb-0">
            <input class="form-check-input" type="checkbox" id="featured" name="featured" value="1"
                   <?= (int) $project['featured'] === 1 ? 'checked' : '' ?>>
            <label class="form-check-label" for="featured">
              Show on the homepage
              <span class="form-text d-block">The homepage shows the first three featured projects.</span>
            </label>
          </div>
        </div>
      </section>

      <section class="a-card mb-3">
        <div class="a-card__head"><h2>Filters</h2></div>
        <div class="a-card__body">
          <p class="form-text mt-0">Which filter buttons on the Projects page should show this?</p>
          <?php foreach ($filter_options as $key => $label): ?>
            <div class="form-check">
              <input class="form-check-input" type="checkbox" value="<?= esc($key) ?>"
                     id="filter-<?= esc($key) ?>" name="filters[]"
                     <?= in_array($key, $current_filters, true) ? 'checked' : '' ?>>
              <label class="form-check-label" for="filter-<?= esc($key) ?>"><?= esc($label) ?></label>
            </div>
          <?php endforeach; ?>
        </div>
      </section>

      <section class="a-card mb-3">
        <div class="a-card__head"><h2>Artwork</h2></div>
        <div class="a-card__body">
          <div class="a-upload mb-3">
            <div class="a-upload__preview" id="projectImagePreview">
              <?php if ($project['image']): ?>
                <img src="<?= esc($SITE_BASE . $project['image']) ?>" alt="">
              <?php else: ?>
                <i class="bi bi-image"></i>
              <?php endif; ?>
            </div>
            <div class="a-upload__fields">
              <label class="form-label" for="image">Main image</label>
              <input type="file" class="form-control form-control-sm" id="image" name="image"
                     accept="image/*" data-image-input="#projectImagePreview">
              <div class="form-text">A real screenshot beats an illustration whenever you have one.</div>
              <?php if ($project['image']): ?>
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
                  <option value="<?= esc($key) ?>" <?= $project['visual'] === $key ? 'selected' : '' ?>><?= esc($label) ?></option>
                <?php endforeach; ?>
              </optgroup>
            <?php endforeach; ?>
          </select>
          <div class="form-text">Drawn in the site's own style and used until a real image is uploaded.</div>
        </div>
      </section>

    </div>
  </div>

  <div class="a-formbar">
    <button type="submit" name="save" value="1" class="btn btn-primary">
      <i class="bi bi-check-lg me-1"></i><?= $is_edit ? 'Save changes' : 'Create project' ?>
    </button>
    <a href="./" class="btn btn-link">Cancel</a>
    <?php if ($is_edit && $project['status'] === 'published'): ?>
      <div class="a-formbar__spacer"></div>
      <a href="<?= esc($SITE_BASE) ?>project?slug=<?= urlencode($project['slug']) ?>"
         class="btn btn-outline-secondary" target="_blank" rel="noopener">
        <i class="bi bi-box-arrow-up-right me-1"></i>View on the site
      </a>
    <?php endif; ?>
  </div>
</form>
