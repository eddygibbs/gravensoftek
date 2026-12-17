<?php
/**
 * Product visuals.
 *
 * Rather than decorating the site with abstract "technology" graphics,
 * every visual here draws a plausible piece of the thing being described —
 * an operations screen, a data model, a device architecture, a type
 * specimen. They are inline SVG so they stay sharp, weigh nothing, respond
 * to the stylesheet's colour tokens and need no image requests.
 *
 * Usage:  echo visual('farm');
 * If a record has an uploaded image that takes precedence — see visual_or_image().
 */

declare(strict_types=1);

/**
 * Render a record's uploaded image if it has one, otherwise fall back to
 * the built-in product visual keyed on the record's `visual` column.
 */
function visual_or_image(?string $imagePath, string $visualKey, string $alt = '', bool $eager = false, string $fit = 'cover'): string
{
    if ($imagePath !== null && $imagePath !== '' && is_file(APP_ROOT . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $imagePath))) {
        return '<img src="' . esc($imagePath) . '" alt="' . esc($alt) . '" class="gt-visual__img"'
             . ($eager ? '' : ' loading="lazy" decoding="async"') . '>';
    }
    return $fit === 'cover' ? visual_cover($visualKey) : visual($visualKey);
}

/**
 * The same illustration, cropped to fill its container rather than
 * letterboxed inside it — how a real screenshot behaves in a card.
 * Detail pages use visual() directly so the whole composition is visible.
 */
function visual_cover(string $key): string
{
    return str_replace(
        '<svg class="gt-viz ',
        '<svg preserveAspectRatio="xMidYMid slice" class="gt-viz gt-viz--cover ',
        visual($key)
    );
}

/**
 * Return the inline SVG for a visual key. Unknown keys fall back to a
 * neutral interface composition so a page never renders an empty box.
 */
function visual(string $key): string
{
    $key = preg_replace('/[^a-z0-9_]/', '', strtolower($key));
    $fn = 'visual_' . $key;
    $svg = function_exists($fn) ? $fn() : visual_software();
    return v_stage($svg, visual_tone($key));
}

/**
 * Discipline colour for a visual: software = maroon, AI/data = green,
 * IoT = amber, brand and process = ink.
 */
function visual_tone(string $key): string
{
    return [
        'farm' => 'green', 'waste' => 'amber', 'property' => 'maroon', 'institution' => 'maroon',
        'dashboard' => 'green', 'security' => 'amber', 'software' => 'maroon', 'systems' => 'maroon',
        'ai' => 'green', 'iot' => 'amber', 'brand' => 'ink', 'transformation' => 'ink',
        'editorial' => 'ink', 'data' => 'green', 'uganda' => 'green', 'skyline' => 'maroon',
    ][$key] ?? 'maroon';
}

/**
 * Turn a flat composition into a staged one: a tone class on the svg,
 * a fine dot texture over the ground, and a soft shadow under every
 * window. IDs are unique per render so several visuals can share a page.
 */
function v_stage(string $svg, string $tone): string
{
    static $n = 0;
    $n++;
    $sh = 'vsh' . $n;
    $dt = 'vdt' . $n;
    $defs = '<defs>'
          . '<filter id="' . $sh . '" x="-10%" y="-10%" width="120%" height="130%">'
          . '<feDropShadow class="v-shadow" dx="0" dy="10" stdDeviation="12" flood-opacity="1"/></filter>'
          . '<pattern id="' . $dt . '" width="18" height="18" patternUnits="userSpaceOnUse">'
          . '<circle class="v-dots" cx="2" cy="2" r="1.1"/></pattern>'
          . '</defs>';
    $svg = preg_replace('/<svg class="gt-viz /', '<svg class="gt-viz vt-' . $tone . ' ', $svg, 1);
    $svg = preg_replace('#(</title>)#', '$1' . $defs, $svg, 1);
    // Texture sits directly on top of the ground rect.
    $svg = preg_replace(
        '#(<rect class="v-ground"[^>]*/>)#',
        '$1<rect x="0" y="0" width="100%" height="100%" fill="url(#' . $dt . ')"/>',
        $svg,
        1
    );
    $svg = str_replace(['<rect class="v-panel"', '<rect class="v-panel v-panel--float"'],
                       ['<rect filter="url(#' . $sh . ')" class="v-panel"', '<rect filter="url(#' . $sh . ')" class="v-panel v-panel--float"'], $svg);
    return $svg;
}

/** Open an SVG canvas with the shared grammar. */
function v_open(string $title, string $extraClass = ''): string
{
    return '<svg class="gt-viz ' . $extraClass . '" viewBox="0 0 720 480" role="img" aria-label="' . esc($title) . '" xmlns="http://www.w3.org/2000/svg">'
         . '<title>' . esc($title) . '</title>';
}

function v_close(): string
{
    return '</svg>';
}

/**
 * A generic application window: rounded panel, thin header strip with a
 * label. Everything else is drawn inside it.
 */
function v_window(float $x, float $y, float $w, float $h, string $label, string $right = ''): string
{
    $out  = '<rect class="v-panel" x="' . $x . '" y="' . $y . '" width="' . $w . '" height="' . $h . '" rx="10"/>';
    // Tinted title bar with rounded top corners only.
    $out .= '<path class="v-whead" d="M ' . $x . ' ' . ($y + 34) . ' V ' . ($y + 10) . ' Q ' . $x . ' ' . $y . ' ' . ($x + 10) . ' ' . $y
          . ' H ' . ($x + $w - 10) . ' Q ' . ($x + $w) . ' ' . $y . ' ' . ($x + $w) . ' ' . ($y + 10) . ' V ' . ($y + 34) . ' Z"/>';
    $out .= '<line class="v-rule" x1="' . $x . '" y1="' . ($y + 34) . '" x2="' . ($x + $w) . '" y2="' . ($y + 34) . '"/>';
    $out .= '<rect class="v-wmark" x="' . ($x + 16) . '" y="' . ($y + 12) . '" width="10" height="10" rx="3"/>';
    $out .= '<text class="v-title" x="' . ($x + 34) . '" y="' . ($y + 22) . '">' . esc($label) . '</text>';
    if ($right !== '') {
        $out .= '<text class="v-meta v-end" x="' . ($x + $w - 18) . '" y="' . ($y + 22) . '">' . esc($right) . '</text>';
    }
    return $out;
}

/** Horizontal bar used for fill levels and simple comparisons. */
function v_bar(float $x, float $y, float $w, float $pct, string $tone = 'green', float $h = 6): string
{
    $pct = max(0, min(100, $pct));
    return '<rect class="v-track" x="' . $x . '" y="' . $y . '" width="' . $w . '" height="' . $h . '" rx="' . ($h / 2) . '"/>'
         . '<rect class="v-fill v-' . $tone . '-fill" x="' . $x . '" y="' . $y . '" width="' . round($w * $pct / 100, 1) . '" height="' . $h . '" rx="' . ($h / 2) . '"/>';
}

/** Small status pill. */
function v_pill(float $x, float $y, string $text, string $tone = 'green'): string
{
    $w = max(46, mb_strlen($text) * 6.4 + 18);
    return '<rect class="v-pill v-pill--' . $tone . '" x="' . $x . '" y="' . $y . '" width="' . $w . '" height="18" rx="9"/>'
         . '<text class="v-pilltext v-pilltext--' . $tone . '" x="' . ($x + $w / 2) . '" y="' . ($y + 12.5) . '" text-anchor="middle">' . esc($text) . '</text>';
}

/** Build an SVG polyline point string from an array of values. */
function v_series(array $values, float $x, float $y, float $w, float $h): string
{
    $n = count($values);
    if ($n < 2) {
        return '';
    }
    $min = min($values);
    $max = max($values);
    $range = ($max - $min) ?: 1;
    $pts = [];
    foreach (array_values($values) as $i => $val) {
        $px = $x + ($w * $i / ($n - 1));
        $py = $y + $h - (($val - $min) / $range) * $h;
        $pts[] = round($px, 1) . ',' . round($py, 1);
    }
    return implode(' ', $pts);
}

// =====================================================================
//  PROJECT VISUALS
// =====================================================================

/** Farm Intelligence Platform — season timeline over plot records. */
function visual_farm(): string
{
    $o = v_open('Farm intelligence platform: a season timeline showing plantings, rainfall and yield per plot');
    $o .= '<rect class="v-ground" x="0" y="0" width="720" height="480" rx="14"/>';
    $o .= v_window(28, 34, 664, 412, 'Season overview', '2026 · Long rains');

    // --- Plot list ---------------------------------------------------
    $o .= '<text class="v-label" x="50" y="86">PLOTS</text>';
    $plots = [['Plot A · Maize', 92], ['Plot B · Beans', 64], ['Plot C · Coffee', 78], ['Plot D · Fallow', 12]];
    $y = 118;
    foreach ($plots as $i => [$name, $health]) {
        $tone = $health > 75 ? 'green' : ($health > 40 ? 'amber' : 'muted');
        if ($i === 0) {
            $o .= '<rect class="v-row-active" x="40" y="' . ($y - 18) . '" width="176" height="44" rx="7"/>';
        }
        $o .= '<text class="v-body" x="52" y="' . $y . '">' . esc($name) . '</text>';
        $o .= v_bar(52, $y + 10, 148, $health, $tone, 5);
        $y += 54;
    }
    $o .= '<line class="v-rule" x1="228" y1="52" x2="228" y2="428"/>';

    // --- Season timeline: task labels left, bars right ----------------
    $labelX = 250;
    $trackX = 372;
    $trackW = 296;

    $o .= '<text class="v-label" x="' . $labelX . '" y="86">SEASON TIMELINE</text>';

    $months = ['MAR', 'APR', 'MAY', 'JUN', 'JUL', 'AUG'];
    foreach ($months as $i => $m) {
        $x = $trackX + $i * ($trackW / 6);
        $o .= '<text class="v-tick" x="' . round($x, 1) . '" y="110">' . $m . '</text>';
        $o .= '<line class="v-grid" x1="' . round($x, 1) . '" y1="118" x2="' . round($x, 1) . '" y2="286"/>';
    }

    // [label, start month (0-6 scale), length in months, tone]
    $tasks = [
        ['Land preparation', 0.0, 1.7, 'muted'],
        ['Planting',         1.3, 1.4, 'green'],
        ['Top dressing',     2.6, 1.8, 'green'],
        ['Pest window',      3.4, 2.2, 'maroon'],
        ['Harvest',          4.6, 1.4, 'green'],
    ];
    $rowY = 136;
    foreach ($tasks as [$label, $startM, $lenM, $tone]) {
        $o .= '<text class="v-small" x="' . $labelX . '" y="' . ($rowY + 11) . '">' . esc($label) . '</text>';
        $bx = $trackX + $startM * ($trackW / 6);
        $bw = $lenM * ($trackW / 6);
        $o .= '<rect class="v-fill v-' . $tone . '-fill" x="' . round($bx, 1) . '" y="' . $rowY . '" width="' . round($bw, 1) . '" height="14" rx="4"/>';
        $rowY += 30;
    }

    // --- Rainfall ----------------------------------------------------
    $o .= '<line class="v-rule" x1="228" y1="306" x2="668" y2="306"/>';
    $o .= '<text class="v-label" x="' . $labelX . '" y="332">RAINFALL: MM PER WEEK</text>';
    $o .= '<text class="v-meta v-end" x="668" y="332">FORECAST WINDOW OPEN</text>';
    $rain = [22, 41, 58, 74, 63, 38, 47, 66, 81, 54, 29, 18];
    foreach ($rain as $i => $mm) {
        $h = $mm * 0.72;
        $o .= '<rect class="v-rain" x="' . ($labelX + $i * 35) . '" y="' . round(412 - $h, 1) . '" width="20" height="' . round($h, 1) . '" rx="3"/>';
    }
    $o .= '<line class="v-grid" x1="' . $labelX . '" y1="412" x2="668" y2="412"/>';
    $o .= v_close();
    return $o;
}

/** Smart Waste Network — collection priority list. */
function visual_waste(): string
{
    $o = v_open('Smart waste network: connected bins ordered by fill level with a suggested collection route');
    $o .= '<rect class="v-ground" x="0" y="0" width="720" height="480" rx="14"/>';
    $o .= v_window(36, 40, 404, 400, 'Collection priority', 'LIVE');
    $o .= '<circle class="v-live" cx="404" cy="58" r="4"/>';

    $bins = [
        ['Nakawa Market · B-118', 96, 'maroon', 'Collect today'],
        ['Kireka Stage · B-042', 88, 'maroon', 'Collect today'],
        ['Ntinda Rd · B-207', 71, 'amber', 'Schedule'],
        ['Bugolobi · B-311', 54, 'amber', 'Monitor'],
        ['Kabalagala · B-076', 33, 'green', 'Monitor'],
        ['Kansanga · B-190', 18, 'green', 'Monitor'],
    ];
    $y = 108;
    foreach ($bins as $i => [$name, $pct, $tone, $action]) {
        if ($i > 0) {
            $o .= '<line class="v-grid" x1="56" y1="' . ($y - 26) . '" x2="420" y2="' . ($y - 26) . '"/>';
        }
        $o .= '<text class="v-body" x="56" y="' . $y . '">' . esc($name) . '</text>';
        $o .= '<text class="v-num v-end v-' . $tone . '" x="420" y="' . $y . '">' . $pct . '%</text>';
        $o .= v_bar(56, $y + 12, 364, (float) $pct, $tone, 5);
        $o .= '<text class="v-small" x="56" y="' . ($y + 32) . '">' . esc($action) . '</text>';
        $y += 54;
    }

    // Route panel
    $o .= v_window(460, 40, 224, 400, 'Route');
    $o .= '<path class="v-route" d="M 500 120 L 560 152 L 534 214 L 606 246 L 552 312 L 620 366"/>';
    $pins = [[500, 120, 'maroon'], [560, 152, 'maroon'], [534, 214, 'amber'], [606, 246, 'amber'], [552, 312, 'green'], [620, 366, 'green']];
    foreach ($pins as $i => [$px, $py, $tone]) {
        $o .= '<circle class="v-dot v-' . $tone . '-fill" cx="' . $px . '" cy="' . $py . '" r="' . ($i < 2 ? 8 : 6) . '"/>';
    }
    $o .= '<text class="v-small" x="480" y="410">6 stops · 14.2 km</text>';
    $o .= v_close();
    return $o;
}

/** Property Operations Platform — rent ledger. */
function visual_property(): string
{
    $o = v_open('Property operations platform: an occupancy summary above a rent ledger with payment status');
    $o .= '<rect class="v-ground" x="0" y="0" width="720" height="480" rx="14"/>';
    $o .= v_window(40, 36, 640, 408, 'Kira Court · 24 units', 'MARCH 2026');

    // Summary figures
    $stats = [['Occupied', '21 / 24'], ['Collected', 'UGX 18.4M'], ['In arrears', '3 tenancies']];
    foreach ($stats as $i => [$label, $val]) {
        $x = 64 + $i * 200;
        $o .= '<text class="v-label" x="' . $x . '" y="' . 92 . '">' . esc(strtoupper($label)) . '</text>';
        $o .= '<text class="v-figure" x="' . $x . '" y="' . 124 . '">' . esc($val) . '</text>';
    }
    $o .= v_bar(64, 142, 592, 87.5, 'green', 6);
    $o .= '<line class="v-rule" x1="40" y1="172" x2="680" y2="172"/>';

    // Ledger table
    $cols = [['UNIT', 64], ['TENANCY', 150], ['DUE', 336], ['RECEIVED', 430], ['STATUS', 556]];
    foreach ($cols as [$label, $x]) {
        $o .= '<text class="v-label" x="' . $x . '" y="' . 196 . '">' . $label . '</text>';
    }
    $rows = [
        ['B-04', 'Active · 14 months', '1,200,000', '1,200,000', 'Paid', 'green'],
        ['B-07', 'Active · 3 months', '950,000', '950,000', 'Paid', 'green'],
        ['C-01', 'Active · 22 months', '1,450,000', '700,000', 'Part', 'amber'],
        ['C-05', 'Active · 8 months', '1,100,000', '0', 'Overdue', 'maroon'],
        ['D-02', 'Notice · ends Apr', '980,000', '980,000', 'Paid', 'green'],
    ];
    $y = 228;
    foreach ($rows as [$unit, $tenancy, $due, $recv, $status, $tone]) {
        $o .= '<text class="v-body" x="64" y="' . $y . '">' . $unit . '</text>';
        $o .= '<text class="v-small" x="150" y="' . $y . '">' . esc($tenancy) . '</text>';
        $o .= '<text class="v-num" x="336" y="' . $y . '">' . $due . '</text>';
        $o .= '<text class="v-num v-' . $tone . '" x="430" y="' . $y . '">' . $recv . '</text>';
        $o .= v_pill(556, $y - 13, $status, $tone);
        $o .= '<line class="v-grid" x1="64" y1="' . ($y + 18) . '" x2="656" y2="' . ($y + 18) . '"/>';
        $y += 44;
    }
    $o .= v_close();
    return $o;
}

/** Institution Management Suite — a student record across modules. */
function visual_institution(): string
{
    $o = v_open('Institution management suite: a single student record threading through admissions, results and the fee ledger');
    $o .= '<rect class="v-ground" x="0" y="0" width="720" height="480" rx="14"/>';
    $o .= v_window(40, 36, 640, 408, 'Student record', 'ADM/2026/0418');

    // Tabs
    $tabs = ['Profile', 'Academics', 'Fees', 'Attendance'];
    foreach ($tabs as $i => $tab) {
        $x = 64 + $i * 104;
        if ($i === 1) {
            $o .= '<rect class="v-tab-active" x="' . ($x - 12) . '" y="80" width="92" height="28" rx="6"/>';
        }
        $o .= '<text class="' . ($i === 1 ? 'v-body' : 'v-small') . '" x="' . $x . '" y="99">' . $tab . '</text>';
    }
    $o .= '<line class="v-rule" x1="40" y1="126" x2="680" y2="126"/>';

    // Identity block
    $o .= '<rect class="v-avatar" x="64" y="150" width="64" height="72" rx="6"/>';
    $o .= '<text class="v-figure" x="146" y="176">S3 · Sciences</text>';
    $o .= '<text class="v-small" x="146" y="198">Enrolled 2024 · Boarding · House: Nile</text>';
    $o .= v_pill(146, 208, 'Active', 'green');
    $o .= v_pill(200, 208, 'Fees cleared', 'green');

    $o .= '<line class="v-grid" x1="64" y1="248" x2="656" y2="248"/>';
    $o .= '<text class="v-label" x="64" y="274">TERM RESULTS</text>';

    $subjects = [['Mathematics', 82], ['Physics', 74], ['Chemistry', 68], ['Biology', 79], ['English', 71]];
    $y = 302;
    foreach ($subjects as [$name, $score]) {
        $tone = $score >= 75 ? 'green' : ($score >= 60 ? 'amber' : 'maroon');
        $o .= '<text class="v-body" x="64" y="' . $y . '">' . $name . '</text>';
        $o .= v_bar(210, $y - 9, 340, (float) $score, $tone, 8);
        $o .= '<text class="v-num v-end" x="600" y="' . $y . '">' . $score . '</text>';
        $o .= '<text class="v-small v-end" x="656" y="' . $y . '">' . ($score >= 75 ? 'D1' : ($score >= 60 ? 'C3' : 'P7')) . '</text>';
        $y += 30;
    }
    $o .= v_close();
    return $o;
}

/** Intelligent Business Dashboard — figures with comparisons. */
function visual_dashboard(): string
{
    $o = v_open('Intelligent business dashboard: headline measures with comparisons, a trend line and an attention list');
    $o .= '<rect class="v-ground" x="0" y="0" width="720" height="480" rx="14"/>';
    $o .= v_window(36, 36, 648, 408, 'Operations', 'WEEK 11 vs WEEK 10');

    $kpis = [
        ['REVENUE', 'UGX 42.6M', '+8.4%', 'green'],
        ['ORDERS', '1,284', '+3.1%', 'green'],
        ['FULFILMENT', '91.2%', '−2.6%', 'maroon'],
    ];
    foreach ($kpis as $i => [$label, $val, $delta, $tone]) {
        $x = 60 + $i * 208;
        $o .= '<text class="v-label" x="' . $x . '" y="92">' . $label . '</text>';
        $o .= '<text class="v-figure-lg" x="' . $x . '" y="128">' . esc($val) . '</text>';
        $o .= '<text class="v-num v-' . $tone . '" x="' . $x . '" y="150">' . esc($delta) . ' vs last week</text>';
        if ($i < 2) {
            $o .= '<line class="v-grid" x1="' . ($x + 176) . '" y1="76" x2="' . ($x + 176) . '" y2="158"/>';
        }
    }
    $o .= '<line class="v-rule" x1="36" y1="176" x2="684" y2="176"/>';

    // Trend chart
    $cur  = [38, 41, 39, 46, 44, 52, 49, 57, 55, 61, 58, 66];
    $prev = [35, 37, 38, 40, 42, 43, 45, 46, 48, 47, 50, 52];
    $o .= '<text class="v-label" x="60" y="204">TWELVE-WEEK TREND</text>';
    foreach ([0, 1, 2, 3] as $g) {
        $gy = 224 + $g * 34;
        $o .= '<line class="v-grid" x1="60" y1="' . $gy . '" x2="440" y2="' . $gy . '"/>';
    }
    $o .= '<polyline class="v-line-prev" points="' . v_series($prev, 60, 224, 380, 102) . '"/>';
    $o .= '<polyline class="v-line-cur" points="' . v_series($cur, 60, 224, 380, 102) . '"/>';
    $o .= '<circle class="v-dot v-maroon-fill" cx="440" cy="' . (224) . '" r="5"/>';
    $o .= '<text class="v-small" x="60" y="356">This period</text>';
    $o .= '<text class="v-small" x="150" y="356">Same period last year</text>';

    // Attention list
    $o .= '<line class="v-grid" x1="470" y1="192" x2="470" y2="368"/>';
    $o .= '<text class="v-label" x="496" y="204">NEEDS ATTENTION</text>';
    $alerts = [
        ['Fulfilment below target', 'maroon'],
        ['Warehouse B stock falling', 'amber'],
        ['3 invoices past 60 days', 'amber'],
    ];
    $y = 232;
    foreach ($alerts as [$text, $tone]) {
        $o .= '<rect class="v-fill v-' . $tone . '-fill" x="496" y="' . ($y - 9) . '" width="3" height="24" rx="1.5"/>';
        $o .= '<text class="v-body" x="510" y="' . $y . '">' . esc($text) . '</text>';
        $y += 44;
    }
    $o .= '<text class="v-small" x="496" y="368">Flagged by anomaly check</text>';
    $o .= v_close();
    return $o;
}

/** Connected Security Prototype — event timeline. */
function visual_security(): string
{
    $o = v_open('Connected security prototype: a sensor status column beside a chronological alert timeline');
    $o .= '<rect class="v-ground" x="0" y="0" width="720" height="480" rx="14"/>';
    $o .= v_window(36, 40, 232, 400, 'Sensors');
    $sensors = [['Main door', 'Armed', 'green'], ['Rear door', 'Armed', 'green'], ['Corridor PIR', 'Triggered', 'maroon'], ['Store PIR', 'Armed', 'green'], ['Mains power', 'On battery', 'amber'], ['Gateway', 'Online', 'green']];
    $y = 108;
    foreach ($sensors as [$name, $state, $tone]) {
        $o .= '<circle class="v-dot v-' . $tone . '-fill" cx="60" cy="' . ($y - 5) . '" r="4"/>';
        $o .= '<text class="v-body" x="76" y="' . $y . '">' . esc($name) . '</text>';
        $o .= '<text class="v-small v-end" x="248" y="' . $y . '">' . esc($state) . '</text>';
        $o .= '<line class="v-grid" x1="60" y1="' . ($y + 18) . '" x2="248" y2="' . ($y + 18) . '"/>';
        $y += 52;
    }

    $o .= v_window(288, 40, 396, 400, 'Event timeline', 'TONIGHT');
    $o .= '<line class="v-timeline" x1="330" y1="96" x2="330" y2="410"/>';
    $events = [
        ['02:14', 'Corridor motion detected', 'Alert escalated to on-call', 'maroon'],
        ['02:13', 'Mains power lost', 'Switched to battery', 'amber'],
        ['23:40', 'System armed', 'By supervisor account', 'green'],
        ['19:02', 'Rear door closed', 'Sensor returned to armed', 'green'],
    ];
    $y = 118;
    foreach ($events as [$time, $title, $detail, $tone]) {
        $o .= '<circle class="v-dot v-' . $tone . '-fill" cx="330" cy="' . ($y - 5) . '" r="6"/>';
        $o .= '<text class="v-num" x="352" y="' . ($y - 8) . '">' . $time . '</text>';
        $o .= '<text class="v-body" x="352" y="' . ($y + 10) . '">' . esc($title) . '</text>';
        $o .= '<text class="v-small" x="352" y="' . ($y + 28) . '">' . esc($detail) . '</text>';
        $y += 76;
    }
    $o .= v_close();
    return $o;
}

// =====================================================================
//  SERVICE / EDITORIAL VISUALS
// =====================================================================

/** Digital products — a product screen with a companion mobile view. */
function visual_software(): string
{
    $o = v_open('Digital products: a web application screen alongside the same product on a phone');
    $o .= '<rect class="v-ground" x="0" y="0" width="720" height="480" rx="14"/>';
    $o .= v_window(32, 52, 470, 376, 'Product', 'DESKTOP');
    $o .= '<rect class="v-sidebar" x="32" y="86" width="112" height="342"/>';
    foreach ([0, 1, 2, 3, 4] as $i) {
        $iy = 112 + $i * 34;
        if ($i === 1) {
            $o .= '<rect class="v-row-active" x="44" y="' . ($iy - 13) . '" width="88" height="24" rx="5"/>';
        }
        $o .= '<rect class="v-ghost" x="54" y="' . ($iy - 5) . '" width="' . (44 + ($i * 7) % 30) . '" height="7" rx="3.5"/>';
    }
    $o .= '<text class="v-figure" x="168" y="126">Overview</text>';
    foreach ([0, 1, 2] as $i) {
        $x = 168 + $i * 110;
        $o .= '<rect class="v-card" x="' . $x . '" y="144" width="94" height="62" rx="7"/>';
        $o .= '<rect class="v-ghost" x="' . ($x + 12) . '" y="158" width="40" height="6" rx="3"/>';
        $o .= '<text class="v-figure" x="' . ($x + 12) . '" y="192">' . [ '248', '92%', '17'][$i] . '</text>';
    }
    $o .= '<polyline class="v-line-cur" points="' . v_series([20, 28, 24, 36, 33, 44, 41, 52, 58], 168, 232, 300, 90) . '"/>';
    foreach ([0, 1, 2] as $i) {
        $ry = 358 + $i * 26;
        $o .= '<rect class="v-ghost" x="168" y="' . $ry . '" width="' . (150 - $i * 26) . '" height="7" rx="3.5"/>';
        $o .= '<rect class="v-ghost v-ghost--faint" x="360" y="' . $ry . '" width="' . (96 + $i * 12) . '" height="7" rx="3.5"/>';
    }

    // Phone
    $o .= '<rect class="v-phone" x="528" y="96" width="150" height="300" rx="20"/>';
    $o .= '<rect class="v-phone-screen" x="538" y="118" width="130" height="266" rx="12"/>';
    $o .= '<text class="v-label" x="554" y="144">THIS WEEK</text>';
    $o .= '<text class="v-figure-md" x="554" y="178">UGX 42.6M</text>';
    $o .= '<text class="v-num v-green" x="554" y="198">+8.4%</text>';
    $o .= '<polyline class="v-line-cur" points="' . v_series([12, 18, 15, 24, 22, 31, 36], 554, 218, 98, 56) . '"/>';
    foreach ([0, 1, 2] as $i) {
        $ry = 300 + $i * 30;
        $o .= '<rect class="v-card" x="554" y="' . ($ry - 14) . '" width="98" height="24" rx="6"/>';
        $o .= '<rect class="v-ghost" x="564" y="' . ($ry - 5) . '" width="' . (54 - $i * 10) . '" height="6" rx="3"/>';
    }
    $o .= v_close();
    return $o;
}

/** Software development — a relational data model. */
function visual_systems(): string
{
    $o = v_open('Software development: a relational data model showing tables, keys and the relationships between them');
    $o .= '<rect class="v-ground" x="0" y="0" width="720" height="480" rx="14"/>';

    $tables = [
        ['properties', 60, 60, ['id', 'name', 'location']],
        ['units', 60, 244, ['id', 'property_id', 'rent']],
        ['tenancies', 296, 152, ['id', 'unit_id', 'tenant_id', 'start_date']],
        ['payments', 528, 60, ['id', 'tenancy_id', 'amount', 'paid_at']],
        ['maintenance', 528, 268, ['id', 'unit_id', 'status']],
    ];
    // Relationships drawn first so they sit behind the tables.
    $o .= '<path class="v-rel" d="M 196 122 C 250 122 244 214 296 214"/>';
    $o .= '<path class="v-rel" d="M 196 300 C 250 300 244 232 296 232"/>';
    $o .= '<path class="v-rel v-rel--key" d="M 452 200 C 500 200 490 122 528 122"/>';
    $o .= '<path class="v-rel" d="M 196 320 C 400 400 440 330 528 330"/>';

    foreach ($tables as [$name, $x, $y, $fields]) {
        $h = 44 + count($fields) * 26;
        $o .= '<rect class="v-panel" x="' . $x . '" y="' . $y . '" width="136" height="' . $h . '" rx="8"/>';
        $o .= '<rect class="v-thead" x="' . $x . '" y="' . $y . '" width="136" height="32" rx="8"/>';
        $o .= '<text class="v-title" x="' . ($x + 14) . '" y="' . ($y + 21) . '">' . $name . '</text>';
        foreach ($fields as $i => $f) {
            $fy = $y + 54 + $i * 26;
            $isKey = $i === 0 || str_ends_with($f, '_id');
            $o .= '<text class="' . ($isKey ? 'v-body' : 'v-small') . '" x="' . ($x + 14) . '" y="' . $fy . '">' . $f . '</text>';
            if ($isKey) {
                $o .= '<circle class="v-dot v-maroon-fill" cx="' . ($x + 124) . '" cy="' . ($fy - 4) . '" r="3"/>';
            }
        }
    }
    $o .= '<text class="v-label" x="60" y="440">ONE PROPERTY → MANY UNITS → ONE ACTIVE TENANCY → MANY PAYMENTS</text>';
    $o .= v_close();
    return $o;
}

/** AI & data — a pipeline feeding a chart with one flagged anomaly. */
function visual_ai(): string
{
    $o = v_open('AI and data: raw operational sources consolidated into a modelled series where one anomaly is flagged for attention');
    $o .= '<rect class="v-ground" x="0" y="0" width="720" height="480" rx="14"/>';

    // Sources
    $o .= '<text class="v-label" x="48" y="76">SOURCES</text>';
    $sources = ['Sales database', 'Stock exports', 'Field reports', 'Payment gateway'];
    foreach ($sources as $i => $s) {
        $y = 104 + $i * 62;
        $o .= '<rect class="v-card" x="48" y="' . $y . '" width="150" height="42" rx="7"/>';
        $o .= '<text class="v-small" x="64" y="' . ($y + 26) . '">' . $s . '</text>';
        $o .= '<path class="v-rel" d="M 198 ' . ($y + 21) . ' C 232 ' . ($y + 21) . ' 232 232 262 232"/>';
    }

    // Pipeline node
    $o .= '<rect class="v-panel" x="262" y="196" width="120" height="72" rx="8"/>';
    $o .= '<text class="v-title" x="282" y="228">Consolidate</text>';
    $o .= '<text class="v-small" x="282" y="248">clean · join · model</text>';
    $o .= '<path class="v-rel v-rel--key" d="M 382 232 L 434 232"/>';

    // Output chart
    $o .= v_window(434, 96, 240, 288, 'Modelled series', 'DAILY');
    $vals = [30, 34, 31, 38, 36, 42, 39, 45, 43, 22, 47, 50];
    $pts = v_series($vals, 458, 160, 192, 150);
    $o .= '<polyline class="v-line-cur" points="' . $pts . '"/>';
    $parts = explode(' ', $pts);
    [$ax, $ay] = explode(',', $parts[9]);
    $o .= '<circle class="v-anomaly" cx="' . $ax . '" cy="' . $ay . '" r="9"/>';
    $o .= '<circle class="v-dot v-maroon-fill" cx="' . $ax . '" cy="' . $ay . '" r="4.5"/>';
    $o .= '<text class="v-small v-maroon" x="458" y="342">1 value outside expected range</text>';
    $o .= '<text class="v-small" x="458" y="362">Flagged 14 March · unreviewed</text>';
    $o .= '<text class="v-label" x="48" y="420">DATA THAT ALREADY EXISTS, READ PROPERLY</text>';
    $o .= v_close();
    return $o;
}

/** IoT — device to gateway to service to screen. */
function visual_iot(): string
{
    $o = v_open('IoT and smart technology: the path a reading travels from sensor and microcontroller through a gateway and ingestion service to an operations screen');
    $o .= '<rect class="v-ground" x="0" y="0" width="720" height="480" rx="14"/>';

    // Board
    $o .= '<rect class="v-board" x="48" y="150" width="164" height="128" rx="8"/>';
    $o .= '<rect class="v-chip" x="86" y="188" width="56" height="44" rx="4"/>';
    foreach (range(0, 6) as $i) {
        $o .= '<rect class="v-pin" x="' . (60 + $i * 22) . '" y="160" width="12" height="5" rx="2"/>';
        $o .= '<rect class="v-pin" x="' . (60 + $i * 22) . '" y="264" width="12" height="5" rx="2"/>';
    }
    $o .= '<path class="v-trace" d="M 142 200 H 176 V 246 H 96"/>';
    $o .= '<path class="v-trace" d="M 86 200 H 62 V 172"/>';
    $o .= '<circle class="v-dot v-green-fill" cx="192" cy="168" r="4"/>';
    $o .= '<text class="v-small" x="48" y="304">Sensor + microcontroller</text>';
    $o .= '<text class="v-label" x="48" y="322">READS EVERY 15 MIN</text>';

    // Flow
    $stages = [['Gateway', 252], ['Ingestion', 400]];
    foreach ($stages as [$label, $x]) {
        $o .= '<rect class="v-card" x="' . $x . '" y="184" width="112" height="60" rx="8"/>';
        $o .= '<text class="v-body" x="' . ($x + 16) . '" y="' . 220 . '">' . $label . '</text>';
    }
    $o .= '<path class="v-rel v-rel--key" d="M 212 214 L 252 214"/>';
    $o .= '<path class="v-rel v-rel--key" d="M 364 214 L 400 214"/>';
    $o .= '<path class="v-rel v-rel--key" d="M 512 214 L 548 214"/>';
    $o .= '<text class="v-small" x="256" y="266">buffers offline</text>';
    $o .= '<text class="v-small" x="404" y="266">validates · stores</text>';

    // Screen
    $o .= '<rect class="v-panel" x="548" y="120" width="128" height="188" rx="8"/>';
    $o .= '<line class="v-rule" x1="548" y1="150" x2="676" y2="150"/>';
    $o .= '<text class="v-title" x="562" y="140">Operations</text>';
    $readings = [[ 'B-118', 96, 'maroon'], ['B-042', 71, 'amber'], ['B-207', 33, 'green']];
    $y = 176;
    foreach ($readings as [$id, $pct, $tone]) {
        $o .= '<text class="v-small" x="562" y="' . $y . '">' . $id . '</text>';
        $o .= '<text class="v-num v-end v-' . $tone . '" x="662" y="' . $y . '">' . $pct . '%</text>';
        $o .= v_bar(562, $y + 8, 100, (float) $pct, $tone, 5);
        $y += 42;
    }
    $o .= '<text class="v-small" x="562" y="296">Last sync 4 min ago</text>';
    $o .= '<text class="v-label" x="252" y="360">A READING IS ONLY USEFUL WHEN SOMEONE CAN ACT ON IT</text>';
    $o .= v_close();
    return $o;
}

/** Branding — a type specimen and colour system. */
function visual_brand(): string
{
    $o = v_open('Branding and digital experience: a type specimen, colour system and layout grid held together as one identity');
    $o .= '<rect class="v-ground" x="0" y="0" width="720" height="480" rx="14"/>';
    $o .= '<rect class="v-panel" x="40" y="40" width="640" height="400" rx="10"/>';

    $o .= '<text class="v-specimen" x="68" y="146">Aa</text>';
    $o .= '<text class="v-label" x="220" y="88">TYPEFACE</text>';
    $o .= '<text class="v-figure" x="220" y="118">Plus Jakarta Sans</text>';
    $o .= '<text class="v-small" x="220" y="140">Regular · Medium · Semibold · Bold</text>';
    $o .= '<text class="v-specimen-sm" x="220" y="176">ABCDEFGHIJKLM 0123456789</text>';
    $o .= '<line class="v-grid" x1="68" y1="204" x2="652" y2="204"/>';

    $o .= '<text class="v-label" x="68" y="236">COLOUR</text>';
    $swatches = [['#7A1728', 'Maroon', 'v-sw-maroon'], ['#147045', 'Green', 'v-sw-green'], ['#16181A', 'Ink', 'v-sw-ink'], ['#F6F4F1', 'Paper', 'v-sw-paper']];
    foreach ($swatches as $i => [$hex, $name, $cls]) {
        $x = 68 + $i * 108;
        $o .= '<rect class="' . $cls . '" x="' . $x . '" y="252" width="88" height="72" rx="6"/>';
        $o .= '<text class="v-small" x="' . $x . '" y="344">' . $name . '</text>';
        $o .= '<text class="v-tick" x="' . $x . '" y="360">' . $hex . '</text>';
    }

    $o .= '<line class="v-grid" x1="516" y1="236" x2="516" y2="392"/>';
    $o .= '<text class="v-label" x="544" y="236">LAYOUT</text>';
    foreach ([0, 1, 2, 3] as $i) {
        $o .= '<rect class="v-ghost v-ghost--faint" x="' . (544 + $i * 28) . '" y="252" width="18" height="140" rx="3"/>';
    }
    $o .= '<rect class="v-sw-maroon" x="544" y="252" width="74" height="42" rx="4"/>';
    $o .= '<rect class="v-ghost" x="544" y="308" width="102" height="8" rx="4"/>';
    $o .= '<rect class="v-ghost" x="544" y="324" width="74" height="8" rx="4"/>';
    $o .= '<text class="v-label" x="68" y="404">ONE SYSTEM ACROSS PRODUCT, DOCUMENT AND CAMPAIGN</text>';
    $o .= v_close();
    return $o;
}

/** Digital transformation — a process before and after redesign. */
function visual_transformation(): string
{
    $o = v_open('ICT and digital transformation: a process mapped as it runs today and again after redundant steps are removed');
    $o .= '<rect class="v-ground" x="0" y="0" width="720" height="480" rx="14"/>';

    $o .= '<text class="v-label" x="48" y="80">PROCESS TODAY</text>';
    $before = ['Request', 'Paper form', 'Re-key entry', 'Approval', 'Second entry', 'Filing'];
    foreach ($before as $i => $step) {
        $x = 48 + $i * 108;
        $drop = in_array($i, [2, 4], true);
        $o .= '<rect class="v-card' . ($drop ? ' v-card--drop' : '') . '" x="' . $x . '" y="102" width="90" height="56" rx="7"/>';
        $o .= '<text class="v-small' . ($drop ? ' v-maroon' : '') . '" x="' . ($x + 14) . '" y="' . 134 . '">' . $step . '</text>';
        if ($i < count($before) - 1) {
            $o .= '<path class="v-rel" d="M ' . ($x + 90) . ' 130 L ' . ($x + 108) . ' 130"/>';
        }
    }
    $o .= '<text class="v-small v-maroon" x="48" y="190">Two steps re-enter data that already exists</text>';

    $o .= '<line class="v-grid" x1="48" y1="220" x2="672" y2="220"/>';
    $o .= '<text class="v-label" x="48" y="256">PROCESS REDESIGNED</text>';
    $after = ['Request', 'Digital form', 'Approval', 'Record'];
    foreach ($after as $i => $step) {
        $x = 48 + $i * 150;
        $o .= '<rect class="v-card v-card--keep" x="' . $x . '" y="278" width="120" height="60" rx="7"/>';
        $o .= '<text class="v-body" x="' . ($x + 16) . '" y="' . 314 . '">' . $step . '</text>';
        if ($i < count($after) - 1) {
            $o .= '<path class="v-rel v-rel--key" d="M ' . ($x + 120) . ' 308 L ' . ($x + 150) . ' 308"/>';
        }
    }
    $o .= '<text class="v-small v-green" x="48" y="374">Same outcome, four steps, one record of truth</text>';
    $o .= '<line class="v-grid" x1="48" y1="400" x2="672" y2="400"/>';
    $o .= '<text class="v-label" x="48" y="428">MAP THE PROCESS BEFORE BUILDING THE SYSTEM</text>';
    $o .= v_close();
    return $o;
}

/** Neutral editorial visual for articles without a specific subject. */
function visual_editorial(): string
{
    $o = v_open('Editorial article artwork');
    $o .= '<rect class="v-ground" x="0" y="0" width="720" height="480" rx="14"/>';
    $o .= '<rect class="v-panel" x="88" y="70" width="544" height="340" rx="10"/>';
    $o .= '<rect class="v-sw-maroon" x="128" y="112" width="86" height="10" rx="5"/>';
    foreach ([0, 1, 2, 3, 4, 5] as $i) {
        $w = [420, 380, 440, 330, 400, 260][$i];
        $o .= '<rect class="v-ghost' . ($i > 2 ? ' v-ghost--faint' : '') . '" x="128" y="' . (156 + $i * 32) . '" width="' . $w . '" height="12" rx="6"/>';
    }
    $o .= '<rect class="v-sw-green" x="128" y="356" width="48" height="8" rx="4"/>';
    $o .= v_close();
    return $o;
}

/** Data — a distribution with a highlighted band. */
function visual_data(): string
{
    $o = v_open('Data article artwork: a distribution with the significant band highlighted');
    $o .= '<rect class="v-ground" x="0" y="0" width="720" height="480" rx="14"/>';
    $o .= v_window(60, 60, 600, 360, 'Weekly distribution');
    $vals = [12, 19, 26, 38, 52, 71, 88, 96, 84, 66, 47, 33, 24, 16, 11];
    foreach ($vals as $i => $v) {
        $h = $v * 2.4;
        $tone = ($i >= 6 && $i <= 8) ? 'v-maroon-fill' : 'v-neutral-fill';
        $o .= '<rect class="v-fill ' . $tone . '" x="' . (92 + $i * 37) . '" y="' . (388 - $h) . '" width="26" height="' . $h . '" rx="4"/>';
    }
    $o .= '<line class="v-rule" x1="92" y1="388" x2="644" y2="388"/>';
    $o .= '<text class="v-label" x="92" y="120">WHERE THE VOLUME ACTUALLY SITS</text>';
    $o .= v_close();
    return $o;
}

// =====================================================================
//  HERO
// =====================================================================

/**
 * The homepage hero composition: the kind of screen Gravensoft builds —
 * an operations view — with a connected device panel layered over it.
 */
function visual_hero(): string
{
    $o = '<svg class="gt-viz gt-viz--hero" viewBox="0 0 760 620" role="img" aria-label="A Gravensoft operations screen showing live figures and a trend, with a connected-device panel layered over it" xmlns="http://www.w3.org/2000/svg">';
    $o .= '<title>An operations screen with a connected-device panel</title>';

    // Main application window
    $o .= '<rect class="v-panel v-panel--raised" x="0" y="40" width="620" height="470" rx="14"/>';
    $o .= '<line class="v-rule" x1="0" y1="82" x2="620" y2="82"/>';
    $o .= '<text class="v-title" x="28" y="66">Operations</text>';
    $o .= '<circle class="v-live" cx="560" cy="62" r="4"/>';
    $o .= '<text class="v-meta v-end" x="592" y="66">LIVE</text>';

    // Figures
    $kpis = [['ACTIVE UNITS', '1,284', '+3.1%', 'green'], ['COLLECTED', 'UGX 42.6M', '+8.4%', 'green'], ['ATTENTION', '3', 'flagged', 'maroon']];
    foreach ($kpis as $i => [$label, $val, $delta, $tone]) {
        $x = 28 + $i * 196;
        $o .= '<text class="v-label" x="' . $x . '" y="130">' . $label . '</text>';
        $o .= '<text class="v-figure-lg" x="' . $x . '" y="168">' . esc($val) . '</text>';
        $o .= '<text class="v-num v-' . $tone . '" x="' . $x . '" y="190">' . esc($delta) . '</text>';
    }
    $o .= '<line class="v-grid" x1="28" y1="214" x2="592" y2="214"/>';

    // Chart
    $cur  = [30, 36, 33, 44, 40, 52, 48, 60, 57, 68, 64, 78];
    $prev = [26, 29, 31, 33, 36, 38, 39, 42, 44, 46, 47, 50];
    foreach ([0, 1, 2, 3] as $g) {
        $o .= '<line class="v-grid" x1="28" y1="' . (256 + $g * 44) . '" x2="380" y2="' . (256 + $g * 44) . '"/>';
    }
    $o .= '<polyline class="v-line-prev" points="' . v_series($prev, 28, 256, 352, 132) . '"/>';
    $o .= '<polyline class="v-line-cur v-draw" points="' . v_series($cur, 28, 256, 352, 132) . '"/>';

    // Attention list
    $o .= '<line class="v-grid" x1="410" y1="236" x2="410" y2="408"/>';
    $o .= '<text class="v-label" x="438" y="250">NEEDS ATTENTION</text>';
    $rows = [['Route 4 above threshold', 'maroon'], ['Sensor B-042 silent 6 hrs', 'amber'], ['3 invoices past 60 days', 'amber']];
    $y = 282;
    foreach ($rows as [$text, $tone]) {
        $o .= '<rect class="v-fill v-' . $tone . '-fill" x="438" y="' . ($y - 10) . '" width="3" height="26" rx="1.5"/>';
        $o .= '<text class="v-body" x="452" y="' . $y . '">' . esc($text) . '</text>';
        $y += 44;
    }

    // Table strip
    $o .= '<line class="v-grid" x1="28" y1="428" x2="592" y2="428"/>';
    foreach ([0, 1] as $i) {
        $ry = 456 + $i * 30;
        $o .= '<rect class="v-ghost" x="28" y="' . $ry . '" width="' . (150 - $i * 30) . '" height="8" rx="4"/>';
        $o .= '<rect class="v-ghost v-ghost--faint" x="220" y="' . $ry . '" width="' . (180 + $i * 24) . '" height="8" rx="4"/>';
        $o .= '<rect class="v-ghost v-ghost--faint" x="470" y="' . $ry . '" width="60" height="8" rx="4"/>';
    }

    // Layered device panel
    $o .= '<g class="v-float">';
    $o .= '<rect class="v-panel v-panel--float" x="440" y="380" width="300" height="200" rx="12"/>';
    $o .= '<line class="v-rule" x1="440" y1="418" x2="740" y2="418"/>';
    $o .= '<text class="v-title" x="464" y="404">Field devices</text>';
    $o .= '<text class="v-meta v-end" x="716" y="404">18 ONLINE</text>';
    $devices = [['Bin B-118 · Nakawa', 96, 'maroon'], ['Bin B-042 · Kireka', 71, 'amber'], ['Bin B-207 · Ntinda', 33, 'green']];
    $y = 448;
    foreach ($devices as [$name, $pct, $tone]) {
        $o .= '<circle class="v-dot v-' . $tone . '-fill" cx="470" cy="' . ($y - 5) . '" r="4"/>';
        $o .= '<text class="v-body" x="486" y="' . $y . '">' . esc($name) . '</text>';
        $o .= '<text class="v-num v-end v-' . $tone . '" x="716" y="' . $y . '">' . $pct . '%</text>';
        $o .= v_bar(486, $y + 9, 230, (float) $pct, $tone, 4);
        $y += 42;
    }
    $o .= '</g>';

    $o .= '</svg>';
    return $o;
}
