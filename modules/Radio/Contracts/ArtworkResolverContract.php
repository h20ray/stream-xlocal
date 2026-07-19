<?php

namespace Modules\Radio\Contracts;

interface ArtworkResolverContract
{
    /**
     * Resolve the artwork URL for a given title and artist.
     */
    public function resolve(string $title, string $artist): ?string;
}
