<?php
/**
 * Issued documents: certificates and payment receipts.
 *
 * Forgery resistance comes from three layers:
 *  1. The record. The QR code and number open the public verify page,
 *     which shows what was actually issued, rendered the same way.
 *  2. A seal. 16 characters derived (HMAC-SHA256) from the document's
 *     facts with a key that exists only on the server. Change a name, an
 *     amount or a date and the printed seal no longer matches.
 *  3. Security print. Fine-line guilloche, a rosette and microtext, all
 *     generated from the document number, so no two documents share a
 *     pattern and a copied background gives itself away.
 */

declare(strict_types=1);

const DOC_SEAL_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

/** The signing key: 32 random bytes kept in private storage, created once. */
function doc_key(): string
{
    static $key = null;
    if ($key !== null) {
        return $key;
    }
    $dir = STORAGE_PRIVATE . DIRECTORY_SEPARATOR . 'keys';
    $file = $dir . DIRECTORY_SEPARATOR . 'documents.key';
    if (is_file($file) && strlen($raw = (string) file_get_contents($file)) === 64 && ctype_xdigit($raw)) {
        return $key = hex2bin($raw);
    }
    if (!is_dir($dir)) {
        mkdir($dir, 0700, true);
    }
    $new = random_bytes(32);
    // Exclusive create: if two requests race, the first file wins.
    $fh = @fopen($file, 'x');
    if ($fh) {
        fwrite($fh, bin2hex($new));
        fclose($fh);
        @chmod($file, 0600);
        return $key = $new;
    }
    return $key = hex2bin((string) file_get_contents($file));
}

/** XXXX-XXXX-XXXX-XXXX seal for a document's facts. */
function doc_seal(string $kind, array $facts): string
{
    $mac = hash_hmac('sha256', $kind . "\x1e" . implode("\x1f", array_map('strval', $facts)), doc_key(), true);
    $out = '';
    $bits = 0;
    $buf = 0;
    foreach (str_split(substr($mac, 0, 10)) as $ch) {
        $buf = ($buf << 8) | ord($ch);
        $bits += 8;
        while ($bits >= 5) {
            $bits -= 5;
            $out .= DOC_SEAL_ALPHABET[($buf >> $bits) & 31];
        }
    }
    return implode('-', str_split(substr($out, 0, 16), 4));
}

function doc_seal_normalise(string $seal): string
{
    $s = preg_replace('/[^A-Z0-9]/', '', strtoupper($seal));
    return strlen($s) === 16 ? implode('-', str_split($s, 4)) : '';
}

function certificate_seal(array $cert): string
{
    return doc_seal('certificate', [$cert['code'], $cert['learner_name'], $cert['course_title'], substr((string) $cert['issued_at'], 0, 10)]);
}

function receipt_seal(array $r): string
{
    return doc_seal('receipt', [$r['number'], $r['learner_name'], (int) $r['amount_ugx'], substr((string) $r['issued_at'], 0, 10), $r['course_title']]);
}

/** Deterministic pseudo-random numbers from a document number. */
function doc_rng(string $seed): Closure
{
    $state = crc32($seed) ?: 1;
    return static function (float $min, float $max) use (&$state): float {
        $state = ($state * 1103515245 + 12345) & 0x7fffffff;
        return $min + ($state / 0x7fffffff) * ($max - $min);
    };
}

/**
 * A guilloche band: interlaced sine waves between two horizontal lines.
 * Returns path markup sized to $w x $h starting at ($x, $y).
 */
function doc_guilloche_band(string $seed, float $x, float $y, float $w, float $h, int $lines = 9): string
{
    $r = doc_rng($seed . 'band');
    $out = '';
    $mid = $y + $h / 2;
    for ($i = 0; $i < $lines; $i++) {
        $freq = $r(0.035, 0.06);
        $phase = $r(0, 6.28);
        $amp = $h / 2 * $r(0.55, 0.95);
        $freq2 = $freq * $r(2.6, 3.4);
        $d = '';
        for ($px = 0; $px <= $w; $px += 3) {
            $py = $mid + $amp * sin($px * $freq + $phase) * cos($px * $freq2 * 0.5 + $phase / 2);
            $d .= ($px === 0 ? 'M' : 'L') . round($x + $px, 1) . ' ' . round($py, 1);
        }
        $out .= '<path d="' . $d . '"/>';
    }
    return $out;
}

/** A rosette (hypotrochoid family) centred on ($cx, $cy). */
function doc_rosette(string $seed, float $cx, float $cy, float $radius, int $rings = 3): string
{
    $r = doc_rng($seed . 'rosette');
    $out = '';
    for ($k = 0; $k < $rings; $k++) {
        $R = $radius * (1 - $k * 0.18);
        $petals = (int) round($r(13, 23));
        $depth = $R * $r(0.12, 0.22);
        $rot = $r(0, 6.28);
        $d = '';
        $steps = 720;
        for ($s = 0; $s <= $steps; $s++) {
            $t = $s / $steps * 6.2832;
            $rad = $R - $depth + $depth * cos($petals * $t + $rot) * cos(($petals + 2) * $t * 0.5);
            $d .= ($s === 0 ? 'M' : 'L') . round($cx + $rad * cos($t), 1) . ' ' . round($cy + $rad * sin($t), 1);
        }
        $out .= '<path d="' . $d . 'Z"/>';
    }
    return $out;
}

/** Microtext repeated along a rectangle, readable only under magnification. */
function doc_microtext(string $id, string $text, float $x, float $y, float $w, float $h, float $size = 3.2): string
{
    $per = max(1, (int) ceil((2 * ($w + $h)) / (mb_strlen($text) * $size * 0.55)));
    $line = esc(str_repeat($text . ' · ', $per));
    return '<path id="' . esc($id) . '" d="M' . $x . ' ' . $y . ' H' . ($x + $w) . ' V' . ($y + $h) . ' H' . $x . ' Z" fill="none"/>'
         . '<text class="doc-micro" font-size="' . $size . '"><textPath href="#' . esc($id) . '">' . $line . '</textPath></text>';
}

/** Words for a UGX amount, as printed on cheques and receipts. */
function ugx_words(int $n): string
{
    $ones = ['', 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine', 'ten', 'eleven', 'twelve',
             'thirteen', 'fourteen', 'fifteen', 'sixteen', 'seventeen', 'eighteen', 'nineteen'];
    $tens = ['', '', 'twenty', 'thirty', 'forty', 'fifty', 'sixty', 'seventy', 'eighty', 'ninety'];
    $chunk = static function (int $x) use ($ones, $tens): string {
        $w = [];
        if ($x >= 100) {
            $w[] = $ones[intdiv($x, 100)] . ' hundred';
            $x %= 100;
        }
        if ($x >= 20) {
            $w[] = $tens[intdiv($x, 10)] . ($x % 10 ? '-' . $ones[$x % 10] : '');
        } elseif ($x > 0) {
            $w[] = $ones[$x];
        }
        return implode(' and ', $w);
    };
    if ($n === 0) {
        return 'Zero shillings';
    }
    $parts = [];
    foreach ([1000000000 => 'billion', 1000000 => 'million', 1000 => 'thousand', 1 => ''] as $unit => $name) {
        if ($n >= $unit) {
            $parts[] = trim($chunk(intdiv($n, $unit)) . ' ' . $name);
            $n %= $unit;
        }
    }
    return ucfirst(implode(' ', $parts)) . ' shillings only';
}

/**
 * The certificate, ready to print on landscape A4. Used by the learner's
 * own page and by the public verify page, so the two always match.
 */
function certificate_document(array $cert, string $verifyUrl, string $siteBase): string
{
    $code = (string) $cert['code'];
    $seal = certificate_seal($cert);
    $s = settings();
    $name = (string) $cert['learner_name'];
    $micro = strtoupper($name) . ' · ' . $code . ' · GRAVENSOFT ACADEMY';

    $bg = '<svg class="dcert__art" viewBox="0 0 1000 707" preserveAspectRatio="none" aria-hidden="true" focusable="false">'
        . '<rect x="14" y="14" width="972" height="679" class="doc-frame"/>'
        . '<rect x="30" y="30" width="940" height="647" class="doc-frame doc-frame--thin"/>'
        . '<g class="doc-gl">' . doc_guilloche_band($code, 30, 34, 940, 22) . doc_guilloche_band($code . 'b', 30, 651, 940, 22) . '</g>'
        . doc_microtext('mt-' . $code, $micro, 42, 66, 916, 575)
        . '<g class="doc-wm">' . doc_rosette($code, 770, 330, 210, 4) . '</g>'
        . '</svg>';

    $rosette = '<svg class="dcert__seal" viewBox="0 0 160 160" aria-hidden="true" focusable="false">'
        . '<g class="doc-seal-lines">' . doc_rosette($code . 'seal', 80, 80, 74, 3) . '</g>'
        . '<circle cx="80" cy="80" r="46" class="doc-seal-core"/>'
        . '<path id="arc-' . esc($code) . '" d="M80 80 m-36 0 a36 36 0 1 1 72 0 a36 36 0 1 1 -72 0" fill="none"/>'
        . '<text class="doc-seal-text"><textPath href="#arc-' . esc($code) . '">GRAVENSOFT ACADEMY · VERIFIED ·</textPath></text>'
        . '<text x="80" y="86" text-anchor="middle" class="doc-seal-mark">GSA</text>'
        . '</svg>';

    $cohort = $cert['starts_on'] ? date('M Y', strtotime($cert['starts_on'])) . ' to ' . date('M Y', strtotime($cert['ends_on'])) : 'Self-paced';
    $hours = (int) $cert['duration_weeks'] * (int) $cert['hours_per_week'];

    return '<article class="dcert" aria-label="Certificate of completion for ' . esc($name) . '">' . $bg
        . '<div class="dcert__in">'
        . '<header class="dcert__top"><span class="dcert__brand"><img src="' . esc($siteBase) . 'assets/images/logo-mark.png" alt="" width="34" height="34">Gravensoft <b>Academy</b></span>'
        . '<span class="dcert__no">Certificate No. <b>' . esc($code) . '</b></span></header>'
        . '<div class="dcert__body">'
        . '<p class="dcert__label">Certificate of Completion</p>'
        . '<p class="dcert__lead">This certifies that</p>'
        . '<p class="dcert__name">' . esc($name) . '</p>'
        . '<p class="dcert__lead">has successfully completed</p>'
        . '<p class="dcert__course">' . esc((string) $cert['course_title']) . '</p>'
        . '<p class="dcert__desc">' . (in_array((int) $cert['duration_weeks'], [8, 11, 18], true) || intdiv((int) $cert['duration_weeks'], 10) === 8 ? 'An ' : 'A ') . (int) $cert['duration_weeks'] . '-week cohort course, including every reviewed assignment and an approved capstone project.</p>'
        . '<dl class="dcert__facts"><div><dt>Cohort</dt><dd>' . esc($cohort) . '</dd></div><div><dt>Study time</dt><dd>About ' . $hours . ' hours</dd></div>'
        . '<div><dt>Issued</dt><dd>' . esc(date('j F Y', strtotime((string) $cert['issued_at']))) . '</dd></div><div><dt>Place</dt><dd>Kampala, Uganda</dd></div></dl>'
        . '</div>'
        . '<footer class="dcert__foot">'
        . '<div class="dcert__sign"><span class="dcert__sig">' . esc((string) $cert['instructor_name']) . '</span><span class="dcert__rule"></span><b>' . esc((string) $cert['instructor_name']) . '</b>Course instructor</div>'
        . '<div class="dcert__sealwrap">' . $rosette . '</div>'
        . '<div class="dcert__verify"><span class="dcert__qr">' . qr_svg($verifyUrl, 2) . '</span><span><b>Scan or visit</b><span class="dcert__url">' . esc(preg_replace('#^https?://#', '', site_url('verify.php'))) . '</span><em>Seal ' . esc($seal) . '</em></span></div>'
        . '</footer></div></article>';
}

/** A payment receipt, ready to print on A4. */
function receipt_document(array $r, string $verifyUrl, string $siteBase): string
{
    $s = settings();
    $number = (string) $r['number'];
    $seal = receipt_seal($r);
    $item = match ($r['purpose']) {
        'instalment' => 'Instalment ' . (int) $r['instalment_no'] . ' of ' . (int) $r['instalments_total'],
        'subscription' => plural((int) $r['period_months'], 'month') . ' of access',
        default => 'Course fee, paid in full',
    };
    $paidTo = (int) ($r['paid_to_date'] ?? $r['amount_ugx']);
    $total = (int) ($r['course_total'] ?? 0);
    $balance = $r['purpose'] === 'instalment' && $total > 0 ? max(0, $total - $paidTo) : null;

    $art = '<svg class="drec__art" viewBox="0 0 800 60" preserveAspectRatio="none" aria-hidden="true" focusable="false"><g class="doc-gl">'
        . doc_guilloche_band($number, 0, 6, 800, 48, 7) . '</g></svg>';
    $stamp = '<svg class="drec__stamp" viewBox="0 0 160 160" aria-hidden="true" focusable="false"><g class="doc-seal-lines doc-seal-lines--green">'
        . doc_rosette($number . 'paid', 80, 80, 74, 3) . '</g><circle cx="80" cy="80" r="44" class="doc-seal-core doc-seal-core--green"/>'
        . '<text x="80" y="78" text-anchor="middle" class="doc-stamp-big">PAID</text>'
        . '<text x="80" y="97" text-anchor="middle" class="doc-stamp-small">' . esc(date('j M Y', strtotime((string) ($r['reviewed_at'] ?: $r['issued_at'])))) . '</text></svg>';

    return '<article class="drec" aria-label="Payment receipt ' . esc($number) . '">'
        . $art
        . '<header class="drec__top">'
        . '<div><span class="dcert__brand"><img src="' . esc($siteBase) . 'assets/images/logo-mark.png" alt="" width="34" height="34">Gravensoft <b>Academy</b></span>'
        . '<p class="drec__from">' . esc($s['company_name']) . '<br>' . esc($s['contact_address']) . '<br>' . esc(academy_setting('academy_support_email', 'academy@gravensoft.tech')) . '</p></div>'
        . '<div class="drec__title"><p class="dcert__label">Payment receipt</p><p class="drec__no">' . esc($number) . '</p><p class="drec__date">Issued ' . esc(date('j F Y', strtotime((string) $r['issued_at']))) . '</p></div>'
        . '</header>'
        . '<section class="drec__parties">'
        . '<div><h3>Received from</h3><p><b>' . esc((string) $r['learner_name']) . '</b><br>' . esc((string) $r['email']) . ($r['phone'] ? '<br>' . esc((string) $r['phone']) : '') . '</p></div>'
        . '<div><h3>Payment</h3><p>' . esc(pay_method_label((string) $r['method'])) . ($r['txn_ref'] ? '<br>Ref. <span class="drec__mono">' . esc((string) $r['txn_ref']) . '</span>' : '')
        . '<br>Paid ' . esc(date('j M Y', strtotime((string) $r['paid_at']))) . ($r['reviewed_at'] ? ', confirmed ' . esc(date('j M Y', strtotime((string) $r['reviewed_at']))) : '') . '</p></div>'
        . $stamp
        . '</section>'
        . '<table class="drec__table"><thead><tr><th>Description</th><th class="num">Amount</th></tr></thead><tbody>'
        . '<tr><td><b>' . esc((string) $r['course_title']) . '</b><span>' . esc($item) . '</span></td><td class="num">' . esc(ugx((int) $r['amount_ugx'])) . '</td></tr>'
        . '</tbody><tfoot><tr><td>Total received</td><td class="num">' . esc(ugx((int) $r['amount_ugx'])) . '</td></tr></tfoot></table>'
        . '<p class="drec__words">' . esc(ugx_words((int) $r['amount_ugx'])) . '</p>'
        . ($balance !== null ? '<p class="drec__balance">Paid to date <b>' . esc(ugx($paidTo)) . '</b> of ' . esc(ugx($total)) . '. ' . ($balance > 0 ? 'Balance <b>' . esc(ugx($balance)) . '</b> due before the capstone.' : 'Fully paid.') . '</p>' : '')
        . '<footer class="drec__foot">'
        . '<div class="dcert__verify"><span class="dcert__qr">' . qr_svg($verifyUrl, 2) . '</span><span><b>Check this receipt</b>Scan the code, or enter the receipt number and seal at <span class="dcert__url">' . esc(preg_replace('#^https?://#', '', site_url('verify.php'))) . '</span><em>Seal ' . esc($seal) . '</em></span></div>'
        . '<p class="drec__thanks">Thank you. This receipt is issued electronically by Gravensoft Academy and is valid without a signature. Keep it for your records.</p>'
        . '</footer></article>';
}
