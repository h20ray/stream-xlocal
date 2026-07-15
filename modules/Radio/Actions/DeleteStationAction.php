<?php

namespace Modules\Radio\Actions;

use Modules\Radio\Events\StationDeleted;
use Modules\Radio\Models\RadioStation;
use Modules\Radio\Services\StationService;

class DeleteStationAction
{
    public function __construct(
        protected StationService $service
    ) {}

    public function handle(RadioStation $station): bool
    {
        $deleted = $this->service->delete($station);

        if ($deleted) {
            event(new StationDeleted($station));
        }

        return $deleted;
    }
}
