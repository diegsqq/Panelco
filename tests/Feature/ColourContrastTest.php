<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Audit P5-3: every text colour token must reach WCAG AA (4.5:1) on the
 * backgrounds it is used on, in light and dark mode. Reads the real values
 * from resources/css/p3.css, so changing a token re-checks it.
 */
class ColourContrastTest extends TestCase
{
    /** [text token, background token] pairs the interface actually uses. */
    private const PAIRS = [
        ['ink', 'canvas'], ['ink', 'surface'], ['ink', 'surface-2'],
        ['ink-2', 'canvas'], ['ink-2', 'surface'], ['ink-2', 'surface-2'],
        ['ink-3', 'canvas'], ['ink-3', 'surface'], ['ink-3', 'surface-2'],
        ['brand-ink', 'canvas'], ['brand-ink', 'surface'], ['brand-ink', 'brand-soft'],
        ['ok', 'ok-soft'], ['warn', 'warn-soft'], ['danger', 'danger-soft'], ['info', 'info-soft'],
        ['gold', 'gold-soft'], ['danger', 'surface'], ['ok', 'surface'],
    ];

    public function test_text_tokens_meet_aa_in_light_and_dark(): void
    {
        $css = file_get_contents(resource_path('css/p3.css'));
        $light = $this->tokens($this->block($css, ':root {'));
        $dark = array_merge($light, $this->tokens($this->block($css, '[data-theme="dark"] {')));

        $failures = [];
        foreach (['light' => $light, 'dark' => $dark] as $theme => $t) {
            foreach (self::PAIRS as [$fg, $bg]) {
                $ratio = $this->ratio($t[$fg], $t[$bg]);
                if ($ratio < 4.5) {
                    $failures[] = sprintf('%s: --%s on --%s is %.2f:1', $theme, $fg, $bg, $ratio);
                }
            }
            // Solid primary buttons: white text in light mode, canvas-coloured text in dark mode.
            $onBrand = $theme === 'light' ? '#FFFFFF' : $t['canvas'];
            if (($r = $this->ratio($onBrand, $t['brand'])) < 4.5) {
                $failures[] = sprintf('%s: button text on --brand is %.2f:1', $theme, $r);
            }
        }

        $this->assertSame([], $failures, 'Contrast below WCAG AA: '.implode('; ', $failures));
    }

    private function block(string $css, string $opener): string
    {
        $start = strpos($css, $opener);
        $this->assertNotFalse($start, "Missing $opener in p3.css");

        return substr($css, $start, strpos($css, "\n}", $start) - $start);
    }

    /** @return array<string, string> */
    private function tokens(string $block): array
    {
        preg_match_all('/--([a-z0-9-]+):\s*(#[0-9A-Fa-f]{6})/', $block, $m);

        return array_combine($m[1], $m[2]);
    }

    private function ratio(string $a, string $b): float
    {
        [$la, $lb] = [$this->luminance($a), $this->luminance($b)];

        return (max($la, $lb) + 0.05) / (min($la, $lb) + 0.05);
    }

    private function luminance(string $hex): float
    {
        $c = array_map(function ($i) use ($hex) {
            $v = hexdec(substr($hex, $i, 2)) / 255;

            return $v <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
        }, [1, 3, 5]);

        return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
    }
}
