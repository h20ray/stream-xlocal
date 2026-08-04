<?php

namespace Modules\Radio\Actions;

use Modules\Radio\Models\RadioMetadataCache;
use Modules\Radio\Models\RadioStation;
use Modules\Radio\Services\MetadataService;

class RefreshMetadataAction
{
    public function __construct(
        protected MetadataService $metadataService
    ) {}

    /**
     * Trigger immediate metadata sync.
     */
    public function handle(RadioStation $station): ?RadioMetadataCache
    {
        return $this->metadataService->sync($station);
    }
}
