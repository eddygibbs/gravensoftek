<?php
/**
 * Catalogue: courses, categories, The Path (modules → lessons and
 * assignments), intakes and pricing.
 */

declare(strict_types=1);

const LEVELS = ['beginner' => 'Beginner', 'intermediate' => 'Intermediate', 'advanced' => 'Advanced'];
const UPCOMING_INTAKES = 2;      // auto-scheduled intakes kept ahead of today
const LATE_JOIN_DAYS = 7;        // an intake stays open this long after it starts

function course_categories(): array
{
    static $cache = null;
    return $cache ??= db_all('SELECT * FROM course_categories ORDER BY display_order, name');
}

/**
 * Published courses for the catalogue, with instructor, category, lesson
 * totals and the next open intake — one query, no N+1.
 *
 * @param array{q?:string,category?:string,level?:string,page?:int,per?:int,instructor?:int,featured?:bool} $f
 * @return array{items: list<array>, total: int, pager: array}
 */
function catalogue_courses(array $f = []): array
{
    $where = ['c.status = "published"'];
    $params = [];

    $q = trim((string) ($f['q'] ?? ''));
    if ($q !== '') {
        $like = '%' . addcslashes(mb_substr($q, 0, 80), '%_\\') . '%';
        $where[] = '(c.title LIKE ? OR c.subtitle LIKE ? OR c.summary LIKE ? OR c.tools LIKE ? OR l.name LIKE ?)';
        array_push($params, $like, $like, $like, $like, $like);
    }
    if (!empty($f['category'])) {
        $where[] = 'cat.slug = ?';
        $params[] = (string) $f['category'];
    }
    if (!empty($f['level']) && isset(LEVELS[$f['level']])) {
        $where[] = 'c.level = ?';
        $params[] = $f['level'];
    }
    if (!empty($f['instructor'])) {
        $where[] = 'c.instructor_id = ?';
        $params[] = (int) $f['instructor'];
    }
    if (!empty($f['featured'])) {
        $where[] = 'c.featured = 1';
    }
    $whereSql = implode(' AND ', $where);
    $from = 'FROM courses c
             JOIN learners l ON l.id = c.instructor_id
             LEFT JOIN course_categories cat ON cat.id = c.category_id';

    $total = (int) db_value("SELECT COUNT(*) {$from} WHERE {$whereSql}", $params, 0);
    $pager = academy_paginate($total, (int) ($f['per'] ?? 12), (int) ($f['page'] ?? 1));

    $openFrom = academy_now()->modify('-' . LATE_JOIN_DAYS . ' days')->format('Y-m-d');
    $items = db_all(
        "SELECT c.*, l.name AS instructor_name, l.headline AS instructor_headline,
                cat.name AS category_name, cat.slug AS category_slug, cat.accent,
                (SELECT COUNT(*) FROM lessons x WHERE x.course_id = c.id) AS lesson_count,
                (SELECT COUNT(*) FROM modules m WHERE m.course_id = c.id) AS module_count,
                (SELECT MIN(i.starts_on) FROM intakes i WHERE i.course_id = c.id AND i.status = 'scheduled' AND i.starts_on >= ?) AS next_start
         {$from} WHERE {$whereSql}
         ORDER BY c.featured DESC, c.display_order ASC, c.published_at DESC, c.id ASC
         LIMIT {$pager['per']} OFFSET {$pager['offset']}",
        array_merge([$openFrom], $params)
    );
    return ['items' => $items, 'total' => $total, 'pager' => $pager];
}

/** One course by slug. Unpublished courses only for preview callers. */
function course_by_slug(string $slug, bool $allowUnpublished = false): ?array
{
    if (preg_match('/^[a-z0-9-]{1,220}$/', $slug) !== 1) {
        return null;
    }
    $row = db_one(
        'SELECT c.*, l.name AS instructor_name, l.headline AS instructor_headline, l.bio AS instructor_bio,
                l.expertise AS instructor_expertise, l.avatar_path AS instructor_avatar,
                cat.name AS category_name, cat.slug AS category_slug, cat.accent
         FROM courses c JOIN learners l ON l.id = c.instructor_id
         LEFT JOIN course_categories cat ON cat.id = c.category_id
         WHERE c.slug = ? LIMIT 1',
        [$slug]
    );
    if (!$row || (!$allowUnpublished && $row['status'] !== 'published')) {
        return null;
    }
    return $row;
}

function course_by_id(int $id): ?array
{
    return db_one(
        'SELECT c.*, l.name AS instructor_name, cat.name AS category_name, cat.slug AS category_slug, cat.accent
         FROM courses c JOIN learners l ON l.id = c.instructor_id
         LEFT JOIN course_categories cat ON cat.id = c.category_id WHERE c.id = ? LIMIT 1',
        [$id]
    );
}

/**
 * The Path: modules in order, each with its lessons and assignments
 * interleaved by position. Three queries regardless of course size.
 *
 * @return list<array{module: array, items: list<array>}>
 */
function course_path(int $courseId): array
{
    $modules = db_all('SELECT * FROM modules WHERE course_id = ? ORDER BY position, id', [$courseId]);
    if (!$modules) {
        return [];
    }
    $lessons = db_all(
        'SELECT id, module_id, title, kind, video_provider, duration_minutes, is_preview, position
         FROM lessons WHERE course_id = ? ORDER BY position, id',
        [$courseId]
    );
    $assignments = db_all(
        'SELECT id, module_id, title, is_capstone, due_offset_days, max_points, position
         FROM assignments WHERE course_id = ? ORDER BY position, id',
        [$courseId]
    );
    $byModule = [];
    foreach ($lessons as $l) {
        $byModule[(int) $l['module_id']][] = ['type' => 'lesson', 'sort' => (int) $l['position'] * 2] + $l;
    }
    foreach ($assignments as $a) {
        $byModule[(int) $a['module_id']][] = ['type' => 'assignment', 'sort' => (int) $a['position'] * 2 + 1] + $a;
    }
    $out = [];
    foreach ($modules as $m) {
        $items = $byModule[(int) $m['id']] ?? [];
        usort($items, static fn(array $a, array $b): int => $a['sort'] <=> $b['sort']);
        $out[] = ['module' => $m, 'items' => $items];
    }
    return $out;
}

/** Flat ordered list of Path items (used for prev/next and "Up next"). */
function course_path_flat(array $path): array
{
    $flat = [];
    foreach ($path as $p) {
        foreach ($p['items'] as $item) {
            $flat[] = $item + ['module_title' => $p['module']['title']];
        }
    }
    return $flat;
}

function course_totals(int $courseId): array
{
    $row = db_one(
        'SELECT (SELECT COUNT(*) FROM lessons WHERE course_id = ?) AS lessons,
                (SELECT COALESCE(SUM(duration_minutes),0) FROM lessons WHERE course_id = ?) AS minutes,
                (SELECT COUNT(*) FROM assignments WHERE course_id = ?) AS assignments,
                (SELECT COUNT(*) FROM modules WHERE course_id = ?) AS modules',
        [$courseId, $courseId, $courseId, $courseId]
    ) ?? [];
    return array_map('intval', $row + ['lessons' => 0, 'minutes' => 0, 'assignments' => 0, 'modules' => 0]);
}

// ---------------------------------------------------------------------
// Intakes
// ---------------------------------------------------------------------

/** Seats already committed per intake: paid, completed, or held for confirmation. */
function intake_seats_taken(array $intakeIds): array
{
    $intakeIds = array_values(array_unique(array_map('intval', $intakeIds)));
    if (!$intakeIds) {
        return [];
    }
    $rows = db_all(
        'SELECT intake_id, COUNT(*) AS n FROM enrolments
         WHERE intake_id IN (' . in_list($intakeIds) . ") AND status IN ('active','completed','awaiting_confirmation')
         GROUP BY intake_id",
        $intakeIds
    );
    $out = array_fill_keys($intakeIds, 0);
    foreach ($rows as $r) {
        $out[(int) $r['intake_id']] = (int) $r['n'];
    }
    return $out;
}

/** Intakes a visitor can still join, soonest first, with seats left. */
function course_open_intakes(int $courseId, int $limit = 3): array
{
    $openFrom = academy_now()->modify('-' . LATE_JOIN_DAYS . ' days')->format('Y-m-d');
    $rows = db_all(
        "SELECT * FROM intakes WHERE course_id = ? AND status = 'scheduled' AND starts_on >= ?
         ORDER BY starts_on ASC LIMIT " . max(1, $limit),
        [$courseId, $openFrom]
    );
    $taken = intake_seats_taken(array_column($rows, 'id'));
    foreach ($rows as &$r) {
        $r['seats_taken'] = $taken[(int) $r['id']] ?? 0;
        $r['seats_left'] = max(0, (int) $r['seats'] - $r['seats_taken']);
        $r['state'] = intake_state($r);
    }
    return $rows;
}

/** upcoming | running | finished */
function intake_state(array $intake): string
{
    $today = today_sql();
    if ($intake['starts_on'] > $today) {
        return 'upcoming';
    }
    return $intake['ends_on'] >= $today ? 'running' : 'finished';
}

function intake_label(array $intake): string
{
    return date('j M Y', strtotime($intake['starts_on'])) . ' to ' . date('j M Y', strtotime($intake['ends_on']));
}

/** Week number (1-based) of the intake today, clamped to the course length. */
function intake_week(array $intake, int $durationWeeks): int
{
    $days = (int) floor((strtotime(today_sql()) - strtotime($intake['starts_on'])) / 86400);
    return max(0, min($durationWeeks, intdiv($days, 7) + 1));
}

/**
 * Create an intake and its live studio sessions from the course template.
 * Returns the intake id (existing id if one already starts that day).
 */
function intake_create(array $course, string $startsOn, bool $auto, ?int $seats = null): int
{
    $start = new DateTimeImmutable($startsOn);
    $weeks = max(1, (int) $course['duration_weeks']);
    $ends = $start->modify('+' . ($weeks * 7 - 3) . ' days')->format('Y-m-d');
    $name = $start->format('F Y') . ' intake';

    $existing = db_value('SELECT id FROM intakes WHERE course_id = ? AND starts_on = ?', [$course['id'], $start->format('Y-m-d')]);
    if ($existing) {
        return (int) $existing;
    }
    db_run(
        'INSERT INTO intakes (course_id, name, starts_on, ends_on, seats, is_auto) VALUES (?, ?, ?, ?, ?, ?)',
        [$course['id'], $name, $start->format('Y-m-d'), $ends, $seats ?? (int) $course['default_seats'], $auto ? 1 : 0]
    );
    $intakeId = db_last_id();
    intake_materialise_sessions($course, $intakeId, $start);
    return $intakeId;
}

/** Turn the course's live_template into dated sessions for one intake. */
function intake_materialise_sessions(array $course, int $intakeId, DateTimeImmutable $start): void
{
    $template = json_decode((string) ($course['live_template'] ?? ''), true);
    if (!is_array($template)) {
        return;
    }
    $modules = db_all('SELECT id, position FROM modules WHERE course_id = ? ORDER BY position', [$course['id']]);
    foreach ($template as $t) {
        if (!is_array($t) || empty($t['title'])) {
            continue;
        }
        $week = max(1, (int) ($t['week'] ?? 1));
        $day = min(7, max(1, (int) ($t['day'] ?? 2)));           // 1 = Monday
        $time = preg_match('/^\d{2}:\d{2}$/', (string) ($t['time'] ?? '')) ? $t['time'] : '18:30';
        $at = $start->modify('+' . (($week - 1) * 7 + ($day - 1)) . ' days')->format('Y-m-d') . ' ' . $time . ':00';
        $moduleId = null;
        if (isset($t['module']) && isset($modules[(int) $t['module'] - 1])) {
            $moduleId = (int) $modules[(int) $t['module'] - 1]['id'];
        }
        db_run(
            'INSERT INTO live_sessions (course_id, intake_id, module_id, title, description, starts_at, duration_minutes, provider)
             VALUES (?, ?, ?, ?, ?, ?, ?, "link")',
            [$course['id'], $intakeId, $moduleId, mb_substr((string) $t['title'], 0, 200), $t['description'] ?? null,
             $at, (int) ($t['minutes'] ?? 75)]
        );
    }
}

/**
 * Keep UPCOMING_INTAKES future intakes on every published course that
 * uses automatic scheduling, so intake dates never go stale. Cheap to
 * call: one query when nothing needs creating.
 */
function intakes_roll_forward(?int $courseId = null): int
{
    $today = today_sql();
    $params = [$today];
    $sql = "SELECT c.*, (SELECT COUNT(*) FROM intakes i WHERE i.course_id = c.id AND i.status = 'scheduled' AND i.starts_on > ?) AS upcoming,
                   (SELECT MAX(i.starts_on) FROM intakes i WHERE i.course_id = c.id) AS last_start
            FROM courses c WHERE c.status = 'published' AND c.auto_intakes = 1";
    if ($courseId) {
        $sql .= ' AND c.id = ?';
        $params[] = $courseId;
    }
    $created = 0;
    foreach (db_all($sql, $params) as $course) {
        $need = UPCOMING_INTAKES - (int) $course['upcoming'];
        $last = $course['last_start'] ? new DateTimeImmutable($course['last_start']) : null;
        $every = max(2, (int) $course['intake_every_weeks']);
        while ($need-- > 0) {
            $earliest = next_monday(academy_now()->modify('+7 days'));
            $next = $last ? $last->modify("+{$every} weeks") : $earliest;
            if ($next < $earliest) {
                $next = $earliest;
            }
            intake_create($course, $next->format('Y-m-d'), true);
            $last = $next;
            $created++;
        }
    }
    return $created;
}

/** The Monday on or after $from (date only). */
function next_monday(DateTimeImmutable $from): DateTimeImmutable
{
    $d = $from->setTime(0, 0);
    $dow = (int) $d->format('N');
    return $dow === 1 ? $d : $d->modify('+' . (8 - $dow) . ' days');
}

// ---------------------------------------------------------------------
// Pricing
// ---------------------------------------------------------------------

/**
 * Effective price for a course/intake pair.
 *
 * @return array{model:string, list:int, price:int, monthly:int, early_bird:bool, early_until:?string, instalments:int}
 */
function course_price(array $course, ?array $intake = null): array
{
    $list = (int) $course['price_ugx'];
    $price = $list;
    $early = false;
    $until = null;
    if ($course['pricing_model'] === 'one_off' && $intake && $course['early_bird_price_ugx'] !== null
        && (int) $course['early_bird_price_ugx'] > 0 && (int) $course['early_bird_price_ugx'] < $list) {
        $deadline = (new DateTimeImmutable($intake['starts_on']))->modify('-' . (int) $course['early_bird_days'] . ' days');
        if (today_sql() <= $deadline->format('Y-m-d')) {
            $price = (int) $course['early_bird_price_ugx'];
            $early = true;
            $until = $deadline->format('Y-m-d');
        }
    }
    return [
        'model'       => $course['pricing_model'],
        'list'        => $list,
        'price'       => $course['pricing_model'] === 'free' ? 0 : $price,
        'monthly'     => (int) $course['monthly_price_ugx'],
        'early_bird'  => $early,
        'early_until' => $until,
        'instalments' => max(1, (int) $course['instalments']),
    ];
}

/** Text for a price card headline. */
function price_headline(array $course, ?array $intake = null): string
{
    $p = course_price($course, $intake);
    return match ($p['model']) {
        'free'         => 'Free',
        'subscription' => ugx($p['monthly']) . ' / month',
        default        => ugx($p['price']),
    };
}

/**
 * Validate a coupon for a course and amount.
 *
 * @return array{coupon: ?array, discount: int, error: ?string}
 */
function coupon_check(string $code, array $course, int $amount): array
{
    $code = strtoupper(trim($code));
    if ($code === '') {
        return ['coupon' => null, 'discount' => 0, 'error' => null];
    }
    if (preg_match('/^[A-Z0-9-]{3,40}$/', $code) !== 1) {
        return ['coupon' => null, 'discount' => 0, 'error' => 'That code is not valid.'];
    }
    $c = db_one('SELECT * FROM coupons WHERE code = ? AND active = 1 LIMIT 1', [$code]);
    $today = today_sql();
    if (!$c
        || ($c['course_id'] !== null && (int) $c['course_id'] !== (int) $course['id'])
        || ($c['valid_from'] !== null && $c['valid_from'] > $today)
        || ($c['valid_until'] !== null && $c['valid_until'] < $today)
        || ($c['max_uses'] !== null && (int) $c['used_count'] >= (int) $c['max_uses'])) {
        return ['coupon' => null, 'discount' => 0, 'error' => 'That code is not valid for this course.'];
    }
    $discount = $c['kind'] === 'percent'
        ? (int) round($amount * min(100, (int) $c['value']) / 100)
        : min($amount, (int) $c['value']);
    return ['coupon' => $c, 'discount' => max(0, $discount), 'error' => null];
}

function level_label(string $level): string
{
    return LEVELS[$level] ?? ucfirst($level);
}
