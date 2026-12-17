<?php
$ADMIN_BASE = '../';
require __DIR__ . '/../includes/bootstrap.php';
require_login($ADMIN_BASE);

$me = current_user();

$post = [
    'title' => '', 'slug' => '', 'excerpt' => '', 'content' => '',
    'featured_image' => null, 'visual' => 'editorial', 'category_id' => null,
    'tags' => '', 'author_id' => $me['id'], 'author_name' => setting('company_name'),
    'status' => 'draft', 'is_sample' => 0, 'featured' => 0,
    'published_at' => date('Y-m-d H:i:s'),
    'seo_title' => '', 'seo_description' => '',
];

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
    $post['author_id']       = post_int('author_id') ?: (int) $me['id'];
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

    [$uploaded, $uploadError] = handle_image_upload('featured_image', 'posts');
    if ($uploadError) {
        $errors['featured_image'] = $uploadError;
    } elseif ($uploaded) {
        $post['featured_image'] = $uploaded;
    }

    if (!$errors) {
        $slug = unique_slug('posts', slugify($post['slug'] !== '' ? $post['slug'] : $post['title']));
        $publishedAt = $post['published_at'] !== ''
            ? date('Y-m-d H:i:s', strtotime($post['published_at']))
            : date('Y-m-d H:i:s');

        $ok = db_run(
            'INSERT INTO posts
             (title, slug, excerpt, content, featured_image, visual, category_id, tags,
              author_id, author_name, status, is_sample, featured, reading_minutes,
              published_at, seo_title, seo_description)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
            [
                $post['title'], $slug,
                $post['excerpt'] !== '' ? $post['excerpt'] : excerpt_text($post['content'], 220),
                $post['content'], $post['featured_image'], $post['visual'],
                $post['category_id'], $post['tags'] ?: null,
                $post['author_id'], $post['author_name'], $post['status'],
                $post['is_sample'], $post['featured'], reading_minutes($post['content']),
                $publishedAt,
                $post['seo_title'] ?: null, $post['seo_description'] ?: null,
            ]
        );

        if ($ok !== false) {
            flash('success', 'Article "' . $post['title'] . '" was created' . ($post['status'] === 'published' ? ' and published.' : ' as a draft.'));
            redirect('edit?id=' . db_last_id());
        }
        $errors['form'] = 'The article could not be saved. Check the database connection and try again.';
    }
}

$categories = get_categories('post');
$authors    = db_all('SELECT id, name FROM users WHERE status = "active" ORDER BY name');
$is_edit    = false;

$admin_title = 'New article';
$admin_lead  = 'Write it, save it as a draft, publish it when it is ready.';
$crumbs = [
    ['label' => 'Insights', 'href' => './'],
    ['label' => 'New article'],
];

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
