<?php

namespace Modules\Radio\DTO;

class ListenersInfo
{
    public function __construct(
        public int $count = 0
    ) {}

    /**
     * Convert the DTO to array.
     */
    public function toArray(): array
    {
        return [
            'count' => $this->count,
        ];
    }
}
