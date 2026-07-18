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
     * Create the iTunes driver with its full dependency chain.
     */
    public function createItunesDriver(): ArtworkResolverContract
    {
        $normalizer = new TextNormalizer;

        return new ItunesArtworkResolver(
            new ArtworkSearchStrategyBuilder($normalizer),
            new ArtistMatcher($normalizer),
            new TrackMatcher($normalizer),
            new ArtworkStorageService,
        );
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
