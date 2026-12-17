<?php
/**
 * Minimal QR Code encoder (ISO/IEC 18004): byte mode, error-correction
 * level M, versions 1–10 (up to 213 bytes — plenty for a verification
 * URL). Outputs an SVG. Written for the certificate QR so the project
 * needs no Composer dependency.
 */

declare(strict_types=1);

final class QrCode
{
    /** [ecc codewords per block, [[block count, data codewords per block], ...]] for level M. */
    private const BLOCKS_M = [
        1 => [10, [[1, 16]]], 2 => [16, [[1, 28]]], 3 => [26, [[1, 44]]], 4 => [18, [[2, 32]]],
        5 => [24, [[2, 43]]], 6 => [16, [[4, 27]]], 7 => [18, [[4, 31]]], 8 => [22, [[2, 38], [2, 39]]],
        9 => [22, [[3, 36], [2, 37]]], 10 => [26, [[4, 43], [1, 44]]],
    ];
    private const ALIGN = [
        1 => [], 2 => [6, 18], 3 => [6, 22], 4 => [6, 26], 5 => [6, 30], 6 => [6, 34],
        7 => [6, 22, 38], 8 => [6, 24, 42], 9 => [6, 26, 46], 10 => [6, 28, 50],
    ];

    private int $size;
    /** @var array<int, array<int, bool>> */
    private array $m = [];
    /** @var array<int, array<int, bool>> */
    private array $fn = [];

    private function __construct(private readonly int $version)
    {
        $this->size = $version * 4 + 17;
        for ($y = 0; $y < $this->size; $y++) {
            $this->m[$y] = array_fill(0, $this->size, false);
            $this->fn[$y] = array_fill(0, $this->size, false);
        }
    }

    public static function svg(string $text, int $px = 4, string $dark = '#16181A'): string
    {
        $qr = self::encode($text);
        $n = $qr->size;
        $q = 4;
        $d = '';
        for ($y = 0; $y < $n; $y++) {
            for ($x = 0; $x < $n; $x++) {
                if ($qr->m[$y][$x]) {
                    $d .= 'M' . ($x + $q) . ' ' . ($y + $q) . 'h1v1h-1z';
                }
            }
        }
        $w = $n + 2 * $q;
        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $w . ' ' . $w . '" width="' . ($w * $px) . '" height="' . ($w * $px)
            . '" shape-rendering="crispEdges" role="img" aria-label="QR code"><rect width="100%" height="100%" fill="#fff"/><path fill="' . $dark . '" d="' . $d . '"/></svg>';
    }

    public static function encode(string $text): self
    {
        $bytes = array_values(unpack('C*', $text) ?: []);
        $len = count($bytes);
        foreach (self::BLOCKS_M as $v => [$ec, $groups]) {
            $capacity = 0;
            foreach ($groups as [$count, $data]) {
                $capacity += $count * $data;
            }
            $bits = 4 + ($v < 10 ? 8 : 16) + 8 * $len;
            if ($bits <= $capacity * 8) {
                $qr = new self($v);
                $qr->build($bytes, $capacity, $v < 10 ? 8 : 16);
                return $qr;
            }
        }
        throw new InvalidArgumentException('Text too long for a version 10 QR code.');
    }

    private function build(array $bytes, int $capacity, int $countBits): void
    {
        // --- data bit stream
        $bb = [];
        $push = static function (int $val, int $n) use (&$bb): void {
            for ($i = $n - 1; $i >= 0; $i--) {
                $bb[] = ($val >> $i) & 1;
            }
        };
        $push(0b0100, 4);
        $push(count($bytes), $countBits);
        foreach ($bytes as $b) {
            $push($b, 8);
        }
        $push(0, min(4, $capacity * 8 - count($bb)));
        while (count($bb) % 8) {
            $bb[] = 0;
        }
        $data = [];
        for ($i = 0; $i < count($bb); $i += 8) {
            $byte = 0;
            for ($j = 0; $j < 8; $j++) {
                $byte = ($byte << 1) | $bb[$i + $j];
            }
            $data[] = $byte;
        }
        for ($pad = 0xEC; count($data) < $capacity; $pad ^= 0xEC ^ 0x11) {
            $data[] = $pad;
        }

        // --- split into blocks, add error correction, interleave
        [$ecLen, $groups] = self::BLOCKS_M[$this->version];
        $blocks = [];
        $off = 0;
        foreach ($groups as [$count, $dlen]) {
            for ($i = 0; $i < $count; $i++) {
                $chunk = array_slice($data, $off, $dlen);
                $off += $dlen;
                $blocks[] = [$chunk, self::reedSolomon($chunk, $ecLen)];
            }
        }
        $codewords = [];
        $maxData = max(array_map(static fn($b) => count($b[0]), $blocks));
        for ($i = 0; $i < $maxData; $i++) {
            foreach ($blocks as [$d]) {
                if (isset($d[$i])) {
                    $codewords[] = $d[$i];
                }
            }
        }
        for ($i = 0; $i < $ecLen; $i++) {
            foreach ($blocks as [, $e]) {
                $codewords[] = $e[$i];
            }
        }

        // --- function patterns, data placement, best mask
        $this->drawFunctionPatterns();
        $this->placeData($codewords);
        $best = 0;
        $bestScore = PHP_INT_MAX;
        for ($mask = 0; $mask < 8; $mask++) {
            $this->applyMask($mask);
            $this->drawFormat($mask);
            $score = $this->penalty();
            if ($score < $bestScore) {
                $best = $mask;
                $bestScore = $score;
            }
            $this->applyMask($mask); // XOR again to undo
        }
        $this->applyMask($best);
        $this->drawFormat($best);
    }

    private static function reedSolomon(array $data, int $degree): array
    {
        static $exp = [], $log = [];
        if (!$exp) {
            $x = 1;
            for ($i = 0; $i < 255; $i++) {
                $exp[$i] = $x;
                $log[$x] = $i;
                $x <<= 1;
                if ($x & 0x100) {
                    $x ^= 0x11D;
                }
            }
            for ($i = 255; $i < 512; $i++) {
                $exp[$i] = $exp[$i - 255];
            }
        }
        $mul = static fn(int $a, int $b): int => ($a === 0 || $b === 0) ? 0 : $exp[$log[$a] + $log[$b]];
        // Generator polynomial (x - a^0)(x - a^1)...(x - a^(degree-1)), leading term dropped.
        $gen = array_fill(0, $degree, 0);
        $gen[$degree - 1] = 1;
        $root = 1;
        for ($i = 0; $i < $degree; $i++) {
            for ($j = 0; $j < $degree; $j++) {
                $gen[$j] = $mul($gen[$j], $root);
                if ($j + 1 < $degree) {
                    $gen[$j] ^= $gen[$j + 1];
                }
            }
            $root = $mul($root, 2);
        }
        $res = array_fill(0, $degree, 0);
        foreach ($data as $b) {
            $factor = $b ^ array_shift($res);
            $res[] = 0;
            for ($i = 0; $i < $degree; $i++) {
                $res[$i] ^= $mul($gen[$i], $factor);
            }
        }
        return $res;
    }

    private function set(int $x, int $y, bool $dark, bool $function = true): void
    {
        $this->m[$y][$x] = $dark;
        if ($function) {
            $this->fn[$y][$x] = true;
        }
    }

    private function drawFunctionPatterns(): void
    {
        $n = $this->size;
        for ($i = 0; $i < $n; $i++) {
            $this->set(6, $i, $i % 2 === 0);
            $this->set($i, 6, $i % 2 === 0);
        }
        foreach ([[3, 3], [$n - 4, 3], [3, $n - 4]] as [$cx, $cy]) {
            for ($dy = -4; $dy <= 4; $dy++) {
                for ($dx = -4; $dx <= 4; $dx++) {
                    $x = $cx + $dx;
                    $y = $cy + $dy;
                    if ($x >= 0 && $x < $n && $y >= 0 && $y < $n) {
                        $dist = max(abs($dx), abs($dy));
                        $this->set($x, $y, $dist !== 2 && $dist !== 4);
                    }
                }
            }
        }
        $pos = self::ALIGN[$this->version];
        $last = count($pos) - 1;
        foreach ($pos as $i => $cx) {
            foreach ($pos as $j => $cy) {
                if (($i === 0 && $j === 0) || ($i === 0 && $j === $last) || ($i === $last && $j === 0)) {
                    continue;
                }
                for ($dy = -2; $dy <= 2; $dy++) {
                    for ($dx = -2; $dx <= 2; $dx++) {
                        $this->set($cx + $dx, $cy + $dy, max(abs($dx), abs($dy)) !== 1);
                    }
                }
            }
        }
        $this->drawFormat(0); // reserve format areas
        if ($this->version >= 7) {
            $rem = $this->version;
            for ($i = 0; $i < 12; $i++) {
                $rem = ($rem << 1) ^ (($rem >> 11) * 0x1F25);
            }
            $bits = ($this->version << 12) | $rem;
            for ($i = 0; $i < 18; $i++) {
                $bit = (($bits >> $i) & 1) === 1;
                $a = $n - 11 + $i % 3;
                $b = intdiv($i, 3);
                $this->set($a, $b, $bit);
                $this->set($b, $a, $bit);
            }
        }
    }

    private function drawFormat(int $mask): void
    {
        $n = $this->size;
        $data = (0 << 3) | $mask;  // level M = 00
        $rem = $data;
        for ($i = 0; $i < 10; $i++) {
            $rem = ($rem << 1) ^ (($rem >> 9) * 0x537);
        }
        $bits = (($data << 10) | $rem) ^ 0x5412;
        $bit = static fn(int $i): bool => (($bits >> $i) & 1) === 1;
        for ($i = 0; $i <= 5; $i++) {
            $this->set(8, $i, $bit($i));
        }
        $this->set(8, 7, $bit(6));
        $this->set(8, 8, $bit(7));
        $this->set(7, 8, $bit(8));
        for ($i = 9; $i < 15; $i++) {
            $this->set(14 - $i, 8, $bit($i));
        }
        for ($i = 0; $i < 8; $i++) {
            $this->set($n - 1 - $i, 8, $bit($i));
        }
        for ($i = 8; $i < 15; $i++) {
            $this->set(8, $n - 15 + $i, $bit($i));
        }
        $this->set(8, $n - 8, true);
    }

    private function placeData(array $codewords): void
    {
        $n = $this->size;
        $i = 0;
        $total = count($codewords) * 8;
        for ($right = $n - 1; $right >= 1; $right -= 2) {
            if ($right === 6) {
                $right = 5;
            }
            for ($vert = 0; $vert < $n; $vert++) {
                for ($j = 0; $j < 2; $j++) {
                    $x = $right - $j;
                    $upward = (($right + 1) & 2) === 0;
                    $y = $upward ? $n - 1 - $vert : $vert;
                    if (!$this->fn[$y][$x] && $i < $total) {
                        $this->m[$y][$x] = (($codewords[$i >> 3] >> (7 - ($i & 7))) & 1) === 1;
                        $i++;
                    }
                }
            }
        }
    }

    private function applyMask(int $mask): void
    {
        for ($y = 0; $y < $this->size; $y++) {
            for ($x = 0; $x < $this->size; $x++) {
                if ($this->fn[$y][$x]) {
                    continue;
                }
                $invert = match ($mask) {
                    0 => ($x + $y) % 2 === 0,
                    1 => $y % 2 === 0,
                    2 => $x % 3 === 0,
                    3 => ($x + $y) % 3 === 0,
                    4 => (intdiv($x, 3) + intdiv($y, 2)) % 2 === 0,
                    5 => ($x * $y) % 2 + ($x * $y) % 3 === 0,
                    6 => (($x * $y) % 2 + ($x * $y) % 3) % 2 === 0,
                    default => (($x + $y) % 2 + ($x * $y) % 3) % 2 === 0,
                };
                if ($invert) {
                    $this->m[$y][$x] = !$this->m[$y][$x];
                }
            }
        }
    }

    private function penalty(): int
    {
        $n = $this->size;
        $score = 0;
        $lines = [];
        for ($y = 0; $y < $n; $y++) {
            $lines[] = $this->m[$y];
            $col = [];
            for ($x = 0; $x < $n; $x++) {
                $col[] = $this->m[$x][$y];
            }
            $lines[] = $col;
        }
        $finder = [true, false, true, true, true, false, true];
        foreach ($lines as $line) {
            $run = 1;
            for ($i = 1; $i <= $n; $i++) {
                if ($i < $n && $line[$i] === $line[$i - 1]) {
                    $run++;
                } else {
                    if ($run >= 5) {
                        $score += 3 + ($run - 5);
                    }
                    $run = 1;
                }
            }
            for ($i = 0; $i + 7 <= $n; $i++) {
                if (array_slice($line, $i, 7) !== $finder) {
                    continue;
                }
                $before = $i >= 4 && !in_array(true, array_slice($line, $i - 4, 4), true);
                $after = $i + 11 <= $n && !in_array(true, array_slice($line, $i + 7, 4), true);
                if ($before || $after) {
                    $score += 40;
                }
            }
        }
        $dark = 0;
        for ($y = 0; $y < $n; $y++) {
            for ($x = 0; $x < $n; $x++) {
                $dark += $this->m[$y][$x] ? 1 : 0;
                if ($x + 1 < $n && $y + 1 < $n) {
                    $c = $this->m[$y][$x];
                    if ($c === $this->m[$y][$x + 1] && $c === $this->m[$y + 1][$x] && $c === $this->m[$y + 1][$x + 1]) {
                        $score += 3;
                    }
                }
            }
        }
        $total = $n * $n;
        $k = intdiv(abs($dark * 20 - $total * 10) + $total - 1, $total) - 1;
        return $score + max(0, $k) * 10;
    }
}

/** Convenience wrapper. */
function qr_svg(string $text, int $px = 4): string
{
    return QrCode::svg($text, $px);
}
