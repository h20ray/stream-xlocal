<?php

namespace Modules\Radio\Services\Analytics;

class ContentClassifier
{
    /**
     * Keywords indicating a Commercial Spot / Ad.
     *
     * @var list<string>
     */
    protected array $adKeywords = [
        'SPOT', 'ADLIB', 'COMMERCIAL', 'IKLAN', 'SPONSOR', 'BAPENDA', 'SPOTBAPENDA', 'ADS', 'ADVERT', 'OPTIK', 'SPONSORSHIP', 'LOKET', 'SCREEN',
    ];

    /**
     * Keywords indicating a Station Promo.
     *
     * @var list<string>
     */
    protected array $promoKeywords = [
        'PROMO', 'PROMOTION', 'CONTEST', 'QUIZ', 'GIVEAWAY', 'CAPT',
    ];

    /**
     * Keywords indicating a Sweeper / Jingle / Station Bumper / Talk Cut.
     *
     * @var list<string>
     */
    protected array $sweeperKeywords = [
        'SWEEPER', 'TAGLINE', 'STATION ID', 'JINGLE', 'VOICEOVER', 'BUMPER', 'IDENT',
        'TALK', 'INTRO', 'OUTRO', 'BED', 'LINER', 'STATION IDENT', 'STATION TAG',
        'DRY MALE', 'DRY FEMALE', 'MID MALE', 'BEST CUT', 'VERSI SHORT', 'VERSI PROMO', 'VERSI JINGLE', 'VERSI IDENT', 'STUDIO CUT', 'TALKSHOW', 'AIR CHECK',
    ];

    /**
     * Keywords indicating generic station branding or slogans.
     *
     * @var list<string>
     */
    protected array $stationIdKeywords = [
        'HIT MUSIC STATION', 'RADIO', 'OFFLINE', 'STATION STREAM', 'LIVE STREAM', 'PRAMBORS',
    ];

    /**
     * Keywords indicating a News Bulletin / Talk Segment.
     *
     * Deliberately excludes match-broadcast markers (VS, VERSUS, MATCH, LIVE)
     * because those appear inside real song titles ("Match My Freak", "Us vs
     * Them") and even in artist credits ("Anjunadeep vs…"). Match-broadcast
     * detection is handled by matchLiveKeywords() with a stricter pattern.
     *
     * @var list<string>
     */
    protected array $newsKeywords = [
        'INSERT NEWS', 'BREAKING', 'HEADLINE', 'BERITA', 'NEWS UPDATE', 'NEWS FLASH',
    ];

    /**
     * Match-broadcast markers. Only routed through the iTunes-contested path so
     * real songs containing "vs"/"versus" ("Us vs Them") are never swept into
     * news, while genuine live-game labels ("Pot Chelsea vs. Ac Milan") fall
     * back to news when iTunes has no catalog hit.
     *
     * @var list<string>
     */
    protected array $matchMarkers = [
        'VS', 'VS.', 'VERSUS',
    ];

    public function __construct(
        protected ItunesTrackLookup $trackLookup,
        protected ?TrackSanitizer $sanitizer = null,
    ) {
        $this->sanitizer ??= app(TrackSanitizer::class);
    }

    /**
     * Classify incoming radio metadata into a content type.
     *
     * Returns one of: 'song', 'station_id', 'ad_spot', 'promo', 'sweeper', 'cue_code', 'news', 'unknown'
     */
    public function classify(string $title, string $artist, ?string $stationName = null): string
    {
        $cleanTitle = trim($title);
        $cleanArtist = trim($artist);
        $upperTitle = mb_strtoupper($cleanTitle);
        $upperArtist = mb_strtoupper($cleanArtist);

        // 1. Generic / Offline check
        if (empty($cleanTitle) || in_array($upperTitle, ['OFFLINE', 'UNKNOWN', 'STATION STREAM'], true)) {
            return 'unknown';
        }

        // 2. Persistent Content Type Override / Exclude check
        if ($override = $this->sanitizer->getContentTypeOverride($cleanTitle, $cleanArtist)) {
            return $override;
        }

        // 2. Automation Cue Code / Numeric ID Check (e.g. Title: MUDE, Artist: 001)
        if (
            preg_match('/^\d+$/', $cleanArtist)
            || preg_match('/^\d+$/', $cleanTitle)
            || preg_match('/^(CUE|ID|TRACK|FILE|ITEM)_\d+$/i', $cleanTitle)
            || (strlen($cleanTitle) <= 4 && preg_match('/^\d{3,4}$/', $cleanArtist))
        ) {
            return 'cue_code';
        }

        // 3. Station Branding / Slogan Match (e.g. "Indonesia No.1 Hit Music Station" / "PRAMBORS")
        if ($stationName !== null && ! empty($stationName)) {
            $upperStation = mb_strtoupper(trim($stationName));
            if ($upperArtist === $upperStation || $upperTitle === $upperStation) {
                return 'station_id';
            }
        }

        // 4. Automation keyword match against the ARTIST field. Automation codes
        //    travel in the artist (e.g. "SWEEPER TAGLINE VS MID MALE",
        //    "SPOT BAPENDA DKI"); a hit here is decisive. Matching the artist
        //    with word boundaries prevents real songs whose titles contain
        //    keyword substrings (TALKING, RADIOACTIVE, SPOTLIGHT, IDENTITY,
        //    BED, RADIO) from being swept into non-song buckets. The match
        //    markers (VS / VERSUS) are deliberately NOT decisive here — they
        //    also appear in real song credits ("Anjunadeep vs…").
        $keywordType = $this->matchAutomationKeywords($upperArtist);

        // 5. Contested title-only keyword hit. The keyword lives in the title
        //    but not the artist (e.g. title "BED" / artist "NICKI MINAJ", or
        //    title "SWEEPER TAGLINE" / artist "AUTOMATION CUT"). Ask iTunes
        //    whether the pair is a real song before falling back to the keyword
        //    verdict; the 24h shared pool cache absorbs repeat hits. Match
        //    markers are also contested: "Pot Chelsea vs. Ac Milan" is a live
        //    game, but "Match My Freak" or "Us vs Them" are real songs.
        if ($keywordType === null) {
            $titleKeywordType = $this->matchAutomationKeywords($upperTitle);

            if ($titleKeywordType === null) {
                $titleKeywordType = $this->matchMatchMarker($upperTitle);
            }

            if ($titleKeywordType !== null) {
                if ($this->trackLookup->lookup($cleanTitle, $cleanArtist) !== null) {
                    return 'song';
                }

                return $titleKeywordType;
            }
        }

        if ($keywordType !== null) {
            return $keywordType;
        }

        // 6. Identical Artist & Title Check. When both fields carry the same
        //    string, the stream is usually labelling a non-song cut — an ad
        //    ("SPOTBAPENDA DKI") or a live segment ("Pot Chelsea vs. Ac Milan").
        //    But identical fields are not decisive on their own, so the result
        //    is contested: an iTunes catalog hit proves it is a real song,
        //    otherwise it is treated as a spot.
        if ($upperTitle === $upperArtist && strlen($upperTitle) > 3) {
            if ($this->trackLookup->lookup($cleanTitle, $cleanArtist) !== null) {
                return 'song';
            }

            return 'ad_spot';
        }

        // Default: Music Track
        return 'song';
    }

    /**
     * Detect a match-broadcast marker (VS / VERSUS) as a contested 'news' hit.
     * Used only in the title-contested path where iTunes still gets to prove a
     * real song first.
     */
    protected function matchMatchMarker(string $field): ?string
    {
        foreach ($this->matchMarkers as $marker) {
            if ($this->keywordPresent($field, $marker)) {
                return 'news';
            }
        }

        return null;
    }

    /**
     * Match automation keywords against a field with word boundaries.
     *
     * Returns the content type of the first matching keyword group, or null when
     * no automation keyword is present.
     *
     * @return string|null One of 'station_id', 'sweeper', 'promo', 'ad_spot', 'news'
     */
    protected function matchAutomationKeywords(string $field): ?string
    {
        if ($field === '') {
            return null;
        }

        $groups = [
            'station_id' => $this->stationIdKeywords,
            'sweeper' => $this->sweeperKeywords,
            'promo' => $this->promoKeywords,
            'ad_spot' => $this->adKeywords,
            'news' => $this->newsKeywords,
        ];

        foreach ($groups as $type => $keywords) {
            foreach ($keywords as $keyword) {
                if ($this->keywordPresent($field, $keyword)) {
                    return $type;
                }
            }
        }

        return null;
    }

    /**
     * Determine whether a keyword is present in a field.
     *
     * Uses a Unicode-aware word-boundary match so plain words (RADIO, BED) or
     * substrings inside longer words (TALKING, SPOTLIGHT, IDENTITY) never
     * trigger automation keywords. Compound automation codes that glue a code
     * to a following word (e.g. SPOT + BAPENDA -> SPOTBAPENDA) are listed
     * explicitly in the keyword lists, since boundary regexes cannot
     * distinguish a glued code from a longer dictionary word.
     */
    protected function keywordPresent(string $field, string $keyword): bool
    {
        // \p{L} makes the boundary Unicode-aware so Indonesian text is matched
        // correctly. Regex is built per keyword; the lists are tiny and the
        // classifier runs once per metadata tick, so this is not a hot path.
        $pattern = '/(?<![\p{L}\p{N}])'.preg_quote($keyword, '/').'(?![\p{L}\p{N}])/u';

        return (bool) preg_match($pattern, $field);
    }
}
