<?php

namespace Modules\Radio\Actions;

use Modules\Radio\Events\StationCreated;
use Modules\Radio\Models\RadioStation;
use Modules\Radio\Services\StationService;

class CreateStationAction
{
    public function __construct(
        protected StationService $service
    ) {}

    public function handle(array $data): RadioStation
    {
        $station = $this->service->create($data);

        event(new StationCreated($station));

        return $station;
    }
}
