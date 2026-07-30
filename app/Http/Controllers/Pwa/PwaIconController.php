<?php

namespace App\Http\Controllers\Pwa;

use App\Http\Controllers\Controller;
use App\Services\Pwa\IconGeneratorService;
use Illuminate\Http\Response;
use Modules\Radio\Models\RadioStation;

class PwaIconController extends Controller
{
    public function __construct(
        private readonly IconGeneratorService $iconService,
    ) {}

    /**
     * Serve a dynamically generated PNG icon with transparent background.
     */
    public function icon(int $size): Response
    {
        return $this->iconService->generateIcon($size, 'any');
    }

    /**
     * Serve a dynamically generated maskable PNG icon with background color.
     */
    public function maskableIcon(int $size): Response
    {
        return $this->iconService->generateIcon($size, 'maskable');
    }

    /**
     * Serve a dynamically resized PNG icon from a premium station's custom PWA icon.
     */
    public function stationIcon(RadioStation $station, int $size): Response
    {
        return $this->iconService->generateStationIconResponse($station, $size, 'any');
    }

    /**
     * Serve a maskable resized PNG icon from a premium station's custom PWA icon.
     */
    public function stationIconMaskable(RadioStation $station, int $size): Response
    {
        return $this->iconService->generateStationIconResponse($station, $size, 'maskable');
    }
}
