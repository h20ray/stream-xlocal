<?php

namespace Modules\Radio\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Modules\Radio\Models\RadioNetwork;
use Modules\Radio\Models\RadioStation;

class StationSearchService
{
    public const CACHE_KEY = 'radio:station_search_index:v1';

    private const CACHE_TTL_SECONDS = 300;

    /**
     * Columns held in the cached fuzzy index; a change to any of them invalidates it.
     *
     * @var list<string>
     */
    public const INDEX_ATTRIBUTES = ['name', 'frequency', 'city', 'genre', 'slug', 'search_text', 'deleted_at'];

    /**
     * Upper bounds on user search input, so one request cannot build an oversized query.
     */
    private const MAX_TERM_LENGTH = 100;

    private const MAX_TOKENS = 6;

    /**
     * Indonesian city and region aliases appended to search_text when city matches.
     *
     * @var array<string, string>
     */
    private const CITY_ALIASES = [
        'yogyakarta' => 'jogja diy',
        'surabaya' => 'sby jatim',
        'jakarta' => 'jkt dki jabodetabek',
        'bandung' => 'bdg jabar',
        'semarang' => 'smg jateng',
        'surakarta' => 'solo',
        'makassar' => 'mks sulsel',
        'medan' => 'mdn sumut',
        'denpasar' => 'dps bali',
        'palembang' => 'plg sumsel',
        'malang' => 'mlg jatim',
        'tangerang' => 'tng banten',
        'balikpapan' => 'bpn kaltim',
        'banjarmasin' => 'bjm kalsel',
    ];

    /**
     * Normalize a string to lowercase alphanumeric characters only.
     */
    public static function normalizeCompact(string $value): string
    {
        return (string) preg_replace('/[^a-z0-9]+/', '', strtolower($value));
    }

    /**
     * Build the denormalized search_text string for a radio station.
     */
    public static function buildSearchText(RadioStation $station): string
    {
        $parts = [];

        $addField = static function (?string $value) use (&$parts): void {
            if ($value === null) {
                return;
            }

            $trimmed = trim(strtolower($value));
            if ($trimmed === '') {
                return;
            }

            $parts[] = $trimmed;

            $compact = self::normalizeCompact($trimmed);
            if ($compact !== '' && $compact !== $trimmed) {
                $parts[] = $compact;
            }
        };

        $addField($station->name);
        $addField($station->frequency);
        $addField($station->slug);
        $addField($station->custom_slug);
        $addField($station->city);
        $addField($station->country);
        $addField($station->genre);

        if (is_array($station->tags)) {
            foreach ($station->tags as $tag) {
                if (is_string($tag)) {
                    $addField($tag);
                }
            }
        }

        if ($station->network_id !== null) {
            $networkName = $station->relationLoaded('network')
                ? $station->network?->name
                : RadioNetwork::whereKey($station->network_id)->value('name');

            $addField(is_string($networkName) ? $networkName : null);
        }

        if (is_string($station->city) && trim($station->city) !== '') {
            $lowerCity = strtolower(trim($station->city));
            foreach (self::CITY_ALIASES as $cityKey => $aliases) {
                if (str_contains($lowerCity, $cityKey)) {
                    $parts[] = $aliases;
                }
            }
        }

        return (string) preg_replace('/\s+/', ' ', trim(implode(' ', $parts)));
    }

    /**
     * Flush the cached lightweight station search index.
     */
    public static function flushIndexCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Apply tolerant and fuzzy search filtering and relevance ordering to a RadioStation query.
     *
     * @param  Builder<RadioStation>  $query
     * @return Builder<RadioStation>
     */
    public function applyToQuery(
        Builder $query,
        string $term,
        bool $includeDescription = true,
        bool $enableFuzzyFallback = true,
        ?int $limit = null,
        int $fuzzyThreshold = 5,
    ): Builder {
        $normalizedTerm = trim(mb_substr(trim(strtolower($term)), 0, self::MAX_TERM_LENGTH));

        if ($normalizedTerm === '') {
            return $query;
        }

        $compact = self::normalizeCompact($normalizedTerm);
        $escapedTerm = $this->escapeLike($normalizedTerm);

        // Wildcard safety guard: when term has no alphanumeric characters (e.g. '%' or '_'),
        // fall back strictly to escaped LIKE on name/slug and skip fuzzy fallback.
        if ($compact === '') {
            $query->where(function (Builder $q) use ($escapedTerm): void {
                $q->where('name', 'like', "%{$escapedTerm}%")
                    ->orWhere('slug', 'like', "%{$escapedTerm}%");
            });

            if ($limit !== null && $limit > 0) {
                $query->limit($limit);
            }

            return $query;
        }

        $escapedCompact = $this->escapeLike($compact);
        $tokens = array_slice(preg_split('/\s+/', $normalizedTerm, -1, PREG_SPLIT_NO_EMPTY) ?: [], 0, self::MAX_TOKENS);

        $stage1Filter = function (Builder $q) use ($escapedCompact, $tokens, $includeDescription): void {
            $q->where('search_text', 'like', "%{$escapedCompact}%");

            if ($tokens !== []) {
                $q->orWhere(function (Builder $tokenGroup) use ($tokens, $includeDescription): void {
                    foreach ($tokens as $token) {
                        $escapedToken = $this->escapeLike($token);
                        $compactToken = self::normalizeCompact($token);
                        $escapedCompactToken = $this->escapeLike($compactToken);

                        $tokenGroup->where(function (Builder $fieldGroup) use (
                            $escapedToken,
                            $compactToken,
                            $escapedCompactToken,
                            $includeDescription
                        ): void {
                            $fieldGroup->where('search_text', 'like', "%{$escapedToken}%");

                            if ($compactToken !== '' && $compactToken !== $escapedToken) {
                                $fieldGroup->orWhere('search_text', 'like', "%{$escapedCompactToken}%");
                            }

                            if ($includeDescription) {
                                $fieldGroup->orWhere('description', 'like', "%{$escapedToken}%");
                            }
                        });
                    }
                });
            }
        };

        $fuzzyIds = [];

        if ($enableFuzzyFallback && strlen($compact) >= 3) {
            $idColumn = $query->qualifyColumn('id');
            $stage1Ids = (clone $query)
                ->where($stage1Filter)
                ->limit($fuzzyThreshold)
                ->pluck($idColumn)
                ->all();

            if (count($stage1Ids) < $fuzzyThreshold) {
                $fuzzyIds = $this->findFuzzyCandidateIds($normalizedTerm, $compact, $tokens);
            }
        }

        $idColumn = $query->qualifyColumn('id');

        $query->where(function (Builder $q) use ($stage1Filter, $fuzzyIds, $idColumn): void {
            $q->where($stage1Filter);

            if ($fuzzyIds !== []) {
                $q->orWhereIn($idColumn, $fuzzyIds);
            }
        });

        $this->applyRelevanceOrdering(
            $query,
            $normalizedTerm,
            $escapedTerm,
            $escapedCompact,
            $tokens,
            $includeDescription,
        );

        if ($limit !== null && $limit > 0) {
            $query->limit($limit);
        }

        return $query;
    }

    /**
     * Apply driver-agnostic SQL CASE WHEN relevance ordering.
     *
     * @param  Builder<RadioStation>  $query
     * @param  array<int, string>  $tokens
     */
    private function applyRelevanceOrdering(
        Builder $query,
        string $normalizedTerm,
        string $escapedTerm,
        string $escapedCompact,
        array $tokens,
        bool $includeDescription,
    ): void {
        $cases = [
            'WHEN LOWER(name) = ? THEN 100',
            'WHEN LOWER(name) LIKE ? THEN 80',
            'WHEN LOWER(name) LIKE ? THEN 65',
            'WHEN search_text LIKE ? THEN 55',
        ];

        $bindings = [
            $normalizedTerm,
            "{$escapedTerm}%",
            "%{$escapedTerm}%",
            "%{$escapedCompact}%",
        ];

        if ($tokens !== []) {
            $tokenClauses = [];
            foreach ($tokens as $token) {
                $escapedToken = $this->escapeLike($token);
                $compactToken = self::normalizeCompact($token);

                if ($compactToken !== '' && $compactToken !== $escapedToken) {
                    $tokenClauses[] = '(search_text LIKE ? OR search_text LIKE ?)';
                    $bindings[] = "%{$escapedToken}%";
                    $bindings[] = '%'.$this->escapeLike($compactToken).'%';
                } else {
                    $tokenClauses[] = 'search_text LIKE ?';
                    $bindings[] = "%{$escapedToken}%";
                }
            }

            $cases[] = 'WHEN '.implode(' AND ', $tokenClauses).' THEN 40';
        }

        if ($includeDescription) {
            if ($tokens !== []) {
                $descClauses = [];
                foreach ($tokens as $token) {
                    $escapedToken = $this->escapeLike($token);
                    $descClauses[] = '(search_text LIKE ? OR description LIKE ?)';
                    $bindings[] = "%{$escapedToken}%";
                    $bindings[] = "%{$escapedToken}%";
                }

                $cases[] = 'WHEN '.implode(' AND ', $descClauses).' THEN 10';
            } else {
                $cases[] = 'WHEN description LIKE ? THEN 10';
                $bindings[] = "%{$escapedTerm}%";
            }
        }

        $sql = 'CASE '.implode(' ', $cases).' ELSE 1 END DESC';
        $query->orderByRaw($sql, $bindings);
    }

    /**
     * Find fuzzy-matching station IDs from the cached search index.
     *
     * @param  array<int, string>  $tokens
     * @return array<int, int>
     */
    private function findFuzzyCandidateIds(string $normalizedTerm, string $compact, array $tokens): array
    {
        $index = Cache::remember(self::CACHE_KEY, self::CACHE_TTL_SECONDS, static function (): array {
            return RadioStation::query()
                ->select(['id', 'name', 'frequency', 'city', 'genre', 'slug', 'search_text'])
                ->get()
                ->map(static fn (RadioStation $station): array => [
                    'id' => (int) $station->id,
                    'name' => (string) $station->name,
                    'frequency' => (string) ($station->frequency ?? ''),
                    'city' => (string) ($station->city ?? ''),
                    'genre' => (string) ($station->genre ?? ''),
                    'slug' => (string) $station->slug,
                    'search_text' => (string) ($station->search_text ?? ''),
                ])
                ->all();
        });

        $scored = [];

        foreach ($index as $entry) {
            $score = $this->scoreFuzzyCandidate($entry, $normalizedTerm, $compact, $tokens);
            if ($score > 0) {
                $scored[] = ['id' => $entry['id'], 'score' => $score];
            }
        }

        usort($scored, static fn (array $a, array $b): int => $b['score'] <=> $a['score']);

        return array_column(array_slice($scored, 0, 50), 'id');
    }

    /**
     * Score a cached index entry using subsequence and Levenshtein typo tolerance.
     *
     * @param  array{id: int, name: string, frequency: string, city: string, genre: string, slug: string, search_text: string}  $entry
     * @param  array<int, string>  $tokens
     */
    private function scoreFuzzyCandidate(array $entry, string $normalizedTerm, string $compact, array $tokens): int
    {
        $nameLower = strtolower($entry['name']);
        $compactName = self::normalizeCompact($nameLower);

        if ($compactName === '') {
            return 0;
        }

        $bestScore = 0;

        // 1. Subsequence match on compact name with contiguous-run bonus & density guard
        $subsequenceScore = $this->scoreSubsequence($compact, $compactName, $nameLower);
        if ($subsequenceScore > $bestScore) {
            $bestScore = $subsequenceScore;
        }

        // 2. Levenshtein typo tolerance on compact name
        $compactDistance = $this->allowedLevenshteinDistance(strlen($compact));
        if ($compactDistance > 0 && abs(strlen($compact) - strlen($compactName)) <= $compactDistance) {
            $dist = levenshtein($compact, $compactName);
            if ($dist <= $compactDistance) {
                $bestScore = max($bestScore, 80 - ($dist * 15));
            }
        }

        // 3. Levenshtein typo tolerance on individual name words
        $nameWords = $this->extractAlphanumericWords($nameLower);
        if ($nameWords !== []) {
            foreach ($nameWords as $word) {
                $allowed = $this->allowedLevenshteinDistance(strlen($compact));
                if ($allowed > 0 && abs(strlen($compact) - strlen($word)) <= $allowed) {
                    $dist = levenshtein($compact, $word);
                    if ($dist <= $allowed) {
                        $bestScore = max($bestScore, 70 - ($dist * 15));
                    }
                }
            }

            // Multi-token check: every token must match a name word (exact, substring, or within Levenshtein)
            if (count($tokens) > 1) {
                $allMatched = true;
                $tokenDistSum = 0;

                foreach ($tokens as $token) {
                    $tokenCompact = self::normalizeCompact($token);
                    if ($tokenCompact === '') {
                        continue;
                    }

                    $tokenMatched = false;
                    $allowed = $this->allowedLevenshteinDistance(strlen($tokenCompact));

                    foreach ($nameWords as $word) {
                        if ($word === $tokenCompact || str_contains($word, $tokenCompact)) {
                            $tokenMatched = true;
                            break;
                        }

                        if ($allowed > 0 && abs(strlen($tokenCompact) - strlen($word)) <= $allowed) {
                            $dist = levenshtein($tokenCompact, $word);
                            if ($dist <= $allowed) {
                                $tokenMatched = true;
                                $tokenDistSum += $dist;
                                break;
                            }
                        }
                    }

                    if (! $tokenMatched) {
                        $allMatched = false;
                        break;
                    }
                }

                if ($allMatched) {
                    $bestScore = max($bestScore, 75 - ($tokenDistSum * 10));
                }
            }
        }

        return $bestScore;
    }

    /**
     * Compute subsequence score with contiguous-run bonus and density guard.
     */
    private function scoreSubsequence(string $needle, string $haystack, string $rawNameLower): int
    {
        $needleLen = strlen($needle);
        $haystackLen = strlen($haystack);

        if ($needleLen === 0 || $haystackLen === 0 || $needleLen > $haystackLen) {
            return 0;
        }

        $ni = 0;
        $prevMatchIdx = -2;
        $contiguousRuns = 0;

        for ($hi = 0; $hi < $haystackLen && $ni < $needleLen; $hi++) {
            if ($haystack[$hi] === $needle[$ni]) {
                if ($hi === $prevMatchIdx + 1) {
                    $contiguousRuns++;
                }
                $prevMatchIdx = $hi;
                $ni++;
            }
        }

        if ($ni < $needleLen) {
            return 0;
        }

        $density = $needleLen / max(1, $haystackLen);
        $matchesInitials = $this->matchesWordInitials($needle, $rawNameLower);

        if ($density < 0.45 && ! $matchesInitials) {
            return 0;
        }

        return (int) round(40 + ($density * 30) + ($contiguousRuns * 5) + ($matchesInitials ? 10 : 0));
    }

    /**
     * Check if needle matches the leading initials of words in rawNameLower.
     */
    private function matchesWordInitials(string $needle, string $rawNameLower): bool
    {
        $words = $this->extractAlphanumericWords($rawNameLower);
        if ($words === []) {
            return false;
        }

        $initials = '';
        foreach ($words as $word) {
            $initials .= $word[0];
        }

        return str_contains($initials, $needle);
    }

    /**
     * Extract lowercase alphanumeric words from a string.
     *
     * @return array<int, string>
     */
    private function extractAlphanumericWords(string $value): array
    {
        $parts = preg_split('/[^a-z0-9]+/', $value, -1, PREG_SPLIT_NO_EMPTY);

        return is_array($parts) ? $parts : [];
    }

    /**
     * Maximum allowed Levenshtein edit distance by token length.
     */
    private function allowedLevenshteinDistance(int $length): int
    {
        if ($length >= 6) {
            return 2;
        }

        if ($length >= 4) {
            return 1;
        }

        return 0;
    }

    /**
     * Escape SQL LIKE wildcard characters.
     */
    private function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }
}
