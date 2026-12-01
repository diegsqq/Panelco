<?php

namespace App\Support;

use Illuminate\Support\HtmlString;

/**
 * Safe markdown renderer for assistant messages.
 * Input is HTML-escaped first so raw HTML / XSS can never pass through.
 *
 * Supported:
 *   # / ## / ### headings
 *   **bold**, *italic*, `code`, ~~strikethrough~~
 *   - unordered lists  |  1. ordered lists  (nested via leading spaces)
 *   > blockquotes
 *   --- horizontal rules
 *   Blank lines → paragraph breaks
 */
class MarkdownLite
{
    public static function render(string $text): HtmlString
    {
        // Normalise line endings and trim trailing whitespace per line.
        $lines = preg_split('/\r?\n/', $text) ?: [];
        $lines = array_map('rtrim', $lines);

        $html  = '';
        $list  = null;   // 'ul' | 'ol' | null
        $quote = false;  // inside <blockquote>?

        $closeList = static function () use (&$html, &$list): void {
            if ($list !== null) {
                $html .= $list === 'ul' ? '</ul>' : '</ol>';
                $list  = null;
            }
        };

        $closeQuote = static function () use (&$html, &$quote): void {
            if ($quote) {
                $html  .= '</blockquote>';
                $quote  = false;
            }
        };

        foreach ($lines as $line) {
            $trimmed = trim($line);

            // ── Blank line ─────────────────────────────────────────────
            if ($trimmed === '') {
                $closeList();
                $closeQuote();
                continue;
            }

            // ── Horizontal rule ────────────────────────────────────────
            if (preg_match('/^(-{3,}|\*{3,}|_{3,})$/', $trimmed)) {
                $closeList();
                $closeQuote();
                $html .= '<hr class="my-2">';
                continue;
            }

            // ── Heading ────────────────────────────────────────────────
            if (preg_match('/^(#{1,3})\s+(.+)$/', $trimmed, $m)) {
                $closeList();
                $closeQuote();
                $level = min(strlen($m[1]) + 4, 6); // h5/h6 for small chat bubbles
                $html .= "<h{$level} class=\"mt-3 mb-1 fw-semibold\" style=\"font-size:" . (1.0 - ($level - 5) * 0.07) . "rem\">"
                    . self::inline($m[2])
                    . "</h{$level}>";
                continue;
            }

            // ── Blockquote ─────────────────────────────────────────────
            if (str_starts_with($trimmed, '> ')) {
                $closeList();
                if (! $quote) {
                    $html  .= '<blockquote class="border-start border-success border-3 ps-3 my-2 text-muted">';
                    $quote  = true;
                }
                $html .= '<p class="mb-1">' . self::inline(substr($trimmed, 2)) . '</p>';
                continue;
            }

            $closeQuote();

            // ── Unordered list ─────────────────────────────────────────
            if (preg_match('/^[-*+]\s+(.+)$/', $trimmed, $m)) {
                if ($list !== 'ul') {
                    $closeList();
                    $html .= '<ul class="mb-2 ps-4">';
                    $list  = 'ul';
                }
                $html .= '<li>' . self::inline($m[1]) . '</li>';
                continue;
            }

            // ── Ordered list ───────────────────────────────────────────
            if (preg_match('/^\d+[.)]\s+(.+)$/', $trimmed, $m)) {
                if ($list !== 'ol') {
                    $closeList();
                    $html .= '<ol class="mb-2 ps-4">';
                    $list  = 'ol';
                }
                $html .= '<li>' . self::inline($m[1]) . '</li>';
                continue;
            }

            // ── Plain paragraph ────────────────────────────────────────
            $closeList();
            $html .= '<p class="mb-2">' . self::inline($trimmed) . '</p>';
        }

        $closeList();
        $closeQuote();

        return new HtmlString($html === '' ? '<p class="mb-0 text-muted fst-italic">No response.</p>' : $html);
    }

    // ── Inline formatting ─────────────────────────────────────────────────

    private static function inline(string $text): string
    {
        // Escape HTML first so user content can't inject tags.
        $t = e($text);

        // Bold + italic combined: ***text***
        $t = preg_replace('/\*{3}(.+?)\*{3}/s',  '<strong><em>$1</em></strong>', $t) ?? $t;
        // Bold: **text**
        $t = preg_replace('/\*{2}(.+?)\*{2}/s',  '<strong>$1</strong>',          $t) ?? $t;
        // Italic: *text* or _text_  (not inside words)
        $t = preg_replace('/(?<!\w)\*(.+?)\*(?!\w)/s', '<em>$1</em>',            $t) ?? $t;
        $t = preg_replace('/(?<!\w)_(.+?)_(?!\w)/s',   '<em>$1</em>',            $t) ?? $t;
        // Strikethrough: ~~text~~
        $t = preg_replace('/~~(.+?)~~/s',         '<del>$1</del>',                $t) ?? $t;
        // Inline code: `code`
        $t = preg_replace('/`(.+?)`/',
            '<code class="px-1 rounded" style="background:rgba(0,168,104,.12);color:#00743F;font-size:.85em">$1</code>',
            $t) ?? $t;
        // Bare URLs → clickable links (http/https only, safe)
        $t = preg_replace(
            '#(https?://[^\s<>"\']+)#',
            '<a href="$1" target="_blank" rel="noopener noreferrer" class="text-success">$1</a>',
            $t
        ) ?? $t;

        return $t;
    }
}
