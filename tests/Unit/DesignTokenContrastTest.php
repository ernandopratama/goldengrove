<?php

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Memastikan pasangan teks/latar pada token desain lolos WCAG 2.1 AA di tema terang dan gelap
 * (DESIGN_SYSTEM §2, NFR-12). Nilai dibaca langsung dari resources/css/tokens.css.
 */
class DesignTokenContrastTest extends TestCase
{
    /** Pasangan [teks, latar, rasio minimum]. 4.5 = teks normal, 3 = komponen non-teks. */
    private const PAIRS = [
        ['text', 'bg', 4.5],
        ['text', 'surface', 4.5],
        ['text', 'surface-2', 4.5],
        ['text', 'accent-soft', 4.5],
        ['text-strong', 'bg', 4.5],
        ['text-muted', 'bg', 4.5],
        ['text-muted', 'surface', 4.5],
        ['text-muted', 'surface-2', 4.5],
        ['on-primary', 'primary', 4.5],
        ['on-gold', 'gold', 4.5],
        ['on-brand-deep', 'brand-deep', 4.5],
        ['brand-deep', 'gold', 4.5],
        ['hours-ink', 'hours-bg', 4.5],
        ['day-on-partial', 'day-partial', 4.5],
        ['day-partial', 'surface', 3.0],
        ['hours-on-active', 'hours-active', 4.5],
        ['hours-active', 'hours-bg', 3.0],
        ['hours-line', 'hours-bg', 3.0],
        ['link', 'bg', 4.5],
        ['link', 'surface', 4.5],
        ['accent', 'bg', 4.5],
        ['accent', 'surface', 4.5],
        ['success', 'bg', 4.5],
        ['success', 'surface', 4.5],
        ['warning-text', 'warning-bg', 4.5],
        ['danger', 'bg', 4.5],
        ['danger', 'surface', 4.5],
        ['info', 'surface', 4.5],
        ['neutral', 'surface', 4.5],
        ['focus', 'bg', 3.0],
        ['focus', 'surface', 3.0],
    ];

    public static function themes(): array
    {
        return ['terang' => ['light'], 'gelap' => ['dark']];
    }

    #[DataProvider('themes')]
    public function test_token_pairs_meet_wcag_aa(string $theme): void
    {
        $tokens = self::tokens($theme);

        foreach (self::PAIRS as [$fg, $bg, $min]) {
            $this->assertArrayHasKey($fg, $tokens, "Token --gg-$fg tidak ada di tema $theme");
            $this->assertArrayHasKey($bg, $tokens, "Token --gg-$bg tidak ada di tema $theme");

            $ratio = self::contrast($tokens[$fg], $tokens[$bg]);
            $this->assertGreaterThanOrEqual(
                $min,
                $ratio,
                sprintf('Tema %s: --gg-%s di atas --gg-%s hanya %.2f:1 (minimal %.1f:1)', $theme, $fg, $bg, $ratio, $min),
            );
        }
    }

    public function test_contrast_formula_matches_known_values(): void
    {
        $this->assertEqualsWithDelta(21.0, self::contrast('#000000', '#FFFFFF'), 0.01);
        $this->assertEqualsWithDelta(1.0, self::contrast('#777777', '#777777'), 0.01);
    }

    /** @return array<string, string> nama token (tanpa --gg-) => hex */
    private static function tokens(string $theme): array
    {
        $css = file_get_contents(dirname(__DIR__, 2).'/resources/css/tokens.css');

        preg_match('/^:root \{(.*?)^\}/ms', $css, $light);
        preg_match('/^:root\[data-theme=\'dark\'\] \{(.*?)^\}/ms', $css, $dark);

        $parse = function (string $block): array {
            preg_match_all('/--gg-([a-z0-9-]+):\s*(#[0-9A-Fa-f]{6});/', $block, $m);

            return array_combine($m[1], $m[2]);
        };

        $values = $parse($light[1] ?? '');

        // Tema gelap menimpa nilai terang; token yang tidak ditimpa tetap memakai nilai terang.
        return $theme === 'dark' ? array_merge($values, $parse($dark[1] ?? '')) : $values;
    }

    private static function contrast(string $a, string $b): float
    {
        $la = self::luminance($a);
        $lb = self::luminance($b);

        return (max($la, $lb) + 0.05) / (min($la, $lb) + 0.05);
    }

    private static function luminance(string $hex): float
    {
        $channels = array_map(
            function (string $pair): float {
                $c = hexdec($pair) / 255;

                return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
            },
            str_split(ltrim($hex, '#'), 2),
        );

        return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
    }
}
