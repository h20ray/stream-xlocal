<?php

namespace Modules\News\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\News\Services\Editor\NewsroomNavigation;

/**
 * /partner/newsroom: entry point linked from the user menu. Sends the user
 * to the post list of the first newsroom they can work in.
 */
class NewsroomHomeController extends Controller
{
    public function __invoke(Request $request, NewsroomNavigation $navigation): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $stations = $navigation->stationsFor($user);

        abort_if($stations === [], 403, __('news_admin.nav.no_newsroom'));

        return to_route('partner.news.posts.index', ['newsStation' => $stations[0]['id']]);
    }
}
