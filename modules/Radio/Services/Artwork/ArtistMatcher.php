<?php

namespace Modules\Radio\Services\Artwork;

/**
 * Scores how well a search-artist string matches an iTunes result artist.
 *
 * Scoring (higher = better match):
 *   20  – exact normalised match
 *   18  – exact fuzzy match (digit/letter swaps tolerated)
 *   10+ – primary artist found in result (multi-artist handling)
 *    5  – substring / word-level partial match
 *    4  – similar_text ≥ 85 % similarity
 *
 * A score of 0 means no match.
 */
class ArtistMatcher
{
    public function __construct(private readonly TextNormalizer $normalizer) {}

    /**
     * @return array{match: bool, score: int}
     */
    public function match(string $searchArtist, string $resultArtist, string $originalArtist): array
    {
        $norm = fn (string $s): string => $this->normalizer->normalize($s);
        $fuzzy = fn (string $s): string => $this->normalizer->fuzzyNormalize($s);

        $normSearch = $norm($searchArtist);
        $fuzzySearch = $fuzzy($searchArtist);
        $normResult = $norm($resultArtist);
        $fuzzyResult = $fuzzy($resultArtist);

        // ── Exact matches ──────────────────────────────────────────────────
        if ($normResult === $normSearch) {
            return ['match' => true, 'score' => 20];
        }

        if ($fuzzyResult === $fuzzySearch) {
            return ['match' => true, 'score' => 18];
        }

        // ── Multi-artist: check each primary artist from the original string
        $primaryArtists = $this->normalizer->extractPrimaryArtists($originalArtist);

        if (! empty($primaryArtists)) {
            $matchedCount = 0;

            foreach ($primaryArtists as $primary) {
                if (empty($primary['normalized'])) {
                    continue;
                }

                $normalMatch = stripos($normResult, $primary['normalized']) !== false
                    || stripos($primary['normalized'], $normResult) !== false;

                $fuzzyMatch = stripos($fuzzyResult, $primary['fuzzy']) !== false
                    || stripos($primary['fuzzy'], $fuzzyResult) !== false;

                if ($normalMatch || $fuzzyMatch) {
                    $matchedCount++;
                }
            }

            if ($matchedCount > 0) {
                // First primary artist must be the lead
                $firstNorm = $primaryArtists[0]['normalized'];
                $firstFuzzy = $primaryArtists[0]['fuzzy'];

                if (
                    stripos($normResult, $firstNorm) !== false
                    || stripos($fuzzyResult, $firstFuzzy) !== false
                ) {
                    $score = 5 + ($matchedCount * 5);

                    if ($matchedCount === count($primaryArtists)) {
                        $score += 5; // bonus for all artists matched
                    }

                    return ['match' => true, 'score' => $score];
                }
            }
        }

        // ── Substring / word-level partial ───────────────────────────────
        if (
            stripos($normResult, $normSearch) !== false
            || stripos($normSearch, $normResult) !== false
            || stripos($fuzzyResult, $fuzzySearch) !== false
            || stripos($fuzzySearch, $fuzzyResult) !== false
        ) {
            return ['match' => true, 'score' => 5];
        }

        // No-space comparison (e.g. "Krisdayanti" vs "Kris Dayanti")
        $searchNoSpace = str_replace(' ', '', $normSearch);
        $resultNoSpace = str_replace(' ', '', $normResult);

        if (
            $searchNoSpace === $resultNoSpace
            || stripos($resultNoSpace, $searchNoSpace) !== false
            || stripos($searchNoSpace, $resultNoSpace) !== false
        ) {
            return ['match' => true, 'score' => 5];
        }

        // Word-level: ≥70 % of search words found in result
        $searchWords = array_filter(explode(' ', $normSearch), fn ($w) => strlen($w) > 2);
        $resultWords = array_filter(explode(' ', $normResult), fn ($w) => strlen($w) > 2);

        if (count($searchWords) > 0 && count($resultWords) > 0) {
            $matched = 0;

            foreach ($searchWords as $sw) {
                foreach ($resultWords as $rw) {
                    if ($sw === $rw || stripos($rw, $sw) !== false || stripos($sw, $rw) !== false) {
                        $matched++;
                        break;
                    }
                }
            }

            if ($matched >= ceil(count($searchWords) * 0.7)) {
                return ['match' => true, 'score' => 5];
            }
        }

        // ── Similarity fallback ──────────────────────────────────────────
        if (strlen($normSearch) >= 3 && strlen($normResult) >= 3) {
            similar_text($normSearch, $normResult, $percent);

            if ($percent >= 85.0) {
                return ['match' => true, 'score' => 4];
            }
        }

        return ['match' => false, 'score' => 0];
    }

    /**
     * Find and score artist candidates from a list of iTunes artist results.
     *
     * @param  array<int, array<string, mixed>>  $artistResults
     * @return array<int, array{result: array<string, mixed>, score: int, type: string}>
     */
    public function findCandidates(string $searchArtist, array $artistResults): array
    {
        $norm = fn (string $s): string => $this->normalizer->normalize($s);
        $fuzzy = fn (string $s): string => $this->normalizer->fuzzyNormalize($s);

        $normSearch = $norm($searchArtist);
        $fuzzySearch = $fuzzy($searchArtist);
        $candidates = [];

        foreach ($artistResults as $result) {
            $foundName = $result['artistName'] ?? '';
            $normFound = $norm($foundName);
            $fuzzyFound = $fuzzy($foundName);

            if ($normFound === $normSearch) {
                $candidates[] = ['result' => $result, 'score' => 20, 'type' => 'exact'];
            } elseif ($fuzzyFound === $fuzzySearch) {
                $candidates[] = ['result' => $result, 'score' => 15, 'type' => 'fuzzy'];
            } elseif (strlen($normFound) >= 3 && strlen($normSearch) >= 3) {
                similar_text($normFound, $normSearch, $percent);

                if ($percent >= 85.0) {
                    $candidates[] = ['result' => $result, 'score' => 8, 'type' => 'similarity'];
                }
            }
        }

        usort($candidates, fn ($a, $b) => $b['score'] - $a['score']);

        return $candidates;
    }
}
