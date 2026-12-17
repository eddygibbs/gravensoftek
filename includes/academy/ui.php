<?php
/**
 * Academy UI components shared by the public pages, the learner portal
 * and the instructor studio: The Path, route strips, progress rings,
 * the activity heatmap, avatars, video embeds and security headers.
 */

declare(strict_types=1);

// ---------------------------------------------------------------------
// Security headers
// ---------------------------------------------------------------------

function csp_nonce(): string
{
    static $nonce = null;
    return $nonce ??= base64_encode(random_bytes(16));
}

/**
 * Strict headers for Academy pages. Scripts load only from this origin
 * (plus one nonce'd inline theme script); frames only from the video
 * providers we embed. Live studios open on external meeting links, so no
 * camera or microphone access is ever granted to a frame.
 */
function academy_send_headers(bool $private = true): void
{
    if (headers_sent()) {
        return;
    }
    $nonce = csp_nonce();
    header("Content-Security-Policy: default-src 'self'; script-src 'self' 'nonce-{$nonce}'; style-src 'self' 'unsafe-inline'; "
        . "img-src 'self' data: https://i.ytimg.com https://i.vimeocdn.com; font-src 'self'; connect-src 'self'; media-src 'self'; "
        . "frame-src https://www.youtube-nocookie.com https://player.vimeo.com; "
        . "frame-ancestors 'self'; base-uri 'self'; form-action 'self'; object-src 'none'");
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('X-Frame-Options: SAMEORIGIN');
    header('Permissions-Policy: camera=(), microphone=(), display-capture=(), geolocation=()');
    if (is_https()) {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
    if ($private) {
        header('Cache-Control: private, no-store');
        header('X-Robots-Tag: noindex, nofollow');
    }
}

// ---------------------------------------------------------------------
// Small pieces
// ---------------------------------------------------------------------

function avatar(array $person, string $class = 'avatar'): string
{
    $name = (string) ($person['name'] ?? '');
    if (!empty($person['avatar_path'])) {
        return '<img class="' . esc($class) . '" src="' . esc($person['avatar_path']) . '" alt="" width="40" height="40">';
    }
    $hue = crc32($name) % 3;
    return '<span class="' . esc($class) . ' ' . esc($class) . '--' . ['m', 'g', 'a'][$hue] . '" aria-hidden="true">' . esc(initials($name)) . '</span>';
}

/** Animated progress ring. */
function progress_ring(int $pct, int $size = 56, string $label = ''): string
{
    $pct = max(0, min(100, $pct));
    $r = 15.915;
    return '<span class="ring" style="--size:' . $size . 'px;--p:' . $pct . '" role="img" aria-label="' . esc($label !== '' ? $label : $pct . '% complete') . '">'
        . '<svg viewBox="0 0 36 36" aria-hidden="true"><circle class="ring__track" cx="18" cy="18" r="' . $r . '"/>'
        . '<circle class="ring__bar" cx="18" cy="18" r="' . $r . '" pathLength="100" stroke-dasharray="' . $pct . ' 100"/></svg>'
        . '<span class="ring__value">' . $pct . '<small>%</small></span></span>';
}

function status_chip(string $status): string
{
    $tones = [
        'active' => 'real', 'completed' => 'real', 'approved' => 'real', 'graded' => 'real', 'published' => 'real',
        'awaiting_confirmation' => 'progress', 'awaiting' => 'progress', 'submitted' => 'progress', 'review' => 'progress', 'pending' => 'progress',
        'pending_payment' => 'neutral', 'draft' => 'neutral', 'todo' => 'neutral',
        'rejected' => 'alert', 'expired' => 'alert', 'revise' => 'alert', 'cancelled' => 'alert', 'disabled' => 'alert',
    ];
    $labels = ENROLMENT_LABELS + [
        'approved' => 'Approved', 'awaiting' => 'Awaiting review', 'submitted' => 'Submitted', 'graded' => 'Graded',
        'revise' => 'Revise & resubmit', 'todo' => 'Not started', 'review' => 'In review', 'draft' => 'Draft',
        'published' => 'Published', 'pending' => 'Pending', 'disabled' => 'Disabled', 'archived' => 'Archived',
    ];
    return '<span class="chip chip--' . ($tones[$status] ?? 'neutral') . '">' . esc($labels[$status] ?? ucfirst(str_replace('_', ' ', $status))) . '</span>';
}

/** "Tue 3 Dec · 18:30" */
function session_when(string $datetime): string
{
    return date('D j M · H:i', strtotime($datetime));
}

function relative_day(string $date): string
{
    $d = (int) floor((strtotime(substr($date, 0, 10)) - strtotime(today_sql())) / 86400);
    return match (true) {
        $d === 0  => 'today',
        $d === 1  => 'tomorrow',
        $d === -1 => 'yesterday',
        $d > 1 && $d < 7 => 'in ' . $d . ' days',
        $d < -1 && $d > -7 => abs($d) . ' days ago',
        default => date('j M Y', strtotime($date)),
    };
}

// ---------------------------------------------------------------------
// The Path — a metro line through the course
// ---------------------------------------------------------------------

/**
 * Render The Path.
 *
 * @param list<array> $path       from course_path()
 * @param ?array      $state      from learner_course_state(), null for a public preview
 * @param array       $opt        link: callable(item):?string, sessions: list (portal), here: 'lesson:12'
 */
function path_map(array $path, ?array $state, array $opt = []): string
{
    $link = $opt['link'] ?? null;
    $sessionsByModule = [];
    foreach ($opt['sessions'] ?? [] as $s) {
        $sessionsByModule[(int) ($s['module_id'] ?? 0)][] = $s;
    }
    $here = $opt['here'] ?? null;
    $total = count($path);

    $html = '<ol class="path' . ($state === null ? ' path--preview' : '') . '">';
    foreach ($path as $mi => $p) {
        $m = $p['module'];
        $items = $p['items'];
        $doneCount = 0;
        if ($state !== null) {
            foreach ($items as $it) {
                $doneCount += path_item_done($it, $state) ? 1 : 0;
            }
        }
        $complete = $state !== null && $items && $doneCount === count($items);
        $html .= '<li class="path__station' . ($complete ? ' is-done' : '') . '">';
        $html .= '<div class="path__head"><span class="path__marker" aria-hidden="true">' . ($mi + 1) . '</span>'
            . '<div><span class="path__eyebrow">Module ' . ($mi + 1) . ' of ' . $total
            . ($state !== null ? ' · ' . $doneCount . '/' . count($items) . ' done' : ' · ' . plural(count($items), 'stop')) . '</span>'
            . '<h3 class="path__title">' . esc($m['title']) . '</h3>'
            . ($m['summary'] ? '<p class="path__summary">' . esc($m['summary']) . '</p>' : '') . '</div></div>';

        $html .= '<ol class="path__stops">';
        foreach ($items as $it) {
            $key = $it['type'] . ':' . $it['id'];
            $done = $state !== null && path_item_done($it, $state);
            $isHere = $here === $key;
            $classes = ['stop', 'stop--' . ($it['type'] === 'assignment' ? (!empty($it['is_capstone']) ? 'capstone' : 'task') : 'lesson')];
            if ($done) {
                $classes[] = 'is-done';
            }
            if ($isHere) {
                $classes[] = 'is-here';
            }
            $meta = $it['type'] === 'lesson'
                ? (int) $it['duration_minutes'] . ' min · ' . ['video' => 'Video', 'reading' => 'Reading', 'lab' => 'Lab'][$it['kind']] . (!empty($it['is_preview']) && $state === null ? ' · Free preview' : '')
                : (!empty($it['is_capstone']) ? 'Capstone project' : 'Assignment') . ' · ' . (int) $it['max_points'] . ' pts';
            if ($state !== null && $it['type'] === 'assignment') {
                $st = assignment_state($it, $state);
                if ($st !== 'todo') {
                    $meta .= ' · ' . ['submitted' => 'Submitted', 'revise' => 'Revise & resubmit', 'graded' => 'Graded ' . (int) ($state['submissions'][(int) $it['id']]['grade'] ?? 0)][$st];
                }
            }
            $href = $link ? $link($it) : null;
            $label = '<span class="stop__title">' . esc($it['title']) . '</span><span class="stop__meta">' . esc($meta) . '</span>';
            $html .= '<li class="' . implode(' ', $classes) . '"' . ($isHere ? ' aria-current="step"' : '') . '>'
                . '<span class="stop__dot" aria-hidden="true"></span>'
                . ($href ? '<a class="stop__body" href="' . esc($href) . '">' . $label . '</a>' : '<span class="stop__body">' . $label . '</span>')
                . ($isHere ? '<span class="stop__here">You are here</span>' : '')
                . ($done ? '<span class="sr-only"> (completed)</span>' : '')
                . '</li>';
        }
        foreach ($sessionsByModule[(int) $m['id']] ?? [] as $s) {
            $past = $s['starts_at'] < now_sql();
            $html .= '<li class="stop stop--live' . ($past ? ' is-past' : '') . '"><span class="stop__dot" aria-hidden="true"></span>'
                . '<a class="stop__body" href="session?id=' . (int) $s['id'] . '"><span class="stop__title">' . esc($s['title']) . '</span>'
                . '<span class="stop__meta">Live studio · ' . esc(session_when($s['starts_at'])) . '</span></a></li>';
        }
        $html .= '</ol></li>';
    }
    $html .= '</ol>';
    return $html;
}

/** A compact SVG route strip for catalogue cards: one stop per Path item. */
function route_strip(array $moduleSizes, string $class = 'route'): string
{
    $moduleSizes = array_values(array_filter(array_map('intval', $moduleSizes), static fn(int $n): bool => $n > 0));
    $stops = array_sum($moduleSizes);
    if ($stops === 0) {
        return '';
    }
    $w = 300;
    $step = ($w - 16) / max(1, $stops - 1);
    $svg = '<svg class="' . esc($class) . '" viewBox="0 0 ' . $w . ' 20" aria-hidden="true" focusable="false"><path d="M8 10H' . ($w - 8) . '" class="route__line"/>';
    $i = 0;
    foreach ($moduleSizes as $mi => $n) {
        for ($k = 0; $k < $n; $k++) {
            $x = round(8 + $i * $step, 1);
            $isStation = $k === 0;
            $isEnd = $i === $stops - 1;
            if ($isEnd) {
                $svg .= '<rect x="' . ($x - 5) . '" y="5" width="10" height="10" rx="2" class="route__end"/>';
            } elseif ($isStation) {
                $svg .= '<circle cx="' . $x . '" cy="10" r="5" class="route__station"/>';
            } else {
                $svg .= '<circle cx="' . $x . '" cy="10" r="2.2" class="route__stop"/>';
            }
            $i++;
        }
    }
    return $svg . '</svg>';
}

/** Path item counts per module for a set of courses, in one query. */
function route_sizes(array $courseIds): array
{
    $courseIds = array_values(array_unique(array_map('intval', $courseIds)));
    if (!$courseIds) {
        return [];
    }
    $rows = db_all(
        'SELECT m.course_id, m.id, m.position,
                (SELECT COUNT(*) FROM lessons l WHERE l.module_id = m.id) + (SELECT COUNT(*) FROM assignments a WHERE a.module_id = m.id) AS n
         FROM modules m WHERE m.course_id IN (' . in_list($courseIds) . ') ORDER BY m.course_id, m.position',
        $courseIds
    );
    $out = [];
    foreach ($rows as $r) {
        $out[(int) $r['course_id']][] = (int) $r['n'];
    }
    return $out;
}

// ---------------------------------------------------------------------
// Activity heatmap
// ---------------------------------------------------------------------

function heatmap_svg(array $counts, int $weeks = 20): string
{
    $cell = 12;
    $gap = 3;
    $start = academy_now()->modify('monday this week')->modify('-' . ($weeks - 1) . ' weeks');
    $w = $weeks * ($cell + $gap) + 26;
    $h = 7 * ($cell + $gap) + 18;
    $total = array_sum($counts);
    $days = count($counts);
    $svg = '<svg class="heatmap" viewBox="0 0 ' . $w . ' ' . $h . '" role="img" aria-label="' . esc($total . ' learning actions on ' . $days . ' days in the last ' . $weeks . ' weeks') . '">';
    $lastMonth = '';
    $today = today_sql();
    for ($wk = 0; $wk < $weeks; $wk++) {
        $monday = $start->modify('+' . $wk . ' weeks');
        $month = $monday->format('M');
        if ($month !== $lastMonth) {
            $svg .= '<text x="' . (26 + $wk * ($cell + $gap)) . '" y="10" class="heatmap__label">' . $month . '</text>';
            $lastMonth = $month;
        }
        for ($d = 0; $d < 7; $d++) {
            $day = $monday->modify('+' . $d . ' days')->format('Y-m-d');
            if ($day > $today) {
                continue;
            }
            $n = $counts[$day] ?? 0;
            $level = $n === 0 ? 0 : ($n === 1 ? 1 : ($n <= 3 ? 2 : ($n <= 5 ? 3 : 4)));
            $svg .= '<rect x="' . (26 + $wk * ($cell + $gap)) . '" y="' . (16 + $d * ($cell + $gap)) . '" width="' . $cell . '" height="' . $cell . '" rx="2.5" class="heatmap__c' . $level . '">'
                . '<title>' . date('D j M', strtotime($day)) . ': ' . ($n ? plural($n, 'action') : 'no activity') . '</title></rect>';
        }
    }
    foreach ([0 => 'Mon', 2 => 'Wed', 4 => 'Fri'] as $d => $label) {
        $svg .= '<text x="0" y="' . (26 + $d * ($cell + $gap)) . '" class="heatmap__label">' . $label . '</text>';
    }
    return $svg . '</svg>';
}

// ---------------------------------------------------------------------
// Video
// ---------------------------------------------------------------------

/** Validate a provider reference. Returns the clean id or null. */
function video_ref_clean(string $provider, string $ref): ?string
{
    $ref = trim($ref);
    if ($provider === 'youtube') {
        // Accept a full URL or the bare 11-character id.
        if (preg_match('~(?:youtu\.be/|v=|embed/|shorts/)([A-Za-z0-9_-]{11})~', $ref, $m)) {
            return $m[1];
        }
        return preg_match('/^[A-Za-z0-9_-]{11}$/', $ref) ? $ref : null;
    }
    if ($provider === 'vimeo') {
        if (preg_match('~vimeo\.com/(?:video/)?(\d{6,12})~', $ref, $m)) {
            return $m[1];
        }
        return preg_match('/^\d{6,12}$/', $ref) ? $ref : null;
    }
    return null;
}

function video_embed(array $lesson): string
{
    $provider = $lesson['video_provider'];
    $ref = (string) $lesson['video_ref'];
    $title = esc($lesson['title']);
    if ($provider === 'youtube' && ($id = video_ref_clean('youtube', $ref))) {
        return '<div class="player"><iframe src="https://www.youtube-nocookie.com/embed/' . $id . '?rel=0&amp;modestbranding=1" title="' . $title . '" loading="lazy" allow="accelerometer; encrypted-media; gyroscope; picture-in-picture; fullscreen" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe></div>';
    }
    if ($provider === 'vimeo' && ($id = video_ref_clean('vimeo', $ref))) {
        return '<div class="player"><iframe src="https://player.vimeo.com/video/' . $id . '?dnt=1" title="' . $title . '" loading="lazy" allow="fullscreen; picture-in-picture" allowfullscreen></iframe></div>';
    }
    if ($provider === 'upload' && storage_path($ref)) {
        return '<div class="player"><video controls preload="metadata" src="download.php?lesson_video=' . (int) $lesson['id'] . '"></video></div>';
    }
    return '';
}

// ---------------------------------------------------------------------
// Pagination
// ---------------------------------------------------------------------

function pager_html(array $pager, callable $url): string
{
    if ($pager['pages'] <= 1) {
        return '';
    }
    $html = '<nav class="pager" aria-label="Pagination">';
    if ($pager['page'] > 1) {
        $html .= '<a href="' . esc($url($pager['page'] - 1)) . '" rel="prev">Previous</a>';
    }
    $html .= '<span>Page ' . $pager['page'] . ' of ' . $pager['pages'] . '</span>';
    if ($pager['page'] < $pager['pages']) {
        $html .= '<a href="' . esc($url($pager['page'] + 1)) . '" rel="next">Next</a>';
    }
    return $html . '</nav>';
}

// ---------------------------------------------------------------------
// Course card (catalogue, instructor pages, portal "explore")
// ---------------------------------------------------------------------

function course_card(array $c, array $sizes, string $variant = '', string $base = ''): string
{
    $stops = array_sum($sizes);
    $price = match ($c['pricing_model']) {
        'free' => 'Free',
        'subscription' => ugx((int) $c['monthly_price_ugx']) . '<small>/month</small>',
        default => ugx((int) $c['price_ugx']),
    };
    $next = $c['next_start'] ?? null;
    $nextText = $next
        ? ($next <= today_sql() ? 'Running now · join this week' : 'Next intake ' . date('j M', strtotime($next)))
        : 'New intake soon';
    return '<article class="ccard' . ($variant ? ' ccard--' . esc($variant) : '') . '">'
        . '<a class="ccard__link" href="' . esc($base . 'course?slug=' . $c['slug']) . '">'
        . '<div class="ccard__cover">' . course_cover($c, 'cover') . '</div>'
        . '<div class="ccard__body">'
        . '<p class="ccard__kicker"><span class="accent-dot accent-dot--' . esc($c['accent'] ?? 'maroon') . '"></span>' . esc($c['category_name'] ?? 'Course') . '<span class="dot-sep">·</span>' . esc(level_label($c['level'])) . '</p>'
        . '<h3 class="ccard__title">' . esc($c['title']) . '</h3>'
        . '<p class="ccard__sub">' . esc(excerpt_text($c['subtitle'], $variant === 'lead' ? 200 : 120)) . '</p>'
        . '<div class="ccard__route">' . route_strip($sizes) . '<span>' . plural(count($sizes), 'module') . ' · ' . plural($stops, 'stop') . ' · ' . (int) $c['duration_weeks'] . ' weeks</span></div>'
        . '<div class="ccard__foot">'
        . '<span class="ccard__teacher">' . avatar(['name' => $c['instructor_name']], 'avatar avatar--sm') . esc($c['instructor_name']) . '</span>'
        . '<span class="ccard__next">' . esc($nextText) . '</span>'
        . '<span class="ccard__price">' . $price . '</span>'
        . '</div></div></a></article>';
}
