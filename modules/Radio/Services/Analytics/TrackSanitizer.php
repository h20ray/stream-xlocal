<?php

namespace Modules\Radio\Services\Analytics;

class TrackSanitizer
{
    /**
     * Acronyms and special tokens that should remain UPPERCASE.
     *
     * @var list<string>
     */
    protected array $preserveUppercase = [
        'DJ', 'MC', 'UK', 'USA', 'II', 'III', 'IV', 'VI', 'VII', 'VIII', 'IX', 'X',
        'EDM', 'EP', 'LP', 'VIP', 'VIP', 'ID', 'VIP', 'VIP',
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
        $cleanArtist = $this->stripNoise(trim($artist));

        // Strip redundant artist prefix if title is formatted as "Artist - Title"
        if (preg_match('/^(.+?)\s*-\s*(.+)$/u', $cleanTitle, $matches)) {
            $prefix = trim($matches[1]);
            $suffix = trim($matches[2]);

            if (! empty($cleanArtist) && mb_strtolower($prefix) === mb_strtolower($cleanArtist)) {
                $cleanTitle = $suffix;
            } elseif (empty($cleanArtist) || in_array(mb_strtolower($cleanArtist), ['unknown', 'offline', 'unknown artist'], true)) {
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
     * Strip metadata noise (e.g. "(Official Video)", "[HD]").
     */
    public function stripNoise(string $text): string
    {
        foreach ($this->noisePatterns as $pattern) {
            $text = (string) preg_replace($pattern, '', $text);
        }

        // Clean extra whitespace
        return (string) preg_replace('/\s+/', ' ', trim($text));
    }

    /**
     * Apply smart title casing if the string is ALL CAPS or all lowercase.
     */
    public function formatCasing(string $text): string
    {
        if (empty($text)) {
            return $text;
        }

        // Check if string is ALL CAPS or all lowercase
        $isUppercase = (mb_strtoupper($text) === $text && preg_match('/[A-Z]/', $text));
        $isLowercase = (mb_strtolower($text) === $text && preg_match('/[a-z]/', $text));

        if (! $isUppercase && ! $isLowercase) {
            return $text; // Already mixed casing, preserve as-is
        }

        // Convert to Title Case
        $words = explode(' ', mb_strtolower($text));
        $formattedWords = [];

        foreach ($words as $index => $word) {
            $upperWord = mb_strtoupper($word);

            // Check preserve list
            if (in_array($upperWord, $this->preserveUppercase, true)) {
                $formattedWords[] = $upperWord;

                continue;
            }

            // Handle feature tokens like "feat.", "ft.", "vs."
            if (in_array($word, ['feat', 'feat.', 'ft', 'ft.', 'vs', 'vs.'], true)) {
                $formattedWords[] = ($word === 'vs' || $word === 'vs.') ? 'vs.' : 'feat.';

                continue;
            }

            // Standard Title Case (capitalize first letter even if preceded by punctuation like "(" or "[")
            $formattedWords[] = preg_replace_callback('/[a-zA-Z]/', fn ($m) => mb_strtoupper($m[0]), $word, 1);
        }

        return implode(' ', $formattedWords);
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
     */
    public function extractBaseTitle(string $title): string
    {
        // Strip parenthetical version tags: (Remix), (Radio Edit), (feat. ...), [Extended Mix]
        $base = (string) preg_replace('/\s*[\(\[](remix|radio edit|acoustic|live|clean|extended|feat\.?|ft\.?).*?[\)\]]/i', '', $title);
        // Strip trailing "- Remix" or "- Radio Edit"
        $base = (string) preg_replace('/\s*-\s*(remix|radio edit|acoustic|live|clean|extended).*$/i', '', $base);

        $base = trim($base);

        return ! empty($base) ? $base : $title;
    }
}
