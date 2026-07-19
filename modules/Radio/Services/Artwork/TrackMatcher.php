<?php

namespace Modules\Radio\Services\Artwork;

/**
 * Scores how well a search-track string matches an iTunes result track name.
 *
 * Scoring:
 *   15  – exact normalised match
 *   12  – exact after stripping spaces (handles "KuCinta" vs "Ku Cinta")
 *   10  – result starts with search term (result has extra words — e.g. "Remix")
 *    8  – search starts with result / no-space substring
 *    5  – substring with penalty for unwanted suffixes (remix/live/etc)
 *    4  – similar_text ≥ 88 % similarity
 *
 * A score of 0 means no match.
 */
class TrackMatcher
{
    /** Version/variant suffixes that penalise a match. */
    private const VARIANT_SUFFIXES = [
        'remix', 'extended', 'edit', 'version', 'radio', 'acoustic', 'live', 'demo', 'instrumental',
    ];

    public function __construct(private readonly TextNormalizer $normalizer) {}

    /**
     * @return array{match: bool, score: int}
     */
    public function match(string $searchTrack, string $resultTrack): array
    {
        $norm = fn (string $s): string => $this->normalizer->normalize($s);

        $normSearch = $norm($searchTrack);
        $normResult = $norm($resultTrack);

        // ── Exact ────────────────────────────────────────────────────────
        if ($normResult === $normSearch) {
            return ['match' => true, 'score' => 15];
        }

        // ── No-space exact (e.g. "Kucinta" vs "Ku Cinta") ──────────────
        $searchNoSpace = str_replace(' ', '', $normSearch);
        $resultNoSpace = str_replace(' ', '', $normResult);

        if ($searchNoSpace === $resultNoSpace) {
            return ['match' => true, 'score' => 12];
        }

        // ── Result starts with search (result has extra suffix like "Remix")
        if (stripos($normResult, $normSearch) === 0) {
            $score = 10;

            if (strlen($normSearch) > 3) {
                $score -= $this->variantPenalty($normResult, $normSearch, 5);
            }

            return ['match' => true, 'score' => max(1, $score)];
        }

        // ── Search starts with result (search has extra qualifier)
        if (stripos($normSearch, $normResult) === 0) {
            return ['match' => true, 'score' => 8];
        }

        // ── No-space substring ───────────────────────────────────────────
        if (
            stripos($resultNoSpace, $searchNoSpace) !== false
            || stripos($searchNoSpace, $resultNoSpace) !== false
        ) {
            return ['match' => true, 'score' => 8];
        }

        // ── Substring with variant penalty ───────────────────────────────
        if (stripos($normResult, $normSearch) !== false) {
            $score = 5 - $this->variantPenalty($normResult, $normSearch, 8);

            return ['match' => $score > 0, 'score' => max(0, $score)];
        }

        // ── Word-level: ≥50 % of search words found in result ───────────
        $wordResult = $this->matchByWords($normSearch, $normResult);

        if ($wordResult['match']) {
            return $wordResult;
        }

        // ── Similarity fallback ──────────────────────────────────────────
        if (strlen($normSearch) >= 3 && strlen($normResult) >= 3) {
            similar_text($normSearch, $normResult, $percent);

            if ($percent >= 88.0) {
                return ['match' => true, 'score' => 4];
            }
        }

        return ['match' => false, 'score' => 0];
    }

    /**
     * Simpler match used by the artist-lookup fallback path.
     * Does not require a score — just a boolean pass/fail.
     */
    public function matchSimple(string $searchTrack, string $resultTrack): bool
    {
        $norm = fn (string $s): string => $this->normalizer->normalizeTrack($s);

        $normSearch = $norm($searchTrack);
        $normResult = $norm($resultTrack);

        if (
            $normResult === $normSearch
            || stripos($normResult, $normSearch) !== false
            || stripos($normSearch, $normResult) !== false
        ) {
            return true;
        }

        if (strlen($normSearch) >= 3 && strlen($normResult) >= 3) {
            similar_text($normSearch, $normResult, $percent);

            if ($percent >= 88.0) {
                return true;
            }
        }

        return false;
    }

    // ── Private helpers ───────────────────────────────────────────────────────

    /**
     * @return array{match: bool, score: int}
     */
    private function matchByWords(string $searchTrack, string $resultTrack): array
    {
        $searchWords = array_values(array_filter(explode(' ', $searchTrack), fn ($w) => strlen($w) > 2));
        $resultWords = array_values(array_filter(explode(' ', $resultTrack), fn ($w) => strlen($w) > 2));

        if (count($searchWords) === 0 || count($resultWords) === 0) {
            return ['match' => false, 'score' => 0];
        }

        $matched = 0;

        foreach ($searchWords as $sw) {
            foreach ($resultWords as $rw) {
                if ($sw === $rw || stripos($rw, $sw) !== false || stripos($sw, $rw) !== false) {
                    $matched++;
                    break;
                }
            }
        }

        $ratio = $matched / count($searchWords);

        if ($ratio >= 0.5) {
            return ['match' => true, 'score' => (int) (8 * $ratio)];
        }

        return ['match' => false, 'score' => 0];
    }

    /**
     * Returns a score penalty when the result contains a variant suffix that
     * the search term does not. Prevents "Photograph (Acoustic)" from
     * winning over "Photograph" when we searched for the original.
     */
    private function variantPenalty(string $resultTrack, string $searchTrack, int $penalty): int
    {
        foreach (self::VARIANT_SUFFIXES as $suffix) {
            if (
                stripos($resultTrack, $suffix) !== false
                && stripos($searchTrack, $suffix) === false
            ) {
                return $penalty;
            }
        }

        return 0;
    }
}
