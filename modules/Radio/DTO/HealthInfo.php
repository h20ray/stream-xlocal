<?php

namespace Modules\Radio\DTO;

class HealthInfo
{
    public function __construct(
        public string $status,
        public ?string $message = null,
        public int $score = 100,
        public bool $isStreamUp = true,
        public bool $isApiUp = true,
        public ?int $latencyMs = null,
        public ?int $responseCode = null
    ) {}

    /**
     * Convert the DTO to array.
     */
    public function toArray(): array
    {
        return [
            'status' => $this->status,
            'message' => $this->message,
            'score' => $this->score,
            'is_stream_up' => $this->isStreamUp,
            'is_api_up' => $this->isApiUp,
        ];
    }
}
