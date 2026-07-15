<?php

namespace Modules\Radio\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Modules\Radio\Models\RadioStation;
use Modules\Radio\Models\RadioStationHealthLog;

class StationHealthUpdated
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public RadioStation $station,
        public RadioStationHealthLog $log,
        public int $score
    ) {}
}
