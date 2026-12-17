<?php
$ADMIN_BASE = '../';
require __DIR__ . '/../includes/bootstrap.php';
require_login($ADMIN_BASE);

$id = (int) get_str('id');
$existing = $id ? db_one('SELECT * FROM posts WHERE id = ? LIMIT 1', [$id]) : null;

if (!$existing) {
    flash('error', 'That article no longer exists.');
    redirect('./');
}

$post   = $existing;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $post['title']           = post_str('title');
    $post['slug']            = post_str('slug');
    $post['excerpt']         = post_str('excerpt');
    $post['content']         = $_POST['content'] ?? '';
    $post['visual']          = post_str('visual', 'editorial');
    $post['category_id']     = post_int('category_id') ?: null;
    $post['tags']            = post_str('tags');
    $post['author_id']       = post_int('author_id') ?: null;
    $post['author_name']     = post_str('author_name') ?: setting('company_name');
    $post['status']          = post_enum('status', ['draft', 'published'], 'draft');
    $post['is_sample']       = 0;
    $post['featured']        = isset($_POST['featured']) ? 1 : 0;
    $post['seo_title']       = post_str('seo_title');
    $post['seo_description'] = post_str('seo_description');
    $post['published_at']    = post_str('published_at');

    if (isset($_POST['save_and_publish'])) {
        $post['status'] = 'published';
    }

    if ($post['title'] === '') {
        $errors['title'] = 'An article needs a title.';
    }
    if (trim(strip_tags($post['content'])) === '') {
        $errors['content'] = 'There is no content to publish.';
    }

    // Image: replace, remove, or leave alone.
    [$uploaded, $uploadError] = handle_image_upload('featured_image', 'posts');
    if ($uploadError) {
        $errors['featured_image'] = $uploadError;
    } elseif ($uploaded) {
        delete_upload($existing['featured_image']);
        $post['featured_image'] = $uploaded;
    } elseif (isset($_POST['remove_image'])) {
        delete_upload($existing['featured_image']);
        $post['featured_image'] = null;
    }

    if (!$errors) {
        $slug = unique_slug('posts', slugify($post['slug'] !== '' ? $post['slug'] : $post['title']), $id);
        $publishedAt = $post['published_at'] !== ''
            ? date('Y-m-d H:i:s', strtotime($post['published_at']))
            : $existing['published_at'];

        $ok = db_run(
            'UPDATE posts SET
                title = ?, slug = ?, excerpt = ?, content = ?, featured_image = ?, visual = ?,
                category_id = ?, tags = ?, author_id = ?, author_name = ?, status = ?,
                is_sample = ?, featured = ?, reading_minutes = ?, published_at = ?,
                seo_title = ?, seo_description = ?
             WHERE id = ?',
            [
                $post['title'], $slug,
                $post['excerpt'] !== '' ? $post['excerpt'] : excerpt_text($post['content'], 220),
                $post['content'], $post['featured_image'], $post['visual'],
                $post['category_id'], $post['tags'] ?: null,
                $post['author_id'], $post['author_name'], $post['status'],
                $post['is_sample'], $post['featured'], reading_minutes($post['content']),
                $publishedAt,
                $post['seo_title'] ?: null, $post['seo_description'] ?: null,
                $id,
            ]
        );

        if ($ok !== false) {
            flash('success', 'Changes to "' . $post['title'] . '" were saved.');
            redirect('edit?id=' . $id);
        }
        $errors['form'] = 'The changes could not be saved. Check the database connection and try again.';
    }
}

$categories = get_categories('post');
$authors    = db_all('SELECT id, name FROM users WHERE status = "active" ORDER BY name');
$is_edit    = true;

$admin_title = 'Edit article';
$admin_lead  = 'Last saved ' . time_ago($existing['updated_at']) . '.';
$crumbs = [
    ['label' => 'Insights', 'href' => './'],
    ['label' => excerpt_text($existing['title'], 42)],
];
$header_actions = '<form method="post" action="delete" data-confirm="Delete &quot;' . esc($existing['title'])
    . '&quot;? This cannot be undone.">' . csrf_field()
    . '<input type="hidden" name="id" value="' . (int) $id . '">'
    . '<button type="submit" class="btn btn-outline-danger"><i class="bi bi-trash me-1"></i>Delete</button></form>';

require __DIR__ . '/../includes/header.php';
?>

<?php if (isset($errors['form'])): ?>
  <div class="alert alert-danger"><?= esc($errors['form']) ?></div>
<?php elseif ($errors): ?>
  <div class="alert alert-danger">Please correct the highlighted fields.</div>
<?php endif; ?>
<?php if (isset($errors['featured_image'])): ?>
  <div class="alert alert-warning"><?= esc($errors['featured_image']) ?></div>
<?php endif; ?>

<?php require __DIR__ . '/_form.php'; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
