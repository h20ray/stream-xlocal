<?php

namespace Modules\Reward\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Radio\Models\RadioStation;
use Modules\Reward\Models\XLocalListeningSession;

class XLocalRewardSessionsController extends Controller
{
    /**
     * Display live listening session monitor for admins.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('reward.manage');

        $query = XLocalListeningSession::with(['user', 'station'])
            ->latest('last_heartbeat_at');

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        $sessions = $query->paginate(25)
            ->withQueryString()
            ->through(function (XLocalListeningSession $sess): array {
                /** @var User|null $user */
                $user = $sess->user;
                /** @var RadioStation|null $station */
                $station = $sess->station;

                return [
                    'id' => $sess->id,
                    'user_id' => $sess->user_id,
                    'user_name' => $user->name ?? "User #{$sess->user_id}",
                    'station_id' => $sess->station_id,
                    'station_name' => $station->name ?? "Station #{$sess->station_id}",
                    'status' => $sess->status,
                    'started_at' => $sess->started_at->toIso8601String(),
                    'last_heartbeat_at' => $sess->last_heartbeat_at->toIso8601String(),
                    'ended_at' => $sess->ended_at?->toIso8601String(),
                    'sequence_number' => $sess->sequence_number,
                    'eligible_seconds' => $sess->eligible_seconds,
                    'rewarded_seconds' => $sess->rewarded_seconds,
                ];
            });

        $activeCount = XLocalListeningSession::where('status', XLocalListeningSession::STATUS_ACTIVE)->count();
        $totalSessionsCount = XLocalListeningSession::count();
        $totalEligibleSeconds = (int) XLocalListeningSession::sum('eligible_seconds');

        return Inertia::render('reward/admin/Sessions', [
            'sessions' => $sessions,
            'stats' => [
                'active_count' => $activeCount,
                'total_count' => $totalSessionsCount,
                'total_eligible_hours' => round($totalEligibleSeconds / 3600, 1),
            ],
            'filters' => [
                'status' => $request->query('status'),
            ],
        ]);
    }
}
