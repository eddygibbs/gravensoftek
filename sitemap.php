<?php
/**
 * XML sitemap, generated from the database so newly published articles
 * and projects appear without anyone editing a file.
 *
 * Reachable at sitemap.xml too: .htaccess rewrites that name
 * onto this script so the conventional URL keeps working.
 */

require_once __DIR__ . '/includes/config.php';

header('Content-Type: application/xml; charset=UTF-8');

/** Newest change across a table, used for the static pages' lastmod. */
$latest = static function (string $table, string $column = 'updated_at'): ?string {
    $value = db_value("SELECT MAX(`{$column}`) AS m FROM `{$table}`", [], null);
    return $value ? date('c', strtotime((string) $value)) : null;
};

$posts    = get_posts();
$projects = get_projects();

$urls = [
    ['loc' => site_url(''),             'priority' => '1.0', 'freq' => 'weekly',  'lastmod' => $latest('site_settings')],
    ['loc' => site_url('about.php'),    'priority' => '0.8', 'freq' => 'monthly', 'lastmod' => null],
    ['loc' => site_url('privacy.php'),  'priority' => '0.3', 'freq' => 'yearly',  'lastmod' => null],
    ['loc' => site_url('terms.php'),    'priority' => '0.3', 'freq' => 'yearly',  'lastmod' => null],
    ['loc' => site_url('refunds.php'),  'priority' => '0.3', 'freq' => 'yearly',  'lastmod' => null],
    ['loc' => site_url('services.php'), 'priority' => '0.9', 'freq' => 'monthly', 'lastmod' => $latest('services')],
    ['loc' => site_url('projects.php'), 'priority' => '0.9', 'freq' => 'weekly',  'lastmod' => $latest('projects')],
    ['loc' => site_url('team.php'),     'priority' => '0.7', 'freq' => 'monthly', 'lastmod' => $latest('team_members')],
    ['loc' => site_url('blog.php'),     'priority' => '0.9', 'freq' => 'weekly',  'lastmod' => $latest('posts')],
    ['loc' => site_url('contact.php'),  'priority' => '0.8', 'freq' => 'yearly',  'lastmod' => null],
];

foreach ($projects as $project) {
    $urls[] = [
        'loc'      => site_url('project.php?slug=' . $project['slug']),
        'priority' => (int) $project['featured'] === 1 ? '0.8' : '0.7',
        'freq'     => 'monthly',
        'lastmod'  => $project['updated_at'] ? date('c', strtotime($project['updated_at'])) : null,
    ];
}

foreach ($posts as $post) {
    $urls[] = [
        'loc'      => site_url('blog-post.php?slug=' . $post['slug']),
        'priority' => (int) $post['featured'] === 1 ? '0.8' : '0.6',
        'freq'     => 'monthly',
        'lastmod'  => $post['updated_at'] ? date('c', strtotime($post['updated_at'])) : null,
    ];
}

// Academy: catalogue, showcase and every published course.
$academy_tables = (int) db_value("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'courses'", [], 0);
if ($academy_tables) {
    $urls[] = ['loc' => site_url('academy.php'),  'priority' => '0.9', 'freq' => 'weekly', 'lastmod' => $latest('courses')];
    $urls[] = ['loc' => site_url('showcase.php'), 'priority' => '0.6', 'freq' => 'weekly', 'lastmod' => null];
    $urls[] = ['loc' => site_url('teach.php'),    'priority' => '0.6', 'freq' => 'monthly', 'lastmod' => null];
    foreach (db_all('SELECT slug, updated_at, featured FROM courses WHERE status = "published" ORDER BY display_order') as $course) {
        $urls[] = [
            'loc'      => site_url('course.php?slug=' . $course['slug']),
            'priority' => (int) $course['featured'] === 1 ? '0.8' : '0.7',
            'freq'     => 'weekly',
            'lastmod'  => $course['updated_at'] ? date('c', strtotime($course['updated_at'])) : null,
        ];
    }
}

// Category listings — real pages with distinct content, worth indexing.
foreach (get_categories('post') as $category) {
    $urls[] = [
        'loc'      => site_url('blog.php?category=' . $category['slug']),
        'priority' => '0.5',
        'freq'     => 'monthly',
        'lastmod'  => null,
    ];
}

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
<?php foreach ($urls as $url): ?>
  <url>
    <loc><?= esc($url['loc']) ?></loc>
<?php if ($url['lastmod']): ?>
    <lastmod><?= esc($url['lastmod']) ?></lastmod>
<?php endif; ?>
    <changefreq><?= esc($url['freq']) ?></changefreq>
    <priority><?= esc($url['priority']) ?></priority>
  </url>
<?php endforeach; ?>
</urlset>
