<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Guards from the design audit (P5-1) so the old habits cannot creep back:
 * styles live in resources/css, colours come from the p3.css tokens, and type
 * sizes and corners come from the scale.
 */
class DesignGuardTest extends TestCase
{
    /** Views that may keep their own styling: print output, the public welcome page, emails, standalone error pages. */
    private const EXEMPT = ['emails/', 'errors/', 'documents/print.blade.php', 'welcome.blade.php'];

    /** Literal colours that are allowed: white/black text, Word file-type blue, the editor's default highlight. */
    private const ALLOWED_HEX = ['fff', 'ffffff', '000', '000000', '2b579a', 'ffff00'];

    /** Inline style attributes left after the redesign; this number may only go down. */
    private const MAX_STYLE_ATTRIBUTES = 251;

    public function test_style_blocks_only_where_blade_values_are_needed(): void
    {
        // login (status colours come from PHP) and the app layout (one @hasSection rule) need Blade inside the CSS.
        $allowed = ['auth/login.blade.php', 'layouts/app.blade.php'];
        $offenders = [];
        foreach ($this->views() as $rel => $text) {
            if (str_contains($text, '<style') && ! in_array($rel, $allowed, true)) {
                $offenders[] = $rel;
            }
        }

        $this->assertSame([], $offenders, 'Move these <style> blocks to resources/css/pages: '.implode(', ', $offenders));
    }

    public function test_colours_come_from_tokens(): void
    {
        $offenders = [];
        $sources = $this->views();
        foreach (glob(resource_path('css/pages/*.css')) as $file) {
            $sources['css/pages/'.basename($file)] = file_get_contents($file);
        }
        // p3.css: the token section defines the palette; everything after it must use the tokens.
        $p3 = file_get_contents(resource_path('css/p3.css'));
        $sources['css/p3.css (after tokens)'] = substr($p3, (int) strpos($p3, '── 2. Base'));

        foreach ($sources as $rel => $text) {
            preg_match_all('/#([0-9a-fA-F]{6}|[0-9a-fA-F]{3})\b/', $text, $m);
            foreach (array_unique(array_map('strtolower', $m[1])) as $hex) {
                if (! in_array($hex, self::ALLOWED_HEX, true)) {
                    $offenders[] = "$rel: #$hex";
                }
            }
        }

        $this->assertSame([], $offenders, 'Use a colour token from resources/css/p3.css instead of: '.implode(', ', $offenders));
    }

    public function test_type_sizes_and_corners_come_from_the_scale(): void
    {
        $offenders = [];
        $sources = [];
        foreach ($this->views() as $rel => $text) {
            preg_match_all('/style="([^"]*)"/', $text, $m);
            $sources[$rel] = implode(';', $m[1]);
        }
        foreach (glob(resource_path('css/pages/*.css')) as $file) {
            $sources['css/pages/'.basename($file)] = file_get_contents($file);
        }

        foreach ($sources as $rel => $css) {
            preg_match_all('/font-size:\s*([^;}"!]+)/', $css, $sizes);
            foreach ($sizes[1] as $v) {
                $v = trim($v);
                $ok = str_starts_with($v, 'var(--fs-') || str_ends_with($v, 'em') && ! str_ends_with($v, 'rem')
                    || str_starts_with($v, 'clamp(') || str_ends_with($v, 'pt') || $this->rem($v) >= 2; // icons and display numbers
                if (! $ok) {
                    $offenders[] = "$rel: font-size $v";
                }
            }
            preg_match_all('/border-radius:\s*([^;}"!]+)/', $css, $radii);
            foreach ($radii[1] as $v) {
                foreach (preg_split('/\s+/', trim($v)) as $part) {
                    if (! preg_match('/^(var\(--radius(-sm|-lg)?\)|0|50%|999px|\.2em)$/', $part)) {
                        $offenders[] = "$rel: border-radius $v";
                        break;
                    }
                }
            }
        }

        $this->assertSame([], array_values(array_unique($offenders)), 'Use the type scale (--fs-*) and radius tokens: '.implode(', ', array_unique($offenders)));
    }

    public function test_inline_style_attributes_do_not_grow(): void
    {
        $count = 0;
        foreach ($this->views() as $text) {
            $count += substr_count($text, 'style="');
        }

        $this->assertLessThanOrEqual(self::MAX_STYLE_ATTRIBUTES, $count,
            "Inline style attributes went up to $count. Add a class in resources/css instead, or lower MAX_STYLE_ATTRIBUTES when you remove some.");
    }

    /** @return array<string, string> view path relative to resources/views => contents */
    private function views(): array
    {
        $out = [];
        $root = resource_path('views').DIRECTORY_SEPARATOR;
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root)) as $file) {
            if (! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }
            $rel = str_replace('\\', '/', substr($file->getPathname(), strlen($root)));
            foreach (self::EXEMPT as $skip) {
                if (str_starts_with($rel, $skip) || $rel === $skip) {
                    continue 2;
                }
            }
            $out[$rel] = preg_replace('/\{\{--.*?--\}\}/s', '', file_get_contents($file->getPathname()));
        }

        return $out;
    }

    private function rem(string $v): float
    {
        if (preg_match('/^([\d.]+)rem$/', $v, $m)) {
            return (float) $m[1];
        }
        if (preg_match('/^([\d.]+)px$/', $v, $m)) {
            return (float) $m[1] / 16;
        }

        return 0;
    }
}
