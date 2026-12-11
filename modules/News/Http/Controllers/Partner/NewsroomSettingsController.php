<?php

namespace Modules\News\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\News\Services\Editor\NewsroomPresenter;
use Modules\News\Services\NewsroomSettings;
use Modules\Radio\Models\RadioStation;

/**
 * "Pengaturan": read-only view of the newsroom settings. Enabling the
 * newsroom and changing its path are Pro controls in the admin station form.
 */
class NewsroomSettingsController extends Controller
{
    public function __invoke(Request $request, RadioStation $newsStation, NewsroomPresenter $presenter): Response
    {
        $settings = NewsroomSettings::forStation($newsStation);

        return Inertia::render('partner/news/Settings', [
            'station' => $presenter->station($newsStation),
            'viewer' => $presenter->viewer($newsStation, $request->user()),
            'settings' => [
                'enabled' => $settings->enabled,
                'path' => $settings->path,
                'is_premium' => $newsStation->isPremium(),
                'public_url' => $presenter->publicBaseUrl($newsStation),
                'rss_url' => $presenter->publicBaseUrl($newsStation).'/rss.xml',
                'is_public' => $presenter->isPubliclyReachable($newsStation),
            ],
        ]);
    }
}
