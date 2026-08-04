<?php

namespace Modules\Radio\Contracts;

interface LyricsProviderContract
{
    /**
     * Fetch the lyrics for a song.
     *
     * @param  string  $stationSlug  Station slug, used by providers that resolve lyrics
     *                               through a station-scoped endpoint (e.g. production mirror).
     */
    public function fetch(string $title, string $artist, ?string $apiKey = null, ?string $stationSlug = null): ?string;
}
