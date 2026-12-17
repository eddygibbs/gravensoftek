<?php
/**
 * Shared article form, used by create.php and edit.php.
 *
 * Expects: $post (array of current values), $errors (array), $categories,
 *          $authors, $is_edit (bool), $SITE_BASE, $ADMIN_BASE.
 */
?>
<form method="post" enctype="multipart/form-data" data-dirty-guard novalidate>
  <?= csrf_field() ?>

  <div class="row g-3">

    <!-- ===================== MAIN COLUMN ===================== -->
    <div class="col-lg-8">
      <section class="a-card mb-3">
        <div class="a-card__body">

          <div class="mb-3">
            <label class="form-label" for="title">Title <span class="req">*</span></label>
            <input type="text" class="form-control form-control-lg<?= isset($errors['title']) ? ' is-invalid' : '' ?>"
                   id="title" name="title" data-slug-source required
                   value="<?= esc($post['title']) ?>" placeholder="What is this article called?">
            <?php if (isset($errors['title'])): ?>
              <div class="invalid-feedback d-block"><?= esc($errors['title']) ?></div>
            <?php endif; ?>
          </div>

          <div class="mb-3">
            <label class="form-label" for="slug">URL slug</label>
            <div class="input-group">
              <span class="input-group-text">blog-post.php?slug=</span>
              <input type="text" class="form-control" id="slug" name="slug" data-slug-target
                     value="<?= esc($post['slug']) ?>" placeholder="generated-from-the-title">
            </div>
            <div class="form-text">Leave blank to generate it from the title. Changing it breaks existing links.</div>
          </div>

          <div class="mb-3">
            <label class="form-label" for="excerpt">Excerpt</label>
            <textarea class="form-control" id="excerpt" name="excerpt" rows="3" data-counter="260"
                      placeholder="The one or two sentences that appear on cards and in search results."><?= esc($post['excerpt']) ?></textarea>
          </div>

          <div class="mb-0">
            <label class="form-label" for="content">Content <span class="req">*</span></label>
            <textarea class="form-control a-editor<?= isset($errors['content']) ? ' is-invalid' : '' ?>"
                      id="content" name="content" rows="18" required
                      placeholder="&lt;p&gt;Write in paragraphs.&lt;/p&gt;&#10;&#10;&lt;h2&gt;A section heading&lt;/h2&gt;&#10;&lt;p&gt;More text.&lt;/p&gt;"><?= esc($post['content']) ?></textarea>
            <div class="form-text">
              Simple HTML is supported: <code>&lt;p&gt; &lt;h2&gt; &lt;h3&gt; &lt;ul&gt; &lt;li&gt;
              &lt;strong&gt; &lt;em&gt; &lt;a&gt; &lt;blockquote&gt; &lt;img&gt;</code>.
              Anything else is stripped when the page renders. Reading time is calculated on save.
            </div>
            <?php if (isset($errors['content'])): ?>
              <div class="invalid-feedback d-block"><?= esc($errors['content']) ?></div>
            <?php endif; ?>
          </div>

        </div>
      </section>

      <!-- SEO -->
      <section class="a-card mb-3">
        <div class="a-card__head"><h2>Search engine listing</h2></div>
        <div class="a-card__body">
          <div class="mb-3">
            <label class="form-label" for="seo_title">SEO title</label>
            <input type="text" class="form-control" id="seo_title" name="seo_title" data-counter="60"
                   value="<?= esc($post['seo_title']) ?>" placeholder="Defaults to the article title">
          </div>
          <div class="mb-0">
            <label class="form-label" for="seo_description">SEO description</label>
            <textarea class="form-control" id="seo_description" name="seo_description" rows="2" data-counter="158"
                      placeholder="Defaults to the excerpt"><?= esc($post['seo_description']) ?></textarea>
          </div>
        </div>
      </section>
    </div>

    <!-- ===================== SIDE COLUMN ===================== -->
    <div class="col-lg-4">

      <section class="a-card mb-3">
        <div class="a-card__head"><h2>Publishing</h2></div>
        <div class="a-card__body">

          <div class="mb-3">
            <label class="form-label" for="status">Status</label>
            <select class="form-select" id="status" name="status">
              <option value="draft" <?= $post['status'] === 'draft' ? 'selected' : '' ?>>Draft, not on the site</option>
              <option value="published" <?= $post['status'] === 'published' ? 'selected' : '' ?>>Published: live</option>
            </select>
          </div>

          <div class="mb-3">
            <label class="form-label" for="published_at">Publication date</label>
            <input type="datetime-local" class="form-control" id="published_at" name="published_at"
                   value="<?= esc($post['published_at'] ? date('Y-m-d\TH:i', strtotime($post['published_at'])) : '') ?>">
            <div class="form-text">A future date keeps the article off the site until then.</div>
          </div>

          <div class="mb-3">
            <label class="form-label" for="author_id">Author</label>
            <select class="form-select" id="author_id" name="author_id">
              <?php foreach ($authors as $a): ?>
                <option value="<?= (int) $a['id'] ?>" <?= (int) $post['author_id'] === (int) $a['id'] ? 'selected' : '' ?>>
                  <?= esc($a['name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="mb-3">
            <label class="form-label" for="author_name">Byline shown on the site</label>
            <input type="text" class="form-control" id="author_name" name="author_name"
                   value="<?= esc($post['author_name']) ?>" placeholder="Gravensoft Tech">
            <div class="form-text">Leave as the company name unless a named person actually wrote it.</div>
          </div>

          <div class="form-check mb-2">
            <input class="form-check-input" type="checkbox" id="featured" name="featured" value="1"
                   <?= (int) $post['featured'] === 1 ? 'checked' : '' ?>>
            <label class="form-check-label" for="featured">
              Feature at the top of the Insights page
            </label>
          </div>

        </div>
      </section>

      <section class="a-card mb-3">
        <div class="a-card__head"><h2>Category &amp; tags</h2></div>
        <div class="a-card__body">
          <div class="mb-3">
            <label class="form-label" for="category_id">Category</label>
            <select class="form-select" id="category_id" name="category_id">
              <option value="">Uncategorised</option>
              <?php foreach ($categories as $cat): ?>
                <option value="<?= (int) $cat['id'] ?>" <?= (int) $post['category_id'] === (int) $cat['id'] ? 'selected' : '' ?>>
                  <?= esc($cat['name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-0">
            <label class="form-label" for="tags">Tags</label>
            <input type="text" class="form-control" id="tags" name="tags"
                   value="<?= esc($post['tags']) ?>" placeholder="AI, dashboards, Uganda">
            <div class="form-text">Comma separated.</div>
          </div>
        </div>
      </section>

      <section class="a-card mb-3">
        <div class="a-card__head"><h2>Artwork</h2></div>
        <div class="a-card__body">
          <div class="a-upload mb-3">
            <div class="a-upload__preview" id="postImagePreview">
              <?php if ($post['featured_image']): ?>
                <img src="<?= esc($SITE_BASE . $post['featured_image']) ?>" alt="">
              <?php else: ?>
                <i class="bi bi-image"></i>
              <?php endif; ?>
            </div>
            <div class="a-upload__fields">
              <label class="form-label" for="featured_image">Featured image</label>
              <input type="file" class="form-control form-control-sm" id="featured_image"
                     name="featured_image" accept="image/*" data-image-input="#postImagePreview">
              <div class="form-text">JPG, PNG, GIF or WebP, up to 4&nbsp;MB.</div>
              <?php if ($post['featured_image']): ?>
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
                  <option value="<?= esc($key) ?>" <?= $post['visual'] === $key ? 'selected' : '' ?>><?= esc($label) ?></option>
                <?php endforeach; ?>
              </optgroup>
            <?php endforeach; ?>
          </select>
          <div class="form-text">Used when no image is uploaded: a built-in illustration drawn in the site's own style.</div>
        </div>
      </section>

    </div>
  </div>

  <div class="a-formbar">
    <button type="submit" name="save" value="1" class="btn btn-primary">
      <i class="bi bi-check-lg me-1"></i><?= $is_edit ? 'Save changes' : 'Create article' ?>
    </button>
    <button type="submit" name="save_and_publish" value="1" class="btn btn-success">
      <i class="bi bi-send me-1"></i>Save &amp; publish
    </button>
    <a href="./" class="btn btn-link">Cancel</a>

    <?php if ($is_edit): ?>
      <div class="a-formbar__spacer"></div>
      <?php if ($post['status'] === 'published'): ?>
        <a href="<?= esc($SITE_BASE) ?>blog-post?slug=<?= urlencode($post['slug']) ?>"
           class="btn btn-outline-secondary" target="_blank" rel="noopener">
          <i class="bi bi-box-arrow-up-right me-1"></i>View on the site
        </a>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</form>
