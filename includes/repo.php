<?php
/**
 * Content repository — every public page reads through these functions,
 * so nothing displayed on the website is hard-coded in a template.
 */

declare(strict_types=1);

// ---------------------------------------------------------------------
// Services
// ---------------------------------------------------------------------

function get_services(bool $featuredOnly = false, ?int $limit = null): array
{
    $sql = 'SELECT * FROM services WHERE status = "published"';
    if ($featuredOnly) {
        $sql .= ' AND featured = 1';
    }
    $sql .= ' ORDER BY display_order ASC, id ASC';
    if ($limit) {
        $sql .= ' LIMIT ' . (int) $limit;
    }
    return db_all($sql);
}

function get_service(string $slug): ?array
{
    return db_one('SELECT * FROM services WHERE slug = ? AND status = "published" LIMIT 1', [$slug]);
}

// ---------------------------------------------------------------------
// Projects
// ---------------------------------------------------------------------

function get_projects(array $options = []): array
{
    $featured = $options['featured'] ?? false;
    $limit    = $options['limit'] ?? null;

    $sql = 'SELECT p.*, c.name AS category_name, c.slug AS category_slug
            FROM projects p
            LEFT JOIN categories c ON c.id = p.category_id
            WHERE p.status = "published"';
    if ($featured) {
        $sql .= ' AND p.featured = 1';
    }
    $sql .= ' ORDER BY p.display_order ASC, p.published_at DESC, p.id ASC';
    if ($limit) {
        $sql .= ' LIMIT ' . (int) $limit;
    }
    return db_all($sql);
}

function get_project(string $slug): ?array
{
    return db_one(
        'SELECT p.*, c.name AS category_name, c.slug AS category_slug
         FROM projects p LEFT JOIN categories c ON c.id = p.category_id
         WHERE p.slug = ? AND p.status = "published" LIMIT 1',
        [$slug]
    );
}

function get_project_images(int $projectId): array
{
    return db_all(
        'SELECT * FROM project_images WHERE project_id = ? ORDER BY display_order ASC, id ASC',
        [$projectId]
    );
}

/**
 * The filter chips on projects.php are derived from the filter tags that
 * published projects actually carry, so the control never offers an empty
 * category.
 */
function get_project_filters(array $projects): array
{
    $labels = [
        'software'           => 'Software',
        'ai'                 => 'AI',
        'iot'                => 'IoT',
        'data'               => 'Data',
        'digital-experience' => 'Digital experience',
    ];
    $found = [];
    foreach ($projects as $p) {
        foreach (split_list($p['filters'] ?? '') as $tag) {
            $tag = strtolower($tag);
            if (isset($labels[$tag])) {
                $found[$tag] = $labels[$tag];
            }
        }
    }
    // Preserve the canonical order rather than order of appearance.
    $ordered = [];
    foreach ($labels as $key => $label) {
        if (isset($found[$key])) {
            $ordered[$key] = $label;
        }
    }
    return $ordered;
}

// ---------------------------------------------------------------------
// Posts
// ---------------------------------------------------------------------

function get_posts(array $options = []): array
{
    $limit    = $options['limit'] ?? null;
    $offset   = $options['offset'] ?? 0;
    $featured = $options['featured'] ?? null;
    $exclude  = $options['exclude'] ?? null;
    $category = $options['category_id'] ?? null;

    $sql = 'SELECT p.*, c.name AS category_name, c.slug AS category_slug
            FROM posts p LEFT JOIN categories c ON c.id = p.category_id
            WHERE p.status = "published" AND (p.published_at IS NULL OR p.published_at <= NOW())';
    $params = [];

    if ($featured === true) {
        $sql .= ' AND p.featured = 1';
    }
    if ($exclude) {
        $sql .= ' AND p.id <> ?';
        $params[] = (int) $exclude;
    }
    if ($category) {
        $sql .= ' AND p.category_id = ?';
        $params[] = (int) $category;
    }

    $sql .= ' ORDER BY p.published_at DESC, p.id DESC';
    if ($limit) {
        $sql .= ' LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset;
    }

    return db_all($sql, $params);
}

function get_post(string $slug): ?array
{
    return db_one(
        'SELECT p.*, c.name AS category_name, c.slug AS category_slug
         FROM posts p LEFT JOIN categories c ON c.id = p.category_id
         WHERE p.slug = ? AND p.status = "published" LIMIT 1',
        [$slug]
    );
}

/** Related articles: same category first, then the most recent others. */
function get_related_posts(array $post, int $limit = 3): array
{
    $related = [];
    if (!empty($post['category_id'])) {
        $related = get_posts([
            'category_id' => (int) $post['category_id'],
            'exclude'     => (int) $post['id'],
            'limit'       => $limit,
        ]);
    }
    if (count($related) < $limit) {
        $have = array_column($related, 'id');
        foreach (get_posts(['exclude' => (int) $post['id'], 'limit' => $limit + 3]) as $candidate) {
            if (count($related) >= $limit) {
                break;
            }
            if (!in_array($candidate['id'], $have, true)) {
                $related[] = $candidate;
                $have[] = $candidate['id'];
            }
        }
    }
    return array_slice($related, 0, $limit);
}

function count_published_posts(): int
{
    return (int) db_value('SELECT COUNT(*) AS c FROM posts WHERE status = "published"', [], 0);
}

// ---------------------------------------------------------------------
// Team
// ---------------------------------------------------------------------

function get_team(): array
{
    return db_all('SELECT * FROM team_members WHERE status = "published" ORDER BY display_order ASC, id ASC');
}

// ---------------------------------------------------------------------
// Categories
// ---------------------------------------------------------------------

function get_categories(string $kind): array
{
    return db_all('SELECT * FROM categories WHERE kind = ? ORDER BY name ASC', [$kind]);
}

// ---------------------------------------------------------------------
// Contact
// ---------------------------------------------------------------------

/** Store an enquiry. Returns the new id, or 0 on failure. */
function save_enquiry(array $data): int
{
    $ok = db_run(
        'INSERT INTO contact_messages (name, email, phone, company, project_type, budget, message, ip_address)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
        [
            $data['name'],
            $data['email'],
            $data['phone'] ?: null,
            $data['company'] ?: null,
            $data['project_type'] ?: null,
            $data['budget'] ?: null,
            $data['message'],
            substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45),
        ]
    );
    return $ok === false ? 0 : db_last_id();
}

/** The project-type options offered on the contact form. */
function project_type_options(): array
{
    return [
        'Digital product'            => 'A web or mobile product',
        'Business system'            => 'A management or operations system',
        'AI / Data'                  => 'Analytics, dashboards or intelligent features',
        'IoT / Embedded'             => 'Connected devices and sensors',
        'Brand / Digital experience' => 'Identity, interface and communication',
        'ICT consultancy'            => 'Process, infrastructure and advisory',
        'Other'                      => 'Something not listed here',
    ];
}

function budget_options(): array
{
    return [
        'Under UGX 5M',
        'UGX 5M to 15M',
        'UGX 15M to 40M',
        'UGX 40M+',
        'Not decided yet',
    ];
}
