<?php

namespace Modules\Radio\Services\Analytics;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Modules\Radio\Models\RadioSanitizationRule;

class TrackSanitizer
{
    /**
     * Acronyms and special tokens that should remain UPPERCASE.
     *
     * @var list<string>
     */
    protected array $preserveUppercase = [
        'DJ', 'MC', 'UK', 'USA', 'II', 'III', 'IV', 'VI', 'VII', 'VIII', 'IX', 'X',
        'EDM', 'EP', 'LP', 'VIP', 'ID', 'XCX', 'SZA', 'BTS', 'LANY', 'RIIZE', 'NCT',
        'AKMU', 'IDK', 'MF', 'MGK', 'LMFAO', 'DKI', 'FK', 'UNSU',
    ];

    /**
     * Tags to strip from raw metadata.
     *
     * @var list<string>
     */
    protected array $noisePatterns = [
        '/\s*[\(\[]official\s+(video|audio|music\s+video|lyric\s+video|hd)[\)\]]/i',
        '/\s*[\(\[]lyric\s+video[\)\]]/i',
        '/\s*[\(\[]hd[\)\]]/i',
        '/\s*[\(\[]hq[\)\]]/i',
        '/\s*[\(\[]mv[\)\]]/i',
        '/\s*[\(\[]4k[\)\]]/i',
        '/\s*-\s*official\s+video/i',
    ];

    /**
     * Sanitize raw title and artist metadata into clean presentation format.
     *
     * @return array{title: string, artist: string}
     */
    public function sanitize(string $title, string $artist): array
    {
        $cleanTitle = $this->stripNoise(trim($title));
        $cleanArtist = $this->normalizeArtistSeparators($this->stripNoise(trim($artist)));

        // Apply config-driven & dynamic DB sanitization overrides (e.g. 'tulu' -> 'Tulus')
        $dynamicRules = $this->getDynamicRules();
        $overrides = array_merge(
            config('radio.artwork.sanitization_overrides', []),
            $dynamicRules['artist_variants'] ?? [],
            $dynamicRules['track_variants'] ?? []
        );

        $lowerArtist = mb_strtolower($cleanArtist);
        $lowerTitle = mb_strtolower($cleanTitle);

        if (isset($overrides[$lowerArtist])) {
            $cleanArtist = $overrides[$lowerArtist];
        }
        if (isset($overrides[$lowerTitle])) {
            $cleanTitle = $overrides[$lowerTitle];
        }

        // Strip redundant artist prefix if title is formatted as "Artist - Title"
        if (preg_match('/^(.+?)\s*-\s*(.+)$/u', $cleanTitle, $matches)) {
            $prefix = trim($matches[1]);
            $suffix = trim($matches[2]);

            $lowerPrefix = mb_strtolower($prefix);
            $lowerArtist = mb_strtolower($cleanArtist);
            $lowerRawArtist = mb_strtolower(trim($artist));

            if (! empty($cleanArtist) && ($lowerPrefix === $lowerArtist || $lowerPrefix === $lowerRawArtist)) {
                $cleanTitle = $suffix;
            } elseif (empty($cleanArtist) || in_array($lowerArtist, ['unknown', 'offline', 'unknown artist'], true)) {
                $cleanArtist = $prefix;
                $cleanTitle = $suffix;
            }
        }

        // Format Casing
        $formattedTitle = $this->formatCasing($cleanTitle);
        $formattedArtist = $this->formatCasing($cleanArtist);

        return [
            'title' => $formattedTitle,
            'artist' => $formattedArtist,
        ];
    }

    /**
     * Collapse station-specific artist separators into the canonical "&".
     *
     * Different stations format the same collaboration differently:
     * "Raisa [+] Ahmad Dhani" vs "Raisa & Ahmad Dhani". Each variant produces a
     * distinct history row and a distinct canonical track slug, so the chart
     * would split one song into two. Normalizing to "&" keeps the same song on
     * a single slug (Str::slug already maps both to the same separator).
     */
    public function normalizeArtistSeparators(string $artist): string
    {
        if ($artist === '') {
            return $artist;
        }

        // "[+]" is a station-specific collaboration separator
        $text = (string) preg_replace('/\s*\[\+\]\s*/i', ' & ', $artist);
        // Standalone "+" between names
        $text = (string) preg_replace('/\s+\+\s+/', ' & ', $text);
        // Tighten spacing around the separator
        $text = (string) preg_replace('/\s*&\s*/', ' & ', $text);

        return trim($text);
    }

    /**
     * Strip metadata noise (e.g. "(Official Video)", "[HD]").
     */
    public function stripNoise(string $text): string
    {
        $dynamicRules = $this->getDynamicRules();
        $customNoise = $dynamicRules['noise_patterns'] ?? [];

        foreach ($this->noisePatterns as $pattern) {
            $text = (string) preg_replace($pattern, '', $text);
        }

        foreach ($customNoise as $noiseStr) {
            if (! empty($noiseStr)) {
                $pattern = '/\s*[\(\[]'.preg_quote($noiseStr, '/').'[\)\]]|\b'.preg_quote($noiseStr, '/').'\b/i';
                $text = (string) preg_replace($pattern, '', $text);
            }
        }

        // Clean extra whitespace
        return (string) preg_replace('/\s+/', ' ', trim($text));
    }

    /**
     * Apply smart title casing if the string is ALL CAPS, predominantly uppercase, or all lowercase.
     */
    public function formatCasing(string $text): string
    {
        if (empty($text)) {
            return $text;
        }

        $dynamicRules = $this->getDynamicRules();
        $dynamicAcronyms = array_map('mb_strtoupper', $dynamicRules['preserve_acronyms'] ?? []);
        $allPreserved = array_merge($this->preserveUppercase, $dynamicAcronyms);

        // Count uppercase vs lowercase letters to detect ALL CAPS even when feature tokens like "ft." or "feat." are lowercase
        $uppercaseCount = preg_match_all('/[\p{Lu}]/u', $text);
        $lowercaseCount = preg_match_all('/[\p{Ll}]/u', $text);
        $totalLetters = $uppercaseCount + $lowercaseCount;

        $isPredominantlyUpper = ($totalLetters > 0 && ($uppercaseCount / $totalLetters) >= 0.65);
        $isLowercase = ($totalLetters > 0 && $lowercaseCount === $totalLetters);

        // Even if not predominantly upper or lower, check if individual words are ALL CAPS and need title-casing
        $words = explode(' ', $text);
        $formattedWords = [];

        foreach ($words as $word) {
            $cleanWord = trim($word);
            if ($cleanWord === '') {
                continue;
            }

            $upperWord = mb_strtoupper($cleanWord);
            $lowerWord = mb_strtolower($cleanWord);

            // Check preserve list (e.g. XCX, SZA, BTS, DJ, MC, UK, USA)
            if (in_array($upperWord, $allPreserved, true)) {
                $formattedWords[] = $upperWord;

                continue;
            }

            // Handle feature tokens like "feat.", "ft.", "vs."
            if (in_array($lowerWord, ['feat', 'feat.', 'ft', 'ft.', 'featuring'], true)) {
                $formattedWords[] = 'feat.';

                continue;
            }

            if (in_array($lowerWord, ['vs', 'vs.'], true)) {
                $formattedWords[] = 'vs.';

                continue;
            }

            // If the whole string is predominantly upper or lower, format word with multibyte support
            if ($isPredominantlyUpper || $isLowercase || mb_strtoupper($cleanWord) === $cleanWord) {
                $formattedWords[] = mb_convert_case($lowerWord, MB_CASE_TITLE, 'UTF-8');
            } else {
                $formattedWords[] = $cleanWord;
            }
        }

        return implode(' ', $formattedWords);
    }

    /**
     * Retrieve cached dynamic sanitization rules from DB with fallback.
     *
     * @return array{artist_variants?: array<string, string>, track_variants?: array<string, string>, noise_patterns?: list<string>, preserve_acronyms?: list<string>}
     */
    protected function getDynamicRules(): array
    {
        try {
            return Cache::remember('radio_sanitization_rules_cached', now()->addHours(24), function () {
                if (! Schema::hasTable('radio_sanitization_rules')) {
                    return [];
                }

                $rules = RadioSanitizationRule::active()->get();

                $artistVariants = [];
                $trackVariants = [];
                $noisePatterns = [];
                $preserveAcronyms = [];

                foreach ($rules as $rule) {
                    switch ($rule->rule_type) {
                        case 'artist_variant':
                            $artistVariants[$rule->pattern_from] = (string) $rule->replacement_to;
                            break;
                        case 'track_variant':
                            $trackVariants[$rule->pattern_from] = (string) $rule->replacement_to;
                            break;
                        case 'noise_pattern':
                            $noisePatterns[] = $rule->pattern_from;
                            break;
                        case 'preserve_acronym':
                            $preserveAcronyms[] = $rule->pattern_from;
                            break;
                    }
                }

                return [
                    'artist_variants' => $artistVariants,
                    'track_variants' => $trackVariants,
                    'noise_patterns' => $noisePatterns,
                    'preserve_acronyms' => $preserveAcronyms,
                ];
            });
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Extract the primary artist from a multi-artist string.
     *
     * Full artist strings like "The Lantis, Kunto Aji" or "Icona Pop feat. Charli XCX"
     * return 0 results from the iTunes search API because the feature token poisons
     * the AND-matching term. Searches must use only the primary artist.
     */
    public function extractPrimaryArtist(string $artist): string
    {
        $parts = preg_split('/\s*[,&]\s*|\s+(?:and|feat\.?|featuring|ft\.?|vs\.?|x)\s+/i', trim($artist));

        if (! is_array($parts) || $parts === []) {
            return trim($artist);
        }

        return trim($parts[0]);
    }

    /**
     * Extract the version type from a track title (e.g., 'remix', 'radio_edit', 'acoustic', 'live', 'clean', 'original').
     */
    public function detectVersionType(string $title): string
    {
        $lower = mb_strtolower($title);

        if (str_contains($lower, 'remix')) {
            return 'remix';
        }
        if (str_contains($lower, 'radio edit') || str_contains($lower, 'radio mix')) {
            return 'radio_edit';
        }
        if (str_contains($lower, 'acoustic') || str_contains($lower, 'unplugged')) {
            return 'acoustic';
        }
        if (str_contains($lower, 'live')) {
            return 'live';
        }
        if (str_contains($lower, 'clean')) {
            return 'clean';
        }
        if (str_contains($lower, 'extended')) {
            return 'extended';
        }

        return 'original';
    }

    /**
     * Extract the base canonical title by removing version tags and feature additions.
     * Example: "Die For You (Remix)" -> "Die For You"
     * Example: "Die For You (feat. Ariana Grande)" -> "Die For You"
     * Example: "Don't Worry About Me (T. Williams Remix)" -> "Don't Worry About Me"
     */
    public function extractBaseTitle(string $title): string
    {
        // Strip parenthetical version tags: (Remix), (Radio Edit), (feat. ...), [Extended Mix]
        $base = (string) preg_replace('/\s*[\(\[](remix|radio edit|acoustic|live|clean|extended|feat\.?|ft\.?).*?[\)\]]/i', '', $title);
        // Strip named-remix forms: "(T. Williams Remix)", "[Ariana Grande Remix]", "- Remix"
        $base = (string) preg_replace('/\s*[\(\[]([^\(\]\)\[]+?)\s+remix[\)\]]/i', '', $base);
        // Strip trailing "- Remix" or "- Radio Edit"
        $base = (string) preg_replace('/\s*-\s*(remix|radio edit|acoustic|live|clean|extended).*$/i', '', $base);

        $base = trim($base);

        return ! empty($base) ? $base : $title;
    }
}
