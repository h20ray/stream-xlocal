<?php

namespace Modules\Radio\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Modules\Radio\Models\RadioMetadataCache;
use Modules\Radio\Models\RadioStation;

class MetadataUpdated
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public RadioStation $station,
        public RadioMetadataCache $cache
    ) {}
}
