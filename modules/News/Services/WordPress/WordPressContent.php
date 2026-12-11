<?php

namespace Modules\News\Services\WordPress;

use Illuminate\Support\Str;

/**
 * Turns WordPress post_content into plain HTML ready for NewsHtmlSanitizer.
 */
class WordPressContent
{
    /**
     * Block-level tags that must not be wrapped in <p> by autop().
     */
    private const BLOCK_TAGS = 'p|h[1-6]|ul|ol|li|blockquote|figure|figcaption|div|table|audio|iframe|hr|pre|img';

    /**
     * Strip Gutenberg block comments; classic-editor content (no block
     * markup, no <p>) gets WordPress-style paragraphs, since WP adds those
     * only at render time (wpautop).
     */
    public static function toHtml(string $content): string
    {
        $isBlockContent = str_contains($content, '<!-- wp:');
        $html = (string) preg_replace('/<!--\s*\/?wp:.*?-->/s', '', $content);

        if (! $isBlockContent && ! preg_match('/<p[\s>]/i', $html)) {
            $html = self::autop($html);
        }

        return trim($html);
    }

    /**
     * Excerpt from the first non-empty paragraph, as plain text.
     */
    public static function excerpt(string $html, int $limit = 250): ?string
    {
        preg_match_all('/<p[^>]*>(.*?)<\/p>/is', $html, $matches);

        foreach ($matches[1] as $paragraph) {
            $text = self::plainText($paragraph);

            if ($text !== '') {
                return Str::limit($text, $limit);
            }
        }

        $text = self::plainText($html);

        return $text === '' ? null : Str::limit($text, $limit);
    }

    /**
     * Decode WordPress-escaped text (titles, term names) to plain text.
     */
    public static function plainText(string $value): string
    {
        $text = html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    private static function autop(string $text): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $chunks = preg_split('/\n\s*\n/', $text) ?: [];
        $html = '';

        foreach ($chunks as $chunk) {
            $chunk = trim($chunk);

            if ($chunk === '') {
                continue;
            }

            if (preg_match('/^<('.self::BLOCK_TAGS.')[\s>\/]/i', $chunk)) {
                $html .= $chunk."\n";

                continue;
            }

            $html .= '<p>'.str_replace("\n", "<br>\n", $chunk)."</p>\n";
        }

        return $html;
    }
}
