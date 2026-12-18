<?php

namespace App\Support;

/**
 * Generator QR Code SVG standar ISO/IEC 18004 (Version 2-L, 25x25 modul, hingga 32 byte UTF-8)
 * Murni PHP tanpa dependensi eksternal maupun koneksi internet.
 */
class QrCodeSvg
{
    public static function render(string $text, int $pixelSize = 120, int $quietZone = 2): string
    {
        $matrix = static::encodeVersion2L($text);
        $size = count($matrix);
        $totalModules = $size + ($quietZone * 2);

        $paths = [];
        for ($r = 0; $r < $size; $r++) {
            for ($c = 0; $c < $size; $c++) {
                if ($matrix[$r][$c]) {
                    $x = $c + $quietZone;
                    $y = $r + $quietZone;
                    $paths[] = "M{$x},{$y}h1v1h-1z";
                }
            }
        }

        $pathData = implode('', $paths);

        return sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 %1$d %1$d" width="%2$d" height="%2$d" shape-rendering="crispEdges" role="img" aria-label="QR %3$s"><rect width="100%%" height="100%%" fill="#FFFFFF"/><path d="%4$s" fill="#0F172A"/></svg>',
            $totalModules,
            $pixelSize,
            htmlspecialchars($text, ENT_QUOTES, 'UTF-8'),
            $pathData
        );
    }

    public static function dataUri(string $text, int $pixelSize = 120): string
    {
        return 'data:image/svg+xml;base64,' . base64_encode(static::render($text, $pixelSize));
    }

    /**
     * @return array<int, array<int, bool>>
     */
    public static function encodeVersion2L(string $payload): array
    {
        $bytes = array_values(unpack('C*', substr($payload, 0, 32)) ?: []);
        $len = count($bytes);

        // 1. Susun bit stream Byte Mode (0100) + 8-bit panjang + data + terminator + pad codewords (34 byte)
        $bits = [0, 1, 0, 0];
        for ($i = 7; $i >= 0; $i--) {
            $bits[] = ($len >> $i) & 1;
        }
        foreach ($bytes as $b) {
            for ($i = 7; $i >= 0; $i--) {
                $bits[] = ($b >> $i) & 1;
            }
        }

        $maxDataBits = 34 * 8;
        $terminator = min(4, $maxDataBits - count($bits));
        for ($i = 0; $i < $terminator; $i++) {
            $bits[] = 0;
        }
        while (count($bits) % 8 !== 0) {
            $bits[] = 0;
        }

        $dataCodewords = [];
        for ($i = 0, $n = count($bits); $i < $n; $i += 8) {
            $val = 0;
            for ($j = 0; $j < 8; $j++) {
                $val = ($val << 1) | $bits[$i + $j];
            }
            $dataCodewords[] = $val;
        }

        $padBytes = [0xEC, 0x11];
        $padIdx = 0;
        while (count($dataCodewords) < 34) {
            $dataCodewords[] = $padBytes[$padIdx % 2];
            $padIdx++;
        }

        // 2. Hitung 10 Reed-Solomon EC codewords di GF(2^8) dengan polinomial primitif 0x11D
        $ecCodewords = static::computeReedSolomon($dataCodewords, 10);
        $allCodewords = array_merge($dataCodewords, $ecCodewords);

        $allBits = [];
        foreach ($allCodewords as $cw) {
            for ($i = 7; $i >= 0; $i--) {
                $allBits[] = (($cw >> $i) & 1) === 1;
            }
        }
        for ($i = 0; $i < 7; $i++) {
            $allBits[] = false; // 7 remainder bits untuk Version 2
        }

        // 3. Siapkan matriks 25x25
        $size = 25;
        $modules = array_fill(0, $size, array_fill(0, $size, false));
        $isFunction = array_fill(0, $size, array_fill(0, $size, false));

        // Finder patterns + separator di (0,0), (0,18), (18,0)
        foreach ([[0, 0], [0, 18], [18, 0]] as [$fr, $fc]) {
            for ($dr = -1; $dr <= 7; $dr++) {
                for ($dc = -1; $dc <= 7; $dc++) {
                    $r = $fr + $dr;
                    $c = $fc + $dc;
                    if ($r >= 0 && $r < $size && $c >= 0 && $c < $size) {
                        $isFunction[$r][$c] = true;
                        $inBox = ($dr >= 0 && $dr <= 6 && $dc >= 0 && $dc <= 6);
                        $dark = $inBox && (
                            $dr === 0 || $dr === 6 || $dc === 0 || $dc === 6 ||
                            ($dr >= 2 && $dr <= 4 && $dc >= 2 && $dc <= 4)
                        );
                        $modules[$r][$c] = $dark;
                    }
                }
            }
        }

        // Alignment pattern di (18, 18)
        for ($dr = -2; $dr <= 2; $dr++) {
            for ($dc = -2; $dc <= 2; $dc++) {
                $r = 18 + $dr;
                $c = 18 + $dc;
                $isFunction[$r][$c] = true;
                $modules[$r][$c] = max(abs($dr), abs($dc)) !== 1;
            }
        }

        // Timing patterns pada baris 6 dan kolom 6
        for ($i = 8; $i <= 16; $i++) {
            if (!$isFunction[6][$i]) {
                $isFunction[6][$i] = true;
                $modules[6][$i] = ($i % 2 === 0);
            }
            if (!$isFunction[$i][6]) {
                $isFunction[$i][6] = true;
                $modules[$i][6] = ($i % 2 === 0);
            }
        }

        // Dark module di (4*2 + 9, 8) = (17, 8)
        $isFunction[17][8] = true;
        $modules[17][8] = true;

        // Reservasi area Format Information
        for ($i = 0; $i <= 8; $i++) {
            $isFunction[8][$i] = true;
            $isFunction[$i][8] = true;
        }
        for ($c = 17; $c <= 24; $c++) {
            $isFunction[8][$c] = true;
        }
        for ($r = 18; $r <= 24; $r++) {
            $isFunction[$r][8] = true;
        }

        // 4. Penempatan bit zig-zag + Mask 0 ((r + c) % 2 === 0)
        $bitIdx = 0;
        $upward = true;
        for ($right = $size - 1; $right >= 1; $right -= 2) {
            if ($right === 6) {
                $right = 5;
            }
            for ($vert = 0; $vert < $size; $vert++) {
                $r = $upward ? ($size - 1 - $vert) : $vert;
                for ($j = 0; $j < 2; $j++) {
                    $c = $right - $j;
                    if (!$isFunction[$r][$c]) {
                        $dark = $bitIdx < count($allBits) ? $allBits[$bitIdx] : false;
                        $bitIdx++;
                        if ((($r + $c) % 2) === 0) {
                            $dark = !$dark;
                        }
                        $modules[$r][$c] = $dark;
                    }
                }
            }
            $upward = !$upward;
        }

        // 5. Tulis Format Information untuk Level L (01) + Mask 0 (000) => BCH(15,5) = 0x77C4
        $dataFormat = (0b01 << 3) | 0b000;
        $rem = $dataFormat << 10;
        for ($i = 14; $i >= 10; $i--) {
            if ((($rem >> $i) & 1) !== 0) {
                $rem ^= (0x537 << ($i - 10));
            }
        }
        $formatBits = (($dataFormat << 10) | $rem) ^ 0x5412;
        $fBit = static fn (int $idx): bool => (($formatBits >> $idx) & 1) === 1;

        // Salinan 1: Sekitar Top-Left Finder
        $tlCol8Rows = [0, 1, 2, 3, 4, 5, 7, 8]; // bit 0..7
        foreach ($tlCol8Rows as $bitIndex => $r) {
            $modules[$r][8] = $fBit($bitIndex);
        }
        $tlRow8Cols = [7, 5, 4, 3, 2, 1, 0]; // bit 8..14
        foreach ($tlRow8Cols as $offset => $c) {
            $modules[8][$c] = $fBit(8 + $offset);
        }

        // Salinan 2: Top-Right (bit 0..7) & Bottom-Left (bit 8..14)
        for ($i = 0; $i <= 7; $i++) {
            $modules[8][$size - 1 - $i] = $fBit($i);
        }
        for ($i = 8; $i <= 14; $i++) {
            $modules[$size - 15 + $i][8] = $fBit($i);
        }

        return $modules;
    }

    /**
     * @param  array<int, int>  $data
     * @return array<int, int>
     */
    private static function computeReedSolomon(array $data, int $degree): array
    {
        $exp = [];
        $log = [];
        $x = 1;
        for ($i = 0; $i < 255; $i++) {
            $exp[$i] = $x;
            $log[$x] = $i;
            $x <<= 1;
            if (($x & 0x100) !== 0) {
                $x ^= 0x11D;
            }
        }

        $gfMul = static function (int $a, int $b) use ($exp, $log): int {
            if ($a === 0 || $b === 0) {
                return 0;
            }
            return $exp[($log[$a] + $log[$b]) % 255];
        };

        // Bangun polinomial generator derajat $degree
        $gen = [1];
        for ($i = 0; $i < $degree; $i++) {
            $next = array_fill(0, count($gen) + 1, 0);
            $root = $exp[$i];
            foreach ($gen as $idx => $coef) {
                $next[$idx] ^= $coef;
                $next[$idx + 1] ^= $gfMul($coef, $root);
            }
            $gen = $next;
        }

        $rem = array_fill(0, $degree, 0);
        foreach ($data as $byte) {
            $factor = $byte ^ array_shift($rem);
            $rem[] = 0;
            if ($factor !== 0) {
                for ($j = 0; $j < $degree; $j++) {
                    $rem[$j] ^= $gfMul($gen[$j + 1], $factor);
                }
            }
        }

        return $rem;
    }
}
