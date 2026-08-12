<?php

namespace Modules\Profile\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Profile\Models\XLocalUserProfile;
use Modules\Profile\Services\XLocalProfileAggregatorService;

/**
 * @author Andoru
 */
class XLocalProfileController extends Controller
{
    public function __construct(
        protected XLocalProfileAggregatorService $aggregator
    ) {}

    /**
     * Display a user's unified profile page at /x/{username}.
     */
    public function show(Request $request, string $username): Response
    {
        $profile = XLocalUserProfile::where('username', $username)->firstOrFail();
        $viewer = $request->user();

        // Private profiles are only visible to their owner; guests and other
        // users get a 404 so the existence of the profile is never revealed.
        if (! $profile->isPublic() && (! $viewer || $viewer->id !== $profile->user_id)) {
            abort(404);
        }

        return Inertia::render('front/Profile', $this->aggregator->payload($profile, $viewer));
    }
}
