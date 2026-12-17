<?php
/**
 * Cinematic home banner.
 *
 * Three inline-SVG layers that the hero stacks with depth:
 *   cine_map()      Uganda, drawn from real coordinates, with the field
 *                   nodes a connected system reports from
 *   cine_devices()  laptop, phone and an ESP32 board showing the same
 *                   system from three sides
 *   cine_skyline()  the Kampala hills along the bottom edge
 *
 * Everything is vector, weighs a few KB and is coloured through CSS
 * custom properties, so there are no image requests and no stock art.
 */

declare(strict_types=1);

/** Project longitude/latitude onto the map canvas. */
function cine_xy(float $lon, float $lat): array
{
    $k = 72;
    return [round(($lon - 29.4) * $k + 20, 1), round((4.4 - $lat) * $k + 20, 1)];
}

function cine_poly(array $pts): string
{
    $out = [];
    foreach ($pts as $i => [$lon, $lat]) {
        [$x, $y] = cine_xy($lon, $lat);
        $out[] = ($i === 0 ? 'M' : 'L') . $x . ' ' . $y;
    }
    return implode(' ', $out) . ' Z';
}

/** Uganda with its lakes and the towns a field network reports from. */
function cine_map(): string
{
    $border = [
        [30.86, 3.49], [31.17, 3.79], [31.52, 3.67], [31.80, 3.83], [32.20, 3.60], [32.40, 3.75],
        [33.00, 3.89], [33.50, 3.75], [33.97, 4.22], [34.39, 3.90], [34.45, 3.60], [34.60, 3.10],
        [34.90, 2.50], [35.00, 1.90], [34.80, 1.25], [34.55, 1.10], [34.10, 0.60], [33.95, 0.10],
        [33.92, -1.00], [31.70, -1.00], [30.80, -1.00], [30.50, -1.07], [30.20, -1.20], [29.70, -1.30],
        [29.58, -1.38], [29.60, -0.90], [29.70, -0.60], [29.80, -0.20], [29.72, 0.10], [29.95, 0.50],
        [29.98, 0.85], [30.25, 1.20], [30.50, 1.50], [30.90, 1.85], [31.30, 2.15], [31.20, 2.30],
        [30.95, 2.40], [30.75, 2.45], [30.85, 2.90], [30.75, 3.05],
    ];
    $victoria = [
        [31.60, -1.00], [31.75, -0.60], [31.80, -0.25], [32.05, 0.00], [32.35, 0.05], [32.50, 0.15],
        [32.65, 0.25], [32.90, 0.20], [33.20, 0.42], [33.50, 0.25], [33.92, 0.05], [33.92, -1.00],
    ];
    $kyoga = [[32.45, 1.62], [32.80, 1.72], [33.15, 1.66], [33.40, 1.55], [33.10, 1.45], [32.70, 1.50]];
    $albert = [[30.55, 1.45], [30.90, 1.80], [31.25, 2.10], [31.35, 2.02], [31.00, 1.70], [30.70, 1.35]];

    $hub = [32.58, 0.32];
    $nodes = [
        ['Gulu', 32.30, 2.78, 'green'], ['Arua', 30.91, 3.02, 'green'], ['Lira', 32.90, 2.25, 'amber'],
        ['Soroti', 33.61, 1.71, 'green'], ['Mbale', 34.17, 1.08, 'amber'], ['Jinja', 33.20, 0.44, 'green'],
        ['Hoima', 31.35, 1.43, 'green'], ['Fort Portal', 30.27, 0.67, 'amber'], ['Masaka', 31.73, -0.33, 'green'],
        ['Mbarara', 30.65, -0.61, 'green'], ['Kabale', 29.99, -1.25, 'amber'],
    ];

    [$hx, $hy] = cine_xy(...$hub);
    $o  = '<svg class="cine-map" viewBox="0 0 450 460" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg">';
    $o .= '<defs><radialGradient id="cineHub"><stop offset="0" stop-color="currentColor" stop-opacity=".55"/><stop offset="1" stop-color="currentColor" stop-opacity="0"/></radialGradient></defs>';
    $o .= '<path class="cm-land" d="' . cine_poly($border) . '"/>';
    foreach ([$victoria, $kyoga, $albert] as $lake) {
        $o .= '<path class="cm-lake" d="' . cine_poly($lake) . '"/>';
    }
    [$vx, $vy] = cine_xy(32.9, -0.55);
    $o .= '<text class="cm-water" x="' . $vx . '" y="' . $vy . '">Lake Victoria</text>';

    // Links from the Kampala hub, each with a travelling pulse.
    foreach ($nodes as $i => [$name, $lon, $lat, $tone]) {
        [$x, $y] = cine_xy($lon, $lat);
        $mx = ($x + $hx) / 2 + ($y - $hy) * 0.12;
        $my = ($y + $hy) / 2 - ($x - $hx) * 0.12;
        $d = 'M' . $hx . ' ' . $hy . ' Q' . round($mx, 1) . ' ' . round($my, 1) . ' ' . $x . ' ' . $y;
        $o .= '<path class="cm-link" d="' . $d . '"/>';
        $o .= '<path class="cm-pulse cm-pulse--' . $tone . '" d="' . $d . '" pathLength="100" style="--d:' . ($i * 0.37) . 's"/>';
    }
    foreach ($nodes as $i => [$name, $lon, $lat, $tone]) {
        [$x, $y] = cine_xy($lon, $lat);
        $o .= '<circle class="cm-ring cm-ring--' . $tone . '" cx="' . $x . '" cy="' . $y . '" r="7" style="--d:' . ($i * 0.53) . 's"/>';
        $o .= '<circle class="cm-node cm-node--' . $tone . '" cx="' . $x . '" cy="' . $y . '" r="3"/>';
        if ($name === 'Arua') {
            $o .= '<text class="cm-name" x="' . ($x + 8) . '" y="' . ($y + 3.5) . '">' . esc($name) . '</text>';
        }
    }
    $o .= '<circle cx="' . $hx . '" cy="' . $hy . '" r="38" fill="url(#cineHub)" class="cm-hubglow"/>';
    $o .= '<circle class="cm-hub" cx="' . $hx . '" cy="' . $hy . '" r="5.5"/>';
    $o .= '<text class="cm-hubname" x="' . ($hx + 12) . '" y="' . ($hy + 3.5) . '">KAMPALA</text>';
    $o .= '</svg>';
    return $o;
}

/** Laptop, phone and ESP32: one system seen from three sides. */
function cine_devices(): string
{
    $o  = '<svg class="cine-dev" viewBox="0 0 760 600" role="img" aria-labelledby="cineDevT" xmlns="http://www.w3.org/2000/svg">';
    $o .= '<title id="cineDevT">An operations dashboard on a laptop, a mobile money payment on a phone and an ESP32 sensor board, all part of one connected system</title>';
    $o .= '<defs>'
        . '<linearGradient id="cdArea" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#E07A8C" stop-opacity=".42"/><stop offset="1" stop-color="#E07A8C" stop-opacity="0"/></linearGradient>'
        . '<linearGradient id="cdLid" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#2B2E33"/><stop offset="1" stop-color="#121316"/></linearGradient>'
        . '<linearGradient id="cdBase" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#3A3D42"/><stop offset="1" stop-color="#1B1D20"/></linearGradient>'
        . '<linearGradient id="cdGlare" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#fff" stop-opacity=".07"/><stop offset=".45" stop-color="#fff" stop-opacity="0"/></linearGradient>'
        . '<filter id="cdShadow" x="-20%" y="-20%" width="140%" height="150%"><feDropShadow dx="0" dy="24" stdDeviation="22" flood-color="#000" flood-opacity=".55"/></filter>'
        . '<filter id="cdGlow" x="-50%" y="-50%" width="200%" height="200%"><feGaussianBlur stdDeviation="4"/></filter>'
        . '</defs>';

    // ---------------- Laptop ----------------
    $o .= '<g class="cd-laptop" filter="url(#cdShadow)">';
    $o .= '<rect x="40" y="40" width="540" height="350" rx="16" fill="url(#cdLid)"/>';
    $o .= '<rect x="54" y="54" width="512" height="318" rx="6" class="cd-screen"/>';
    // title bar
    $o .= '<rect x="70" y="68" width="12" height="12" rx="3.5" class="cd-maroon"/>';
    $o .= '<text x="92" y="78.5" class="cd-t cd-t--title">Operations</text>';
    $o .= '<text x="152" y="78.5" class="cd-t cd-t--mut">· Kampala region</text>';
    $o .= '<circle cx="512" cy="74" r="3.5" class="cd-live"/><text x="550" y="78" class="cd-t cd-t--label" text-anchor="end">LIVE</text>';
    $o .= '<line x1="54" y1="92" x2="566" y2="92" class="cd-rule"/>';
    // sidebar
    $o .= '<rect x="54" y="92" width="56" height="280" class="cd-side"/>';
    foreach ([0, 1, 2, 3, 4] as $i) {
        $o .= '<rect x="72" y="' . (112 + $i * 30) . '" width="20" height="14" rx="4" class="' . ($i === 0 ? 'cd-maroon' : 'cd-ghost') . '"/>';
    }
    // KPI tiles
    $kpis = [['COLLECTED TODAY', 'UGX 42.6M', '+8.4%', 'green'], ['DEVICES ONLINE', '1,284', '+31', 'green'], ['NEEDS ATTENTION', '3', 'Route 4', 'maroon']];
    foreach ($kpis as $i => [$label, $val, $delta, $tone]) {
        $x = 126 + $i * 146;
        $o .= '<rect x="' . $x . '" y="106" width="132" height="70" rx="8" class="cd-tile"/>';
        $o .= '<text x="' . ($x + 12) . '" y="124" class="cd-t cd-t--label">' . $label . '</text>';
        $o .= '<text x="' . ($x + 12) . '" y="151" class="cd-t cd-t--fig">' . esc($val) . '</text>';
        $o .= '<text x="' . ($x + 12) . '" y="167" class="cd-t cd-t--' . $tone . '">' . esc($delta) . '</text>';
    }
    // chart
    $o .= '<text x="126" y="202" class="cd-t cd-t--label">COLLECTIONS · 12 WEEKS</text>';
    foreach ([0, 1, 2, 3] as $g) {
        $o .= '<line x1="126" y1="' . (220 + $g * 34) . '" x2="398" y2="' . (220 + $g * 34) . '" class="cd-grid"/>';
    }
    $vals = [30, 36, 33, 44, 40, 52, 48, 60, 57, 68, 64, 80];
    $pts = v_series($vals, 126, 222, 272, 118);
    $o .= '<polygon points="126,340 ' . $pts . ' 398,340" fill="url(#cdArea)"/>';
    $o .= '<polyline points="' . $pts . '" class="cd-line v-draw"/>';
    $last = explode(',', explode(' ', $pts)[11]);
    $o .= '<circle cx="' . $last[0] . '" cy="' . $last[1] . '" r="9" class="cd-maroon" opacity=".25" filter="url(#cdGlow)"/>';
    $o .= '<circle cx="' . $last[0] . '" cy="' . $last[1] . '" r="4" class="cd-maroon-hi"/>';
    // network list
    $o .= '<line x1="414" y1="190" x2="414" y2="356" class="cd-rule"/>';
    $o .= '<text x="428" y="202" class="cd-t cd-t--label">FIELD NETWORK</text>';
    $rows = [['Gulu · G-07', 92, 'green'], ['Mbale · M-12', 71, 'amber'], ['Jinja · J-03', 88, 'green'], ['Kabale · K-21', 46, 'amber']];
    foreach ($rows as $i => [$name, $pct, $tone]) {
        $y = 228 + $i * 34;
        $o .= '<circle cx="432" cy="' . ($y - 4) . '" r="3" class="cd-' . $tone . '"/>';
        $o .= '<text x="442" y="' . $y . '" class="cd-t cd-t--body">' . $name . '</text>';
        $o .= '<text x="550" y="' . $y . '" class="cd-t cd-t--num" text-anchor="end">' . $pct . '%</text>';
        $o .= '<rect x="428" y="' . ($y + 7) . '" width="122" height="3" rx="1.5" class="cd-track"/>';
        $o .= '<rect x="428" y="' . ($y + 7) . '" width="' . round(122 * $pct / 100) . '" height="3" rx="1.5" class="cd-' . $tone . '"/>';
    }
    $o .= '<rect x="54" y="54" width="512" height="318" rx="6" fill="url(#cdGlare)"/>';
    // base
    $o .= '<path d="M 4 392 H 616 L 596 414 Q 592 418 584 418 H 36 Q 28 418 24 414 Z" fill="url(#cdBase)"/>';
    $o .= '<rect x="270" y="392" width="80" height="6" rx="3" fill="#0E0F11" opacity=".6"/>';
    $o .= '</g>';

    // ---------------- Phone ----------------
    $o .= '<g class="cd-phone" filter="url(#cdShadow)">';
    $o .= '<rect x="566" y="178" width="172" height="346" rx="28" fill="#0B0C0E" stroke="#34373C" stroke-width="1.5"/>';
    $o .= '<rect x="575" y="187" width="154" height="328" rx="21" class="cd-pscreen"/>';
    $o .= '<rect x="628" y="195" width="48" height="12" rx="6" fill="#0B0C0E"/>';
    $o .= '<text x="590" y="232" class="cd-p cd-p--label">PAYMENTS</text>';
    $o .= '<text x="590" y="252" class="cd-p cd-p--title">Kira Court</text>';
    $o .= '<rect x="587" y="266" width="130" height="92" rx="12" class="cd-maroon-solid"/>';
    $o .= '<text x="600" y="288" class="cd-p cd-p--onlabel">RECEIVED</text>';
    $o .= '<text x="600" y="314" class="cd-p cd-p--onfig">UGX 450,000</text>';
    $o .= '<text x="600" y="334" class="cd-p cd-p--onmut">Mobile money · 2 min ago</text>';
    $o .= '<path d="M 690 282 l 5 5 l 9 -10" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/>';
    $items = [['Unit B-04', 'Paid', 'green'], ['Unit C-01', 'Part', 'amber'], ['Unit C-05', 'Due', 'maroon']];
    foreach ($items as $i => [$u, $st, $tone]) {
        $y = 384 + $i * 34;
        $o .= '<text x="590" y="' . $y . '" class="cd-p cd-p--body">' . $u . '</text>';
        $o .= '<rect x="668" y="' . ($y - 12) . '" width="44" height="17" rx="8.5" class="cd-pill cd-pill--' . $tone . '"/>';
        $o .= '<text x="690" y="' . ($y - 0.5) . '" class="cd-p cd-p--pill cd-p--' . $tone . '" text-anchor="middle">' . $st . '</text>';
        $o .= '<line x1="590" y1="' . ($y + 12) . '" x2="712" y2="' . ($y + 12) . '" class="cd-prule"/>';
    }
    $o .= '<rect x="622" y="500" width="60" height="4" rx="2" fill="#17150F" opacity=".25"/>';
    $o .= '</g>';

    // ---------------- ESP32 board + signal ----------------
    $o .= '<g class="cd-board" transform="rotate(-7 190 500)" filter="url(#cdShadow)">';
    $o .= '<rect x="96" y="444" width="196" height="112" rx="9" fill="#0F3B27" stroke="#1E5A3E"/>';
    $o .= '<rect x="104" y="452" width="66" height="96" rx="4" fill="#1A4A34"/>';
    // antenna meander
    $o .= '<path d="M 112 462 h 46 v 8 h -46 v 8 h 46 v 8 h -46" fill="none" stroke="#D3A936" stroke-width="2"/>';
    $o .= '<rect x="112" y="498" width="50" height="40" rx="3" fill="#C9CDD2"/>';
    $o .= '<text x="137" y="522" text-anchor="middle" class="cd-chiptext">ESP32</text>';
    $o .= '<rect x="196" y="476" width="38" height="38" rx="3" fill="#0B0C0E"/>';
    foreach (range(0, 7) as $i) {
        $o .= '<rect x="' . (182 + $i * 13) . '" y="448" width="6" height="9" rx="1" fill="#D3A936"/>';
        $o .= '<rect x="' . (182 + $i * 13) . '" y="543" width="6" height="9" rx="1" fill="#D3A936"/>';
    }
    $o .= '<path d="M 234 486 H 262 V 466 M 234 504 H 270 V 530 H 250" fill="none" stroke="rgba(255,255,255,.3)" stroke-width="1.3"/>';
    $o .= '<rect x="262" y="494" width="22" height="14" rx="3" fill="#C9CDD2"/>';
    $o .= '<circle cx="276" cy="462" r="4" class="cd-led"/>';
    $o .= '<circle cx="276" cy="462" r="9" class="cd-led" opacity=".35" filter="url(#cdGlow)"/>';
    $o .= '</g>';
    // radio waves from the antenna toward the laptop
    foreach ([0, 1, 2] as $i) {
        $r = 16 + $i * 12;
        $o .= '<path class="cd-wave" style="--d:' . ($i * 0.35) . 's" d="M ' . (128 - $r * 0.7) . ' ' . (446 - $r * 0.7) . ' A ' . $r . ' ' . $r . ' 0 0 1 ' . (128 + $r * 0.7) . ' ' . (446 - $r * 0.7) . '"/>';
    }

    // ---------------- Floating sensor reading ----------------
    $o .= '<g class="cd-tag" filter="url(#cdShadow)">';
    $o .= '<rect x="320" y="462" width="196" height="88" rx="14" class="cd-tagbg"/>';
    $o .= '<circle cx="342" cy="486" r="4" class="cd-green"/>';
    $o .= '<text x="354" y="490" class="cd-t cd-t--body">Node G-07 · Gulu</text>';
    $o .= '<text x="500" y="490" class="cd-t cd-t--label" text-anchor="end">15 MIN</text>';
    $o .= '<text x="336" y="528" class="cd-t cd-t--figlg">41%</text>';
    $o .= '<text x="336" y="542" class="cd-t cd-t--mut">soil moisture</text>';
    $o .= '<polyline points="' . v_series([52, 50, 47, 49, 45, 44, 42, 43, 41], 410, 508, 92, 30) . '" class="cd-spark"/>';
    $o .= '</g>';

    $o .= '</svg>';
    return $o;
}

/** Kampala's hills along the bottom of the banner. */
function cine_skyline(): string
{
    $o  = '<svg class="cine-sky" viewBox="0 40 1440 200" preserveAspectRatio="xMidYMax meet" aria-hidden="true" focusable="false" xmlns="http://www.w3.org/2000/svg">';
    // Far ridge
    $o .= '<path class="cs-far" d="M0 150 C 90 120 170 112 260 128 S 420 96 520 112 S 700 86 800 104 S 980 92 1080 110 S 1260 88 1340 104 L 1440 98 V 240 H 0 Z"/>';
    // Near hills (Kampala is built on them)
    $near = 'M0 186 C 70 160 150 150 230 164 C 300 176 340 150 420 142 C 500 134 560 158 640 160 C 720 162 770 132 860 128 C 950 124 1000 156 1080 160 C 1160 164 1210 140 1290 136 C 1360 132 1400 150 1440 156 V 240 H 0 Z';
    $o .= '<path class="cs-near" d="' . $near . '"/>';

    // Buildings: [x, width, height, baseY]
    $blocks = [
        [380, 26, 44, 148], [410, 18, 30, 146], [432, 34, 62, 144], [470, 22, 38, 142], [496, 30, 54, 141],
        [530, 16, 28, 143], [552, 24, 40, 147], [800, 22, 34, 133], [826, 30, 70, 131], [860, 20, 46, 129],
        [884, 36, 88, 129], [924, 18, 40, 130], [946, 28, 58, 132], [978, 20, 32, 138], [1240, 24, 36, 142],
        [1268, 20, 26, 140],
    ];
    foreach ($blocks as $i => [$x, $w, $h, $base]) {
        $o .= '<rect class="cs-bld" x="' . $x . '" y="' . ($base - $h) . '" width="' . $w . '" height="' . ($h + 8) . '"/>';
        // A few lit windows per block
        for ($r = 0; $r < intdiv($h, 14); $r++) {
            for ($c = 0; $c < intdiv($w, 9); $c++) {
                if ((($i * 7 + $r * 3 + $c * 5) % 5) === 0) {
                    $o .= '<rect class="cs-win" style="--d:' . (($i + $r + $c) % 6) . 's" x="' . ($x + 4 + $c * 9) . '" y="' . ($base - $h + 6 + $r * 14) . '" width="3.5" height="5"/>';
                }
            }
        }
    }
    // Old Kampala hill: dome and minaret
    $o .= '<path class="cs-bld" d="M 640 160 V 140 H 652 A 26 26 0 0 1 704 140 H 716 V 160 Z"/>';
    $o .= '<rect class="cs-bld" x="722" y="84" width="7" height="78"/>';
    $o .= '<path class="cs-bld" d="M 720 86 L 725.5 70 L 731 86 Z"/>';
    $o .= '<rect class="cs-win" x="724" y="96" width="3" height="4"/>';
    // Telecom mast with an aviation light
    $o .= '<path class="cs-mast" d="M 1110 160 L 1121 58 L 1132 160 M 1113 140 L 1129 120 M 1129 140 L 1113 120 M 1115 110 L 1127 92 M 1127 110 L 1115 92"/>';
    $o .= '<circle class="cs-beacon" cx="1121" cy="56" r="3"/>';
    // Ridge line catching the light
    $o .= '<path class="cs-ridge" d="M0 186 C 70 160 150 150 230 164 C 300 176 340 150 420 142 C 500 134 560 158 640 160 C 720 162 770 132 860 128 C 950 124 1000 156 1080 160 C 1160 164 1210 140 1290 136 C 1360 132 1400 150 1440 156"/>';
    $o .= '</svg>';
    return $o;
}
