<?php

declare(strict_types=1);

namespace Modules\Banner\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BannerResource extends JsonResource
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
            'image_url' => $this->image_url,
            'alt_text' => $this->alt_text,
            'link_url' => $this->link_url,
            'link_target' => $this->link_target ?? '_self',
            'placement' => $this->placement,
        ];
    }
}
