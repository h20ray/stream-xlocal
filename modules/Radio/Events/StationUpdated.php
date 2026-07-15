<?php

namespace Modules\Radio\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Modules\Radio\Models\RadioStation;

class StationUpdated
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public RadioStation $station
    ) {}
}
