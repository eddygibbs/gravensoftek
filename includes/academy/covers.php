<?php
/**
 * Generated course covers.
 *
 * Each cover is a technical line drawing of what the course actually
 * builds — a layered web stack, a network, a board with sensors — on a
 * washed panel in the category accent. Nothing is a stock image, and a
 * course can override it with an uploaded cover_image.
 */

declare(strict_types=1);

const COVER_ACCENTS = [
    'maroon' => ['#7A1728', '#FBF2F3', '#E9C9CE'],
    'green'  => ['#147045', '#EEF6F1', '#C6E2D2'],
    'amber'  => ['#9A630B', '#FBF5EA', '#EED9B4'],
    'ink'    => ['#16181A', '#EFEBE6', '#D6CFC6'],
];

const COVER_MOTIFS = [
    'stack' => 'Layered web stack', 'neural' => 'Neural network', 'prompt' => 'Retrieval and chat',
    'spark' => 'Annotated document', 'circuit' => 'Microcontroller and sensors', 'arm' => 'Robot arm',
    'components' => 'Component tree', 'phone' => 'Mobile app with sync', 'grid' => 'Abstract grid',
];

/** The cover as an <img> (uploaded) or inline SVG (generated). */
function course_cover(array $course, string $class = 'cover'): string
{
    if (!empty($course['cover_image'])) {
        // Root-absolute so the same cover works on public pages and inside learn/.
        $src = preg_match('#^(https?:)?//#', (string) $course['cover_image']) ? (string) $course['cover_image'] : session_cookie_path() . ltrim((string) $course['cover_image'], '/');
        return '<img class="' . esc($class) . '" src="' . esc($src) . '" alt="" loading="lazy" decoding="async">';
    }
    return course_cover_svg($course, $class);
}

function course_cover_svg(array $course, string $class = 'cover'): string
{
    [$ink, $wash, $soft] = COVER_ACCENTS[$course['accent'] ?? 'maroon'] ?? COVER_ACCENTS['maroon'];
    $motif = (string) ($course['cover_motif'] ?? 'grid');
    $seed = crc32((string) ($course['slug'] ?? $course['id'] ?? 'x'));
    $code = strtoupper(substr(preg_replace('/[^a-z]/', '', (string) ($course['category_slug'] ?? 'gsa')) ?: 'GSA', 0, 3));
    $num = str_pad((string) (($seed % 89) + 10), 2, '0', STR_PAD_LEFT);

    $fn = 'cover_motif_' . (function_exists('cover_motif_' . $motif) ? $motif : 'grid');
    $art = $fn($ink, $soft, $seed);

    // Dot grid backdrop — engineering paper, very faint.
    $dots = '';
    for ($y = 18; $y < 300; $y += 22) {
        for ($x = 18; $x < 480; $x += 22) {
            $dots .= '<circle cx="' . $x . '" cy="' . $y . '" r="1"/>';
        }
    }

    return '<svg class="' . esc($class) . '" viewBox="0 0 480 300" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false" preserveAspectRatio="xMidYMid slice">'
        . '<rect width="480" height="300" fill="' . $wash . '"/>'
        . '<g fill="' . $soft . '" opacity=".9">' . $dots . '</g>'
        . '<g fill="none" stroke-linecap="round" stroke-linejoin="round">' . $art . '</g>'
        . '<g font-family="Space Grotesk, Inter, sans-serif" font-size="11" letter-spacing="1.4" fill="' . $ink . '">'
        . '<text x="22" y="278" opacity=".75">GSA · ' . esc($code) . ' · ' . $num . '</text>'
        . '<text x="458" y="278" text-anchor="end" opacity=".55">' . esc(strtoupper(level_label((string) ($course['level'] ?? 'beginner')))) . '</text>'
        . '</g></svg>';
}

function cover_motif_grid(string $ink, string $soft, int $seed): string
{
    $out = '';
    for ($i = 0; $i < 5; $i++) {
        $x = 90 + $i * 62;
        $h = 50 + (($seed >> ($i * 3)) % 110);
        $out .= '<rect x="' . $x . '" y="' . (230 - $h) . '" width="34" height="' . $h . '" rx="4" stroke="' . $ink . '" stroke-width="2"' . ($i === 3 ? ' fill="' . $ink . '"' : '') . '/>';
    }
    return $out;
}

function cover_motif_stack(string $ink, string $soft, int $seed): string
{
    $layers = [['Interface', 62], ['Application · PHP', 118], ['Data · MySQL', 174]];
    $out = '';
    foreach ($layers as $i => [$label, $y]) {
        $out .= '<path d="M70 ' . ($y + 18) . ' L190 ' . $y . ' L310 ' . ($y + 18) . ' L190 ' . ($y + 36) . ' Z" stroke="' . $ink . '" stroke-width="2" fill="' . ($i === 1 ? $ink : '#fff') . '" fill-opacity="' . ($i === 1 ? '.92' : '.85') . '"/>';
        $out .= '<path d="M314 ' . ($y + 18) . 'h14" stroke="' . $ink . '" stroke-width="1.5" opacity=".5"/>';
        $out .= '<text x="334" y="' . ($y + 22) . '" font-family="Inter, sans-serif" font-size="12" font-weight="600" fill="' . $ink . '" stroke="none">' . $label . '</text>';
    }
    $out .= '<path d="M190 98v20M190 154v20" stroke="' . $ink . '" stroke-width="2"/>';
    return $out;
}

function cover_motif_neural(string $ink, string $soft, int $seed): string
{
    $cols = [[110, [70, 125, 180, 235]], [200, [55, 105, 155, 205, 255]], [290, [90, 150, 210]], [370, [150]]];
    $edges = '';
    $nodes = '';
    $hot = $seed % 4;
    for ($c = 0; $c < count($cols) - 1; $c++) {
        [$x1, $ys1] = $cols[$c];
        [$x2, $ys2] = $cols[$c + 1];
        foreach ($ys1 as $a => $y1) {
            foreach ($ys2 as $b => $y2) {
                $isHot = ($a === min($hot, count($ys1) - 1) && $b === min(($hot + $c) % count($ys2), count($ys2) - 1));
                $edges .= '<path d="M' . $x1 . ' ' . $y1 . ' L' . $x2 . ' ' . $y2 . '" stroke="' . $ink . '" stroke-width="' . ($isHot ? 2.5 : 1) . '" opacity="' . ($isHot ? 1 : .25) . '"/>';
            }
        }
    }
    foreach ($cols as $c => [$x, $ys]) {
        foreach ($ys as $y) {
            $nodes .= '<circle cx="' . $x . '" cy="' . $y . '" r="' . ($c === 3 ? 14 : 9) . '" fill="' . ($c === 3 ? $ink : '#fff') . '" stroke="' . $ink . '" stroke-width="2"/>';
        }
    }
    return $edges . $nodes;
}

function cover_motif_prompt(string $ink, string $soft, int $seed): string
{
    $out = '';
    foreach ([[60, 60], [60, 120], [60, 180]] as $i => [$x, $y]) {
        $out .= '<rect x="' . $x . '" y="' . $y . '" width="96" height="44" rx="6" fill="#fff" stroke="' . $ink . '" stroke-width="2"/>';
        $out .= '<path d="M' . ($x + 12) . ' ' . ($y + 15) . 'h56M' . ($x + 12) . ' ' . ($y + 27) . 'h70" stroke="' . $ink . '" stroke-width="2" opacity=".45"/>';
        $out .= '<path d="M156 ' . ($y + 22) . ' C200 ' . ($y + 22) . ' 200 140 236 140" stroke="' . $ink . '" stroke-width="1.6" opacity=".6"/>';
    }
    $out .= '<rect x="236" y="112" width="60" height="56" rx="10" fill="' . $ink . '" stroke="' . $ink . '" stroke-width="2"/>';
    $out .= '<path d="M252 140h28M266 126v28" stroke="#fff" stroke-width="2"/>';
    $out .= '<path d="M296 140h30" stroke="' . $ink . '" stroke-width="2"/>';
    $out .= '<path d="M326 96h100a10 10 0 0 1 10 10v62a10 10 0 0 1-10 10h-62l-18 16v-16h-20a10 10 0 0 1-10-10v-62a10 10 0 0 1 10-10Z" fill="#fff" stroke="' . $ink . '" stroke-width="2"/>';
    $out .= '<path d="M342 120h70M342 134h56M342 148h64" stroke="' . $ink . '" stroke-width="2" opacity=".55"/>';
    $out .= '<rect x="400" y="156" width="22" height="12" rx="3" fill="' . $ink . '" stroke="none"/>';
    return $out;
}

function cover_motif_spark(string $ink, string $soft, int $seed): string
{
    $out = '<rect x="140" y="40" width="170" height="214" rx="8" fill="#fff" stroke="' . $ink . '" stroke-width="2"/>';
    foreach ([70, 88, 106, 140, 158, 176, 194] as $i => $y) {
        $w = [120, 132, 96, 128, 110, 136, 80][$i];
        $out .= '<path d="M160 ' . $y . 'h' . $w . '" stroke="' . $ink . '" stroke-width="2" opacity="' . ($i === 4 ? 1 : .35) . '"/>';
    }
    $out .= '<rect x="156" y="150" width="118" height="16" rx="3" fill="' . $soft . '" stroke="none"/>';
    $out .= '<path d="M160 158h110" stroke="' . $ink . '" stroke-width="2"/>';
    $out .= '<path d="M274 158 C320 158 330 120 360 112" stroke="' . $ink . '" stroke-width="1.6"/>';
    $out .= '<rect x="360" y="92" width="86" height="40" rx="6" fill="' . $ink . '" stroke="none"/>';
    $out .= '<path d="M374 112l7 7 13-14" stroke="#fff" stroke-width="2.2"/>';
    $out .= '<path d="M402 107h30M402 117h22" stroke="#fff" stroke-width="2" opacity=".7"/>';
    return $out;
}

function cover_motif_circuit(string $ink, string $soft, int $seed): string
{
    $out = '<rect x="170" y="80" width="140" height="130" rx="8" fill="#fff" stroke="' . $ink . '" stroke-width="2"/>';
    $out .= '<rect x="205" y="110" width="70" height="56" rx="4" fill="' . $ink . '" stroke="' . $ink . '" stroke-width="2"/>';
    $out .= '<text x="240" y="143" text-anchor="middle" font-family="Space Grotesk, sans-serif" font-size="12" fill="#fff" stroke="none" letter-spacing="1">ESP32</text>';
    for ($i = 0; $i < 8; $i++) {
        $out .= '<path d="M' . (182 + $i * 16) . ' 80v-10M' . (182 + $i * 16) . ' 210v10" stroke="' . $ink . '" stroke-width="2"/>';
    }
    $sensors = [[70, 70, 'T'], [60, 200, 'H'], [410, 90, 'M'], [420, 210, 'W']];
    foreach ($sensors as $i => [$x, $y, $l]) {
        $px = $x < 240 ? 170 : 310;
        $py = 110 + $i * 22;
        $out .= '<path d="M' . $px . ' ' . $py . ' H' . ($x < 240 ? $x + 40 : $x - 40) . ' V' . $y . ' H' . $x . '" stroke="' . $ink . '" stroke-width="1.8" opacity=".7"/>';
        $out .= '<circle cx="' . $x . '" cy="' . $y . '" r="16" fill="#fff" stroke="' . $ink . '" stroke-width="2"/>';
        $out .= '<text x="' . $x . '" y="' . ($y + 4) . '" text-anchor="middle" font-family="Space Grotesk, sans-serif" font-size="12" fill="' . $ink . '" stroke="none">' . $l . '</text>';
    }
    $out .= '<path d="M240 70 a14 14 0 0 1 14 -14M240 70 a26 26 0 0 1 26 -26" stroke="' . $ink . '" stroke-width="2" opacity=".6"/>';
    return $out;
}

function cover_motif_arm(string $ink, string $soft, int $seed): string
{
    $out = '<path d="M140 236h200" stroke="' . $ink . '" stroke-width="2"/>';
    $out .= '<rect x="196" y="212" width="88" height="24" rx="4" fill="' . $ink . '" stroke="' . $ink . '" stroke-width="2"/>';
    $out .= '<path d="M240 212 L196 132" stroke="' . $ink . '" stroke-width="14"/>';
    $out .= '<path d="M196 132 L300 92" stroke="' . $ink . '" stroke-width="11"/>';
    $out .= '<circle cx="240" cy="212" r="11" fill="#fff" stroke="' . $ink . '" stroke-width="3"/>';
    $out .= '<circle cx="196" cy="132" r="11" fill="#fff" stroke="' . $ink . '" stroke-width="3"/>';
    $out .= '<circle cx="300" cy="92" r="8" fill="#fff" stroke="' . $ink . '" stroke-width="3"/>';
    $out .= '<path d="M306 86 l22 -6 M306 98 l22 6" stroke="' . $ink . '" stroke-width="4"/>';
    $out .= '<path d="M330 150 A110 110 0 0 0 250 70" stroke="' . $ink . '" stroke-width="1.6" opacity=".6"/>';
    $out .= '<rect x="350" y="196" width="40" height="40" rx="3" fill="#fff" stroke="' . $ink . '" stroke-width="2"/>';
    $out .= '<path d="M90 120 q14 -16 28 0 t28 0" stroke="' . $ink . '" stroke-width="2" opacity=".5"/>';
    return $out;
}

function cover_motif_components(string $ink, string $soft, int $seed): string
{
    $box = static fn(int $x, int $y, int $w, bool $dark = false): string =>
        '<rect x="' . $x . '" y="' . $y . '" width="' . $w . '" height="34" rx="8" fill="' . ($dark ? $ink : '#fff') . '" stroke="' . $ink . '" stroke-width="2"/>'
        . '<path d="M' . ($x + 12) . ' ' . ($y + 17) . 'h' . ($w - 40) . '" stroke="' . ($dark ? '#fff' : $ink) . '" stroke-width="2" opacity=".6"/>';
    $out = $box(190, 46, 100, true);
    $out .= '<path d="M240 80v18M120 98h240M120 98v14M240 98v14M360 98v14" stroke="' . $ink . '" stroke-width="1.8"/>';
    $out .= $box(70, 112, 100) . $box(190, 112, 100) . $box(310, 112, 100);
    $out .= '<path d="M240 146v16M200 162h80M200 162v14M280 162v14" stroke="' . $ink . '" stroke-width="1.8"/>';
    $out .= $box(150, 176, 96) . $box(258, 176, 96, true);
    $out .= '<path d="M120 146v62h22" stroke="' . $ink . '" stroke-width="1.8" opacity=".6"/>';
    $out .= '<text x="420" y="236" text-anchor="end" font-family="Space Grotesk, monospace" font-size="13" fill="' . $ink . '" stroke="none" opacity=".7">&lt;Tracker /&gt;</text>';
    return $out;
}

function cover_motif_phone(string $ink, string $soft, int $seed): string
{
    $out = '<rect x="180" y="34" width="120" height="226" rx="18" fill="#fff" stroke="' . $ink . '" stroke-width="2.5"/>';
    $out .= '<path d="M222 48h36" stroke="' . $ink . '" stroke-width="3"/>';
    foreach ([74, 112, 150, 188] as $i => $y) {
        $out .= '<circle cx="204" cy="' . ($y + 13) . '" r="9" fill="' . ($i === 1 ? $ink : $soft) . '" stroke="none"/>';
        $out .= '<path d="M222 ' . ($y + 9) . 'h58M222 ' . ($y + 19) . 'h38" stroke="' . $ink . '" stroke-width="2" opacity="' . ($i === 1 ? 1 : .45) . '"/>';
    }
    $out .= '<path d="M196 230h88" stroke="' . $ink . '" stroke-width="2" opacity=".3"/>';
    $out .= '<path d="M330 110 a46 46 0 0 1 66 40" stroke="' . $ink . '" stroke-width="2"/><path d="M398 140l-2 12-10-6" stroke="' . $ink . '" stroke-width="2"/>';
    $out .= '<path d="M400 190 a46 46 0 0 1 -66 -30" stroke="' . $ink . '" stroke-width="2" opacity=".6"/>';
    $out .= '<rect x="372" y="160" width="60" height="36" rx="6" fill="' . $ink . '" stroke="none"/>';
    $out .= '<path d="M384 172h36M384 182h22" stroke="#fff" stroke-width="2" opacity=".75"/>';
    $out .= '<path d="M80 150h70M96 136h54M110 164h40" stroke="' . $ink . '" stroke-width="2" opacity=".35"/>';
    return $out;
}
