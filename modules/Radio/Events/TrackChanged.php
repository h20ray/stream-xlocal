<?php

namespace Modules\Radio\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Modules\Radio\Models\RadioStation;

class TrackChanged
{
    use Dispatchable, SerializesModels;

    /**
     * Create a new event instance.
     *
     * @param  array{title: string, artist: string, album: string|null, listeners_count: int, artwork_url: string|null, played_at: string}  $track
     */
    public function __construct(
        public RadioStation $station,
        public array $track
    ) {}
}
