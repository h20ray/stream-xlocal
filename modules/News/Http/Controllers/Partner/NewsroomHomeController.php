<?php

namespace Modules\News\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Modules\News\Services\Editor\NewsroomPortal;

/**
 * /partner/newsroom: entry point linked from the user menu. Users with a
 * single newsroom go straight to its dashboard; everyone else (and global
 * admins who also have premium stations with the newsroom still off) gets
 * the portal listing every newsroom.
 */
class NewsroomHomeController extends Controller
{
    public function __invoke(Request $request, NewsroomPortal $portal): RedirectResponse|Response
    {
        /** @var User $user */
        $user = $request->user();

        $cards = $portal->build($user);

        abort_if($cards['newsrooms'] === [] && $cards['inactive'] === [], 403, __('news_admin.nav.no_newsroom'));

        if (count($cards['newsrooms']) === 1 && $cards['inactive'] === []) {
            return to_route('partner.news.dashboard', ['newsStation' => $cards['newsrooms'][0]['id']]);
        }

        return Inertia::render('partner/news/Portal', $cards);
    }
}
