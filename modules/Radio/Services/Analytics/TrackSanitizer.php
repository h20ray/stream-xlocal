<?php

namespace Modules\Radio\Services\Analytics;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Modules\Radio\Models\RadioSanitizationRule;

class TrackSanitizer
{
    /**
     * Cache key used for dynamic sanitization rules.
     */
    public const CACHE_KEY = 'radio_sanitization_rules_cached';

    /**
     * Flush the cached sanitization rules.
     */
    public static function flushCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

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
     * Regex patterns for broadcast and player prefix clutter.
     *
     * @var list<string>
     */
    protected array $broadcastJunkPatterns = [
        // 1. Station prefixed with broadcast tag e.g. "[Station] - Now Playing:" or "Now Playing on Station:"
        '/^(?:\[?[^\]\-\:\|]{2,35}\]?\s*[\-\:\|\~]\s*)?(?:now\s+playing|now\s+on\s+air|currently\s+playing|playing\s+now|now\s+streaming|streaming\s+now|currently\s+on\s+air|sedang\s+diputar|sedang\s+tayang|on\s+air|playing|song|track|music|lagu|np|n\.p\.)\s*(?:on\s+[^:\-\|\~]{2,35})?\s*[:\-\~\|\.]+\s*/iu',
        // 2. Direct broadcast prefixes with colon, hyphen, tilde or pipe delimiter and flexible whitespace
        '/^(?:now\s+playing|now\s+on\s+air|currently\s+playing|currently\s+on\s+air|now\s+streaming|streaming\s+now|sedang\s+diputar|sedang\s+tayang|playing|on\s+air|song|track|music|lagu|np|n\.p\.)\s*[:\-\~\|\.]+\s*/iu',
        // 3. Trailing stream branding e.g. " - Listen live on...", " - Streaming on..."
        '/\s*[\-\|\~]\s*(?:listen|stream|streaming|tune in)\s+(?:live\s+)?(?:on|at)\s+[^$\n]+/iu',
    ];

    /**
     * Tags to strip from raw metadata.
     *
     * @var list<string>
     */
    protected array $noisePatterns = [
        '/\s*[\(\[]official\s+(video|audio|music\s+video|lyric\s+video|hd)[\)\]]/iu',
        '/\s*[\(\[]lyric\s+video[\)\]]/iu',
        '/\s*[\(\[]hd[\)\]]/iu',
        '/\s*[\(\[]hq[\)\]]/iu',
        '/\s*[\(\[]mv[\)\]]/iu',
        '/\s*[\(\[]4k[\)\]]/iu',
        '/\s*-\s*official\s+(?:video|audio)/iu',
        '/\s*[\(\[]\s*\balb(?:\.\s*|um\b|\b)[^)\]]*[\)\]]/iu',
        '/\s*[\(\[]\s*\bost(?:\.\s*|\b)[^)\]]*[\)\]]/iu',
        '/\s*[\(\[]\s*\bsingle\b(?:\s+[\'’]?\d{2,4})?\s*[\)\]]/iu',
        '/\s*[\(\[]\s*\brec\.\s*[^)\]]*[\)\]]/iu',
        '/\s*[\(\[]\s*\brel\.\s*[^)\]]*[\)\]]/iu',
        '/\s*[\(\[]\s*(?:explicit|clean)(?:\s+version)?\s*[\)\]]/iu',
        '/\s*[\(\[]\s*(?:(?:19|20)\d{2}\s+)?remaster(?:ed)?(?:\s+(?:19|20)\d{2})?\s*[\)\]]/iu',
        '/\s*-\s*(?:(?:19|20)\d{2}\s+)?remaster(?:ed)?(?:\s+(?:19|20)\d{2})?\b/iu',
        '/\s*[\(\[]\s*[\'’]?(?:19|20)\d{2}\s*[\)\]]/iu',
        // Radio automation / playout cue: a duration followed by a dot/space-joined chain of
        // station category tokens (genre/mood) and an optional glued release year. The tail is a
        // bounded vocabulary, so a genuine version qualifier after the duration (e.g. "Slow Remix",
        // "Live", "Radio Edit") is never swallowed — distinct versions must stay distinct chart rows.
        // e.g. "(0.20.M.pop Indo)2023", "(0.15.F.Dangdut)", "[0.20 Slow]"
        '/\s*[\(\[]\s*(?:intro\s+)?\d{1,2}[\.:]\d{2}(?:\s*[\s\.\-]+[MFSU]?\.?\s*(?:pop|dangdut|koplo|barat|indo|hits|slow|melayu|mandarin|k-?pop|j-?pop))+[\)\]]\s*(?:[\'’]?(?:19|20)\d{2}\b)?/iu',
        // Bare duration cue with no trailing category text e.g. "(0.20)", "(0:20)", "(Intro 0:15)"
        '/\s*[\(\[]\s*(?:intro\s*)?\d{1,2}[\.:]\d{2}\s*[\)\]]\s*(?:[\'’]?(?:19|20)\d{2}\b)?/iu',
        // Duration prefix that precedes a preserved version qualifier, e.g. "(0.15 Slow Remix)" -> "(Slow Remix)"
        '/(?<=[\(\[])\s*(?:intro\s+)?\d{1,2}[\.:]\d{2}\s*[\s\.\-]*(?=[^\)\]]*\b(?:remix|radio\s+edit|radio\s+mix|club\s+mix|acoustic|unplugged|extended|live|clean|instrumental|karaoke|feat\.?|ft\.?|version)\b)/iu',
        // Playout cue markers that carry an explicit time e.g. "(Intro 0:15)", "(Intro 15s)", "(Fade 5s)"
        '/\s*[\(\[]\s*(?:intro|outro|cold\s+end|hot\s+end|fade(?:\s+(?:in|out))?)\s*[:\-]?\s*\d{1,2}(?:[\.:]\d{2}|\s*s(?:ec)?)?\s*[\)\]]/iu',
        // Unambiguous bare playout markers e.g. "(Cold End)", "(Fade Out)". Bare "(Intro)",
        // "(Outro)" or "(Fade)" are left untouched — they often carry real album-cut meaning.
        '/\s*[\(\[]\s*(?:cold\s+end|hot\s+end|fade\s+(?:in|out))\s*[\)\]]/iu',
        // Station library rotation & category tags e.g. "(M.Pop Indo)2023", "(Pop Indo)", "(Dangdut Koplo)"
        '/\s*[\(\[]\s*(?:[MFSU]\.\s*)?(?:pop\s+indo|indo\s+pop|dangdut(?:\s+koplo)?|pop\s+barat|barat(?!\s*(?:daya|laut))\b|indo\s+hits|asia\s+pop|k-?pop\b|j-?pop\b|mandarin|melayu|slow)\s*[\)\]]\s*(?:[\'’]?(?:19|20)\d{2}\b)?/iu',
        // Glued release year immediately following a closing bracket e.g. "Song (Live)2023" -> "Song (Live)"
        '/(?<=[\)\]])\s*[\'’]?(?:19|20)\d{2}\b/iu',
    ];

    /**
     * Strip broadcast clutter and player prefixes (e.g. "Now Playing:", "Now On Air :", "Sedang Diputar:").
     */
    public function stripBroadcastJunk(string $text): string
    {
        $text = trim($text);

        foreach ($this->broadcastJunkPatterns as $pattern) {
            $text = (string) preg_replace($pattern, '', $text);
        }

        return trim($text);
    }

    /**
     * Sanitize raw title and artist metadata into clean presentation format.
     *
     * @return array{title: string, artist: string}
     */
    public function sanitize(string $title, string $artist): array
    {
        $cleanTitle = $this->stripNoise($this->stripBroadcastJunk($title));
        $cleanArtist = $this->normalizeArtistSeparators($this->stripNoise($this->stripBroadcastJunk($artist)));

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
     *
     * Note: broadcast junk (e.g. "Now Playing:") is NOT stripped here — callers
     * apply stripBroadcastJunk() explicitly first (see sanitize()), so a direct
     * stripNoise() call never truncates a genuine title that happens to contain
     * "- Listen live on..."-style text.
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
     * @return array{artist_variants?: array<string, string>, track_variants?: array<string, string>, noise_patterns?: list<string>, preserve_acronyms?: list<string>, content_type_overrides?: array<string, string>}
     */
    protected function getDynamicRules(): array
    {
        try {
            return Cache::remember(self::CACHE_KEY, now()->addHours(24), function () {
                if (! Schema::hasTable('radio_sanitization_rules')) {
                    return [];
                }

                $rules = RadioSanitizationRule::active()->get();

                $artistVariants = [];
                $trackVariants = [];
                $noisePatterns = [];
                $preserveAcronyms = [];
                $contentTypeOverrides = [];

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
                        case 'content_type_override':
                            $contentTypeOverrides[$rule->pattern_from] = (string) $rule->replacement_to;
                            break;
                    }
                }

                return [
                    'artist_variants' => $artistVariants,
                    'track_variants' => $trackVariants,
                    'noise_patterns' => $noisePatterns,
                    'preserve_acronyms' => $preserveAcronyms,
                    'content_type_overrides' => $contentTypeOverrides,
                ];
            });
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Check if a track or artist has a persistent content type override rule.
     */
    public function getContentTypeOverride(string $title, string $artist): ?string
    {
        $rules = $this->getDynamicRules();
        $overrides = $rules['content_type_overrides'] ?? [];
        if ($overrides === []) {
            return null;
        }

        $cleanTitle = mb_strtolower(trim($title));
        $cleanArtist = mb_strtolower(trim($artist));

        if ($cleanArtist !== '') {
            $pairKey = "{$cleanTitle}|{$cleanArtist}";
            if (isset($overrides[$pairKey])) {
                return $overrides[$pairKey];
            }
        }

        if ($cleanTitle !== '' && isset($overrides[$cleanTitle])) {
            return $overrides[$cleanTitle];
        }

        return null;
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
