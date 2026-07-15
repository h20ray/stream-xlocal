<?php

namespace Modules\Radio\Contracts;

interface LyricsProviderContract
{
    /**
     * Fetch the lyrics for a song.
     */
    public function fetch(string $title, string $artist, ?string $apiKey = null): ?string;
}
