<?php

namespace Modules\Radio\DTO;

class MetadataInfo
{
    public function __construct(
        public ?string $title,
        public ?string $artist,
        public int $listeners = 0,
        public ?string $artworkUrl = null,
        public array $historyJson = [],
        public ?string $album = null,
        public ?int $playedAt = null,
        public ?int $duration = null,
    ) {}

    /**
     * Convert the DTO to array.
     */
    public function toArray(): array
    {
        return [
            'title' => $this->title,
            'artist' => $this->artist,
            'album' => $this->album,
            'listeners' => $this->listeners,
            'artwork_url' => $this->artworkUrl,
            'history_json' => $this->historyJson,
            'played_at' => $this->playedAt,
            'duration' => $this->duration,
        ];
    }
}
