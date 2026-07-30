<?php

namespace Modules\Radio\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Modules\Radio\Models\RadioStation;

class TrackChanged implements ShouldBroadcastNow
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

    /**
     * Get the channels the event should broadcast on.
     */
    public function broadcastOn(): Channel
    {
        return new Channel("stream-xlocal.radio.station.{$this->station->id}");
    }

    /**
     * The event's broadcast name.
     */
    public function broadcastAs(): string
    {
        return 'TrackChanged';
    }
}
