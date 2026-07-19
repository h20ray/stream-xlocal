<?php

namespace Modules\Radio\Services\Artwork;

use Modules\Radio\Contracts\ArtworkResolverContract;

class SpotifyArtworkResolver implements ArtworkResolverContract
{
    public function resolve(string $title, string $artist): ?string
    {
        return null;
    }
}
