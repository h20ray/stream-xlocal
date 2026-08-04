<?php

declare(strict_types=1);

namespace Modules\Radio\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Radio\Services\Analytics\TopChartService;

class TopChartController extends Controller
{
    public function __construct(
        protected TopChartService $topChart,
    ) {}

    /**
     * Display the public site-wide Top Chart.
     */
    public function index(): Response
    {
        abort_unless(TopChartService::isAvailable(), 404);

        return Inertia::render('front/TopChart', [
            'tracks' => Inertia::defer(fn () => app(TopChartService::class)->getChart(), rescue: true),
        ]);
    }
}
