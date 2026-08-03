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
        'SPOT', 'ADLIB', 'COMMERCIAL', 'IKLAN', 'SPONSOR', 'BAPENDA', 'ADS', 'ADVERT', 'OPTIK', 'SPONSORSHIP',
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
     * Classify incoming radio metadata into a content type.
     *
     * Returns one of: 'song', 'station_id', 'ad_spot', 'promo', 'sweeper', 'cue_code', 'unknown'
     */
    public function classify(string $title, string $artist, ?string $stationName = null): string
    {
        $cleanTitle = trim($title);
        $cleanArtist = trim($artist);
        $upperTitle = mb_strtoupper($cleanTitle);
        $upperArtist = mb_strtoupper($cleanArtist);
        $combined = $upperArtist.' '.$upperTitle;

        // 1. Generic / Offline check
        if (empty($cleanTitle) || in_array($upperTitle, ['OFFLINE', 'UNKNOWN', 'STATION STREAM'], true)) {
            return 'unknown';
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

        foreach ($this->stationIdKeywords as $keyword) {
            if (str_contains($upperTitle, $keyword) || str_contains($upperArtist, $keyword)) {
                return 'station_id';
            }
        }

        // 4. Sweeper / Jingle Check (e.g., "FEMAL - SWEEPER TAGLINE VS MID MALE-FEMALE")
        foreach ($this->sweeperKeywords as $keyword) {
            if (str_contains($combined, $keyword)) {
                return 'sweeper';
            }
        }

        // 5. Promo Check (e.g., "PC PROMO CAPT EDA")
        foreach ($this->promoKeywords as $keyword) {
            if (str_contains($combined, $keyword)) {
                return 'promo';
            }
        }

        // 6. Ad / Spot Check (e.g., "SPOTBAPENDA DKI VS PEMBEBASAN POKOK 2026")
        foreach ($this->adKeywords as $keyword) {
            if (str_contains($combined, $keyword)) {
                return 'ad_spot';
            }
        }

        // 7. Identical Artist & Title Check (e.g., Title & Artist both set to "SPOTBAPENDA DKI...")
        if ($upperTitle === $upperArtist && strlen($upperTitle) > 3) {
            return 'ad_spot';
        }

        // Default: Music Track
        return 'song';
    }
}
