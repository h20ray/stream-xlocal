<?php

namespace Modules\Reward\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Radio\Models\RadioStation;
use Modules\Reward\Models\XLocalListeningSession;

class XLocalRewardSessionsController extends Controller
{
    private const SESSION_DETAIL_LIMIT = 50;

    public function index(Request $request): Response
    {
        Gate::authorize('reward.manage');

        /** @var array{search?: string|null, status?: string|null, user_id?: int|string|null, session_page?: int|string|null} $validated */
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => [
                'nullable',
                'string',
                Rule::in([
                    XLocalListeningSession::STATUS_ACTIVE,
                    XLocalListeningSession::STATUS_PAUSED,
                    XLocalListeningSession::STATUS_COMPLETED,
                    XLocalListeningSession::STATUS_EXPIRED,
                    XLocalListeningSession::STATUS_INVALID,
                ]),
            ],
            'user_id' => ['nullable', 'integer', Rule::exists(User::class, 'id')],
            'session_page' => ['nullable', 'integer', 'min:1'],
        ]);

        $search = $validated['search'] ?? null;
        $status = $validated['status'] ?? null;
        $selectedUserId = isset($validated['user_id']) ? (int) $validated['user_id'] : null;
        $sessionPage = isset($validated['session_page']) ? (int) $validated['session_page'] : 1;

        return Inertia::render('reward/admin/Sessions', [
            'users' => fn (): LengthAwarePaginator => $this->users($search, $status),
            'stats' => fn (): array => $this->stats(),
            'filters' => [
                'search' => $search,
                'status' => $status,
                'user_id' => $selectedUserId,
                'session_page' => $sessionPage,
            ],
            'selectedUser' => $selectedUserId === null ? null : $this->selectedUser($selectedUserId),
            'selectedUserSessions' => $selectedUserId === null ? null : $this->selectedUserSessions($selectedUserId, $sessionPage),
        ]);
    }

    /**
     * @return LengthAwarePaginator<int, covariant array<string, mixed>>
     */
    private function users(?string $search, ?string $status): LengthAwarePaginator
    {
        $userQuery = User::query()
            ->whereHas('listeningSessions', function (Builder $query) use ($status): void {
                if ($status !== null) {
                    $query->where('status', $status);
                }
            })
            ->withCount([
                'listeningSessions as total_sessions',
                'listeningSessions as active_sessions_count' => function (Builder $query): void {
                    $query->where('status', XLocalListeningSession::STATUS_ACTIVE);
                },
            ])
            ->withSum('listeningSessions as total_eligible_seconds', 'eligible_seconds')
            ->withSum('listeningSessions as total_rewarded_seconds', 'rewarded_seconds')
            ->withMax('listeningSessions as last_heartbeat_at', 'last_heartbeat_at');

        if ($search !== null) {
            $userQuery->where(function (Builder $query) use ($search): void {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        return $userQuery->orderByDesc('last_heartbeat_at')
            ->paginate(15)
            ->withQueryString()
            ->through(function (User $user): array {
                $lastHeartbeatAt = $user->getAttribute('last_heartbeat_at');

                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'total_sessions' => (int) ($user->getAttribute('total_sessions') ?? 0),
                    'active_sessions_count' => (int) ($user->getAttribute('active_sessions_count') ?? 0),
                    'total_eligible_seconds' => (int) ($user->getAttribute('total_eligible_seconds') ?? 0),
                    'total_rewarded_seconds' => (int) ($user->getAttribute('total_rewarded_seconds') ?? 0),
                    'last_heartbeat_at' => $lastHeartbeatAt === null
                        ? null
                        : Carbon::parse((string) $lastHeartbeatAt)->toIso8601String(),
                ];
            });
    }

    /**
     * @return array{active_count: int, total_sessions: int, total_users: int, total_eligible_hours: float}
     */
    private function stats(): array
    {
        $totalEligibleSeconds = (int) XLocalListeningSession::sum('eligible_seconds');

        return [
            'active_count' => XLocalListeningSession::where('status', XLocalListeningSession::STATUS_ACTIVE)->count(),
            'total_sessions' => XLocalListeningSession::count(),
            'total_users' => User::whereHas('listeningSessions')->count(),
            'total_eligible_hours' => round($totalEligibleSeconds / 3600, 1),
        ];
    }

    /**
     * @return array{
     *     id: int,
     *     name: string,
     *     email: string,
     *     total_sessions: int,
     *     sessions_returned: int,
     *     sessions_limit: int,
     *     sessions_has_more: bool,
     *     sessions_truncated: bool
     * }
     */
    private function selectedUser(int $userId): array
    {
        $user = User::query()
            ->select(['id', 'name', 'email'])
            ->findOrFail($userId);
        $totalSessions = XLocalListeningSession::where('user_id', $userId)->count();
        $sessionsReturned = min($totalSessions, self::SESSION_DETAIL_LIMIT);

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'total_sessions' => $totalSessions,
            'sessions_returned' => $sessionsReturned,
            'sessions_limit' => self::SESSION_DETAIL_LIMIT,
            'sessions_has_more' => $totalSessions > self::SESSION_DETAIL_LIMIT,
            'sessions_truncated' => $totalSessions > self::SESSION_DETAIL_LIMIT,
        ];
    }

    /**
     * @return LengthAwarePaginator<int, covariant array<string, mixed>>
     */
    private function selectedUserSessions(int $userId, int $page): LengthAwarePaginator
    {
        return XLocalListeningSession::query()
            ->with('station:id,name')
            ->where('user_id', $userId)
            ->latest('last_heartbeat_at')
            ->paginate(self::SESSION_DETAIL_LIMIT, ['*'], 'session_page', $page)
            ->withQueryString()
            ->through(function (XLocalListeningSession $session): array {
                /** @var RadioStation|null $station */
                $station = $session->station;

                return [
                    'id' => $session->id,
                    'station_id' => $session->station_id,
                    'station_name' => $station->name ?? "Station #{$session->station_id}",
                    'status' => $session->status,
                    'started_at' => $session->started_at->toIso8601String(),
                    'last_heartbeat_at' => $session->last_heartbeat_at->toIso8601String(),
                    'ended_at' => $session->ended_at?->toIso8601String(),
                    'sequence_number' => $session->sequence_number,
                    'eligible_seconds' => $session->eligible_seconds,
                    'rewarded_seconds' => $session->rewarded_seconds,
                ];
            });
    }
}
