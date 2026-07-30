<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Pwa\PwaIconController;
use App\Http\Controllers\Pwa\PwaManifestController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Modules\Radio\Models\RadioStation;

class PwaController extends Controller
{
    public function __construct(
        private readonly PwaManifestController $manifestController,
        private readonly PwaIconController $iconController,
    ) {}

    public function manifest(): JsonResponse
    {
        return $this->manifestController->manifest();
    }

    public function stationIcon(RadioStation $station, int $size): Response
    {
        return $this->iconController->stationIcon($station, $size);
    }

    public function stationIconMaskable(RadioStation $station, int $size): Response
    {
        return $this->iconController->stationIconMaskable($station, $size);
    }

    public function icon(int $size): Response
    {
        return $this->iconController->icon($size);
    }

    public function maskableIcon(int $size): Response
    {
        return $this->iconController->maskableIcon($size);
    }

    public function offline(): Response
    {
        return response(view('offline'));
    }
}
