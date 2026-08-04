<?php

namespace Modules\Radio\Services;

use Illuminate\Support\Manager;
use Modules\Radio\Contracts\ProviderContract;
use Modules\Radio\Providers\AzuraCast\AzuraCastProvider;
use Modules\Radio\Providers\Icecast\IcecastProvider;
use Modules\Radio\Providers\Manual\ManualProvider;
use Modules\Radio\Providers\RadioJar\RadioJarProvider;
use Modules\Radio\Providers\Revma\RevmaProvider;
use Modules\Radio\Providers\Shoutcast\ShoutcastProvider;

class ProviderManager extends Manager
{
    /**
     * Get the default driver name.
     */
    public function getDefaultDriver(): string
    {
        return $this->config->get('radio.default_provider', 'azuracast');
    }

    /**
     * Create the AzuraCast driver.
     */
    public function createAzuracastDriver(): ProviderContract
    {
        return new AzuraCastProvider;
    }

    /**
     * Create the Icecast driver.
     */
    public function createIcecastDriver(): ProviderContract
    {
        return new IcecastProvider;
    }

    /**
     * Create the Shoutcast driver.
     */
    public function createShoutcastDriver(): ProviderContract
    {
        return new ShoutcastProvider;
    }

    /**
     * Create the Revma driver.
     */
    public function createRevmaDriver(): ProviderContract
    {
        return new RevmaProvider;
    }

    /**
     * Create the RadioJar driver.
     */
    public function createRadiojarDriver(): ProviderContract
    {
        return new RadioJarProvider;
    }

    /**
     * Create the Manual driver.
     */
    public function createManualDriver(): ProviderContract
    {
        return new ManualProvider;
    }
}
