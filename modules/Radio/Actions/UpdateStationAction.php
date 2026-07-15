<?php

namespace Modules\Radio\Actions;

use Modules\Radio\Events\StationUpdated;
use Modules\Radio\Models\RadioStation;
use Modules\Radio\Services\StationService;

class UpdateStationAction
{
    public function __construct(
        protected StationService $service
    ) {}

    public function handle(RadioStation $station, array $data): bool
    {
        $updated = $this->service->update($station, $data);

        if ($updated) {
            event(new StationUpdated($station));
        }

        return $updated;
    }
}
