<?php

namespace Modules\Radio\Services\Artwork;

use Illuminate\Support\Manager;
use Modules\Radio\Contracts\ArtworkResolverContract;

class ArtworkResolverManager extends Manager
{
    /**
     * Get the default driver name.
     */
    public function getDefaultDriver(): string
    {
        return 'itunes';
    }

    /**
     * Create iTunes driver.
     */
    public function createItunesDriver(): ArtworkResolverContract
    {
        return new ItunesArtworkResolver;
    }

    /**
     * Create Last.fm driver.
     */
    public function createLastfmDriver(): ArtworkResolverContract
    {
        return new LastfmArtworkResolver;
    }

    /**
     * Create Spotify driver.
     */
    public function createSpotifyDriver(): ArtworkResolverContract
    {
        return new SpotifyArtworkResolver;
    }
}
