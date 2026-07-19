<?php

namespace Modules\Radio\Services\Artwork;

/**
 * Normalises artist and track strings for fuzzy matching against iTunes results.
 *
 * Goals:
 *  - Strip diacritics so "André" == "Andre"
 *  - Lowercase, remove punctuation noise
 *  - Strip common prefixes ("the ")
 *  - Split multi-artist strings so "Tulus feat. Yura" → ["Tulus", "Yura"]
 */
class TextNormalizer
{
    /**
     * Standard normalisation used for both artist and track comparison.
     * Strips diacritics, lowercases, removes non-alphanumeric chars (except spaces).
     */
    public function normalize(string $text): string
    {
        // Transliterate UTF-8 → ASCII (handles é→e, ñ→n, etc.)
        $text = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text) ?: $text;
        // Lowercase
        $text = mb_strtolower(trim($text));
        // Remove non-alphanumeric except spaces
        $text = preg_replace('/[^a-z0-9\s]/', '', $text) ?? $text;
        // Strip leading "the "
        $text = preg_replace('/^the\s+/', '', $text) ?? $text;

        // Collapse whitespace
        return trim(preg_replace('/\s+/', ' ', $text) ?? $text);
    }

    /**
     * Fuzzy normalisation: additionally replaces common digit-letter confusions.
     * Useful for artists like "D'Massiv" or strings with "0" vs "O".
     */
    public function fuzzyNormalize(string $text): string
    {
        $text = $this->normalize($text);
        $text = str_replace(['0', '1', '3'], ['o', 'i', 'e'], $text);

        return $text;
    }

    /**
     * Track-specific normalisation — preserves more characters than artist
     * normalisation because track titles may have meaningful numbers.
     */
    public function normalizeTrack(string $text): string
    {
        $text = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text) ?: $text;

        return mb_strtolower(trim(preg_replace('/[^a-zA-Z0-9\s]/', '', $text) ?? $text));
    }

    /**
     * Split a multi-artist string into individual primary artist parts.
     * Handles "," "&" "and" "feat" "ft" "vs" "x" as separators.
     *
     * @return array<int, array{normalized: string, fuzzy: string}>
     */
    public function extractPrimaryArtists(string $artistStr): array
    {
        $parts = preg_split(
            '/\s*[,&]\s*|\s+(?:and|feat|featuring|ft|vs|x)\s+/i',
            $artistStr
        );

        if (! is_array($parts)) {
            $parts = [$artistStr];
        }

        return array_values(array_filter(array_map(function (string $part): array {
            $part = trim($part);
            $part = preg_replace('/^THE\s+/i', '', $part) ?? $part;

            return [
                'normalized' => $this->normalize($part),
                'fuzzy' => $this->fuzzyNormalize($part),
            ];
        }, $parts), fn (array $a): bool => $a['normalized'] !== ''));
    }
}
