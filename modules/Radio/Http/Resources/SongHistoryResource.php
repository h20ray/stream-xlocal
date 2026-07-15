<?php

namespace Modules\Radio\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SongHistoryResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'artist' => $this->artist,
            'album' => $this->album,
            'listeners_count' => $this->listeners_count,
            'artwork_url' => $this->artwork_url,
            'played_at' => $this->played_at->toIso8601String(),
        ];
    }
}
