<?php

namespace Modules\Radio\Services;

use Modules\Radio\Contracts\ProviderContract;
use Modules\Radio\DTO\DiscoveryResult;

class DiscoveryService
{
    public function __construct(
        protected ProviderContract $provider
    ) {}

    /**
     * Run the automatic discovery process.
     */
    public function discover(string $url): DiscoveryResult
    {
        return $this->provider->discover($url);
    }
}
