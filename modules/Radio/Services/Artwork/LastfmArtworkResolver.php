<?php

namespace Modules\Radio\Services\Artwork;

use Modules\Radio\Contracts\ArtworkResolverContract;

class LastfmArtworkResolver implements ArtworkResolverContract
{
    public function resolve(string $title, string $artist): ?string
    {
        return null;
    }
}
