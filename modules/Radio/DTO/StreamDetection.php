<?php

namespace Modules\Radio\DTO;

/**
 * Fingerprint of a stream URL produced by the StreamTypeDetector.
 */
class StreamDetection
{
    public const SERVER_ICECAST = 'icecast';

    public const SERVER_SHOUTCAST = 'shoutcast';

    public const SERVER_SHOUTCAST_V2 = 'shoutcast_v2';

    public const SERVER_UNKNOWN = 'unknown';

    public function __construct(
        public string $url,
        public string $server = self::SERVER_UNKNOWN,
        public ?string $providerHint = null,
        public ?int $status = null,
        public bool $isReachable = false,
        public bool $isHls = false,
        public bool $isPlaylist = false,
        public ?string $resolvedUrl = null,
        public ?string $contentType = null,
        public ?string $codec = null,
        public ?int $bitrate = null,
        public ?string $name = null,
        public ?string $genre = null,
        public ?string $description = null,
        public ?string $website = null,
        public ?string $mountName = null,
    ) {}

    /**
     * Fluent helper for tests and callers that build detections directly.
     */
    public function markReachable(
        string $server,
        ?string $providerHint = null,
        ?string $codec = null,
        ?int $bitrate = null,
        ?string $name = null,
        bool $isHls = false,
    ): static {
        $this->isReachable = true;
        $this->server = $server;
        $this->providerHint = $providerHint;
        $this->codec = $codec;
        $this->bitrate = $bitrate;
        $this->name = $name;
        $this->isHls = $isHls;
        $this->status = 200;

        return $this;
    }

    /**
     * Map the detected server software to one of our provider drivers.
     */
    public static function providerHintForServer(string $server): ?string
    {
        return match ($server) {
            self::SERVER_ICECAST => 'icecast',
            self::SERVER_SHOUTCAST, self::SERVER_SHOUTCAST_V2 => 'shoutcast',
            default => null,
        };
    }

    /**
     * Convert the DTO to array.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'url' => $this->url,
            'server' => $this->server,
            'provider_hint' => $this->providerHint,
            'status' => $this->status,
            'is_reachable' => $this->isReachable,
            'is_hls' => $this->isHls,
            'is_playlist' => $this->isPlaylist,
            'resolved_url' => $this->resolvedUrl,
            'content_type' => $this->contentType,
            'codec' => $this->codec,
            'bitrate' => $this->bitrate,
            'name' => $this->name,
            'genre' => $this->genre,
            'description' => $this->description,
            'website' => $this->website,
            'mount_name' => $this->mountName,
        ];
    }
}
