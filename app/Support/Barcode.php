<?php

namespace App\Support;

/** Generator barcode Code 128 (set B) -> SVG, tanpa library tambahan / ekstensi GD. */
class Barcode
{
    private const PATTERNS = [
        '212222', '222122', '222221', '121223', '121322', '131222', '122213', '122312', '132212', '221213',
        '221312', '231212', '112232', '122132', '122231', '113222', '123122', '123221', '223211', '221132',
        '221231', '213212', '223112', '312131', '311222', '321122', '321221', '312212', '322112', '322211',
        '212123', '212321', '232121', '111323', '131123', '131321', '112313', '132113', '132311', '211313',
        '231113', '231311', '112133', '112331', '132131', '113123', '113321', '133121', '313121', '211331',
        '231131', '213113', '213311', '213131', '311123', '311321', '331121', '312113', '312311', '332111',
        '314111', '221411', '431111', '111224', '111422', '121124', '121421', '141122', '141221', '112214',
        '112412', '122114', '122411', '142112', '142211', '241211', '221114', '413111', '241112', '134111',
        '111242', '121142', '121241', '114212', '124112', '124211', '411212', '421112', '421211', '212141',
        '214121', '412121', '111143', '111341', '131141', '114113', '114311', '411113', '411311', '113141',
        '114131', '311141', '411131', '211412', '211214', '211232', '2331112',
    ];

    public static function svg(string $text, int $height = 50, float $module = 1.6, bool $withText = true, string $color = '#0f172a'): string
    {
        $text = preg_replace('/[^\x20-\x7E]/', '', $text) ?: '0';
        $codes = [104]; // Start B
        $sum = 104;
        foreach (str_split($text) as $i => $ch) {
            $v = ord($ch) - 32;
            $codes[] = $v;
            $sum += $v * ($i + 1);
        }
        $codes[] = $sum % 103;
        $codes[] = 106; // Stop

        $x = 10 * $module; // quiet zone
        $bars = '';
        foreach ($codes as $code) {
            $pattern = self::PATTERNS[$code];
            $isBar = true;
            foreach (str_split($pattern) as $w) {
                $width = (int) $w * $module;
                if ($isBar) {
                    $bars .= sprintf('<rect x="%.2f" y="0" width="%.2f" height="%d"/>', $x, $width, $height);
                }
                $x += $width;
                $isBar = ! $isBar;
            }
        }
        $total = $x + 10 * $module;
        $textH = $withText ? 14 : 0;
        $svgH = $height + $textH;
        $label = $withText
            ? sprintf('<text x="%.2f" y="%d" text-anchor="middle" font-family="monospace" font-size="11" fill="%s">%s</text>', $total / 2, $height + 11, $color, e($text))
            : '';

        return sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 %.2f %d" preserveAspectRatio="xMidYMid meet" style="width:100%%;height:auto"><g fill="%s">%s</g>%s</svg>',
            $total, $svgH, $color, $bars, $label
        );
    }
}
