<?php

namespace Modules\Radio\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Modules\Radio\Models\RadioStation;

class StationStatusChanged
{
    use Dispatchable, SerializesModels;

    /**
     * Create a new event instance.
     */
    public function __construct(
        public RadioStation $station,
        public string $status, // healthy, warning, offline
        public ?string $message = null
    ) {}
}
