<?php

namespace Modules\Radio\Services\Artwork;

/**
 * Builds an ordered list of iTunes search terms from a raw artist + track pair.
 *
 * Strategy order (highest to lowest confidence):
 *   1. "Artist Track"           – standard query
 *   2. "Track by Artist"        – inverted phrasing
 *   3. "Artist - Track"         – common radio metadata format
 *   4. "Track Artist"           – inverted without separator
 *   5. Artist spelling variants × track
 *   6. Number expansions of the track ("2 U" → "to you", "4" → "for")
 *   7. Track spelling variants × artist
 *   8. Track alone               – last-resort, validated by matcher scoring
 *
 * All terms are deduplicated and empty strings are filtered out.
 */
class ArtworkSearchStrategyBuilder
{
    public function __construct(private readonly TextNormalizer $normalizer) {}

    /**
     * @return array{
     *   search_terms: array<int, string>,
     *   clean_artist: string,
     *   clean_track: string,
     *   artist_variants: array<int, string>,
     *   track_variants: array<int, string>,
     * }
     */
    public function build(string $artist, string $track): array
    {
        $cleanArtist = $this->sanitize($artist);
        $cleanTrack = $this->sanitize($track);

        $artistVariants = $this->artistVariants($cleanArtist, $artist);
        $trackVariants = $this->trackVariants($cleanTrack);

        $terms = [];

        // ── Core phrasing combinations ───────────────────────────────────
        foreach ($artistVariants as $a) {
            $terms[] = "{$a} {$cleanTrack}";
            $terms[] = "{$cleanTrack} by {$a}";
            $terms[] = "{$a} - {$cleanTrack}";
            $terms[] = "{$cleanTrack} {$a}";
        }

        // ── Number expansions (covers Indonesian/English SMS-style lyrics) ─
        foreach ($this->numberExpansions($cleanTrack) as $expanded) {
            if ($expanded !== $cleanTrack) {
                foreach ($artistVariants as $a) {
                    $terms[] = "{$a} {$expanded}";
                    $terms[] = "{$expanded} {$a}";
                }
            }
        }

        // ── Track spelling variants ───────────────────────────────────────
        foreach ($trackVariants as $t) {
            if ($t !== $cleanTrack) {
                foreach ($artistVariants as $a) {
                    $terms[] = "{$a} {$t}";
                    $terms[] = "{$t} {$a}";
                }
                $terms[] = $t;
            }
        }

        // ── Last resort: track alone ─────────────────────────────────────
        $terms[] = $cleanTrack;

        return [
            'search_terms' => array_values(array_unique(array_filter($terms))),
            'clean_artist' => $cleanArtist,
            'clean_track' => $cleanTrack,
            'artist_variants' => $artistVariants,
            'track_variants' => $trackVariants,
        ];
    }

    // ── Private helpers ───────────────────────────────────────────────────────

    /**
     * Strip noise from a raw metadata string:
     *  - Parenthetical / bracketed extras: "(feat. X)" "[Radio Edit]"
     *  - Featuring markers: "feat. X", "ft. X"
     *  - Ampersand → "and"
     *  - Non-alphanumeric chars except spaces, hyphens, apostrophes
     */
    private function sanitize(string $term): string
    {
        // Remove parenthetical/bracketed extras
        $term = preg_replace('/[\(\[].*?[\)\]]/u', '', $term) ?? $term;
        // Remove featuring markers and everything after
        $term = preg_replace('/\b(ft|feat|featuring)\.?\s+.*/iu', '', $term) ?? $term;
        // Ampersand → and
        $term = str_replace('&', 'and', $term);
        // Keep alphanumerics, spaces, hyphens, apostrophes
        $term = preg_replace("/[^a-zA-Z0-9\s\-\'\.]/u", '', $term) ?? $term;

        return trim(preg_replace('/\s+/', ' ', $term) ?? $term);
    }

    /**
     * Build artist spelling variants from the config and heuristics.
     *
     * @return array<int, string>
     */
    private function artistVariants(string $artist, ?string $originalArtist = null): array
    {
        $variants = [$artist];

        // Split comma-joined primary artists so "The Lantis, Kunto Aji" also
        // searches as "The Lantis" — the full string poisons iTunes AND-matching.
        // The sanitized artist has its commas stripped, so split the raw input.
        $raw = $originalArtist ?? $artist;
        if (preg_match('/\s*,/', $raw)) {
            foreach (array_filter(array_map('trim', explode(',', $raw))) as $part) {
                $variants[] = $part;
            }
        }

        // Config-driven overrides (exact substring replacements, case-insensitive)
        foreach (config('radio.artwork.artist_spelling_variants', []) as $wrong => $right) {
            if (stripos($artist, $wrong) !== false) {
                $v = str_ireplace($wrong, $right, $artist);

                if ($v !== $artist) {
                    $variants[] = $v;
                }
            }
        }

        // Heuristic: double the consonant before a trailing vowel (handles
        // "Hehanusa" → "Hehanussa" style Indonesian name doubling)
        if (strlen($artist) >= 4) {
            $last2 = substr($artist, -2);

            if (preg_match('/^([sn])([aeiou])$/i', $last2, $m)) {
                $thirdFromEnd = substr($artist, -3, 1);

                if (strtolower($thirdFromEnd) !== strtolower($m[1])) {
                    $variants[] = substr($artist, 0, -2).$m[1].$m[1].$m[2];
                }
            }
        }

        return array_values(array_unique($variants));
    }

    /**
     * Build track spelling variants from the config.
     *
     * @return array<int, string>
     */
    private function trackVariants(string $track): array
    {
        $variants = [$track];

        foreach (config('radio.artwork.track_spelling_variants', []) as $wrong => $right) {
            if (stripos($track, $wrong) !== false) {
                $v = str_ireplace($wrong, $right, $track);

                if ($v !== $track) {
                    $variants[] = $v;
                }
            }
        }

        return array_values(array_unique($variants));
    }

    /**
     * Expand SMS/shorthand numbers in track titles.
     *
     * @return array<int, string>
     */
    private function numberExpansions(string $track): array
    {
        $expansions = [];

        $maps = [
            '/\b2\s+[uU]\b/' => 'to you',
            '/\b2\b/' => 'to',
            '/\b4\b/' => 'for',
            '/\bu\b/i' => 'you',
        ];

        foreach ($maps as $pattern => $replacement) {
            $expanded = preg_replace($pattern, $replacement, $track);

            if ($expanded && $expanded !== $track) {
                $expansions[] = trim(preg_replace('/\s+/', ' ', $expanded) ?? $expanded);
            }
        }

        return $expansions;
    }
}
