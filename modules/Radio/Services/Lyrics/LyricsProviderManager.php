<?php

namespace Modules\Radio\Services\Lyrics;

use Illuminate\Support\Manager;
use Modules\Radio\Contracts\LyricsProviderContract;

class LyricsProviderManager extends Manager
{
    /**
     * Get the default driver name.
     */
    public function getDefaultDriver(): string
    {
        return 'musixmatch';
    }

    /**
     * Create Musixmatch driver (lewdhutao proxy — no API key required).
     */
    public function createMusixmatchDriver(): LyricsProviderContract
    {
        return new MusixmatchProvider;
    }

    /**
     * Create Chartlyrics driver.
     */
    public function createChartlyricsDriver(): LyricsProviderContract
    {
        return new ChartlyricsProvider;
    }

    /**
     * Create Genius driver.
     */
    public function createGeniusDriver(): LyricsProviderContract
    {
        return new GeniusLyricsProvider;
    }

    /**
     * Create xLocal driver.
     */
    public function createXlocalDriver(): LyricsProviderContract
    {
        return new XLocalProvider;
    }
}
