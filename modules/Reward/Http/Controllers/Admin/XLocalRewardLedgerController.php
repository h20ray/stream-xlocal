<?php

namespace Modules\Reward\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Reward\Models\XLocalRewardEvent;
use Modules\Reward\Models\XLocalUserRewardBalance;
use Modules\Reward\Services\XLocalLevelProgressionService;

class XLocalRewardLedgerController extends Controller
{
    public function __construct(
        protected XLocalLevelProgressionService $progressionService
    ) {}

    /**
     * Display system-wide reward transaction audit ledger.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('reward.manage');

        $query = XLocalRewardEvent::with('user')
            ->latest('created_at');

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->query('user_id'));
        }

        if ($request->filled('type')) {
            $query->where('type', $request->query('type'));
        }

        if ($request->filled('currency')) {
            $query->where('currency', $request->query('currency'));
        }

        $events = $query->paginate(25)
            ->withQueryString()
            ->through(function (XLocalRewardEvent $evt): array {
                /** @var User|null $user */
                $user = $evt->user;

                return [
                    'id' => $evt->id,
                    'user_id' => $evt->user_id,
                    'user_name' => $user->name ?? "User #{$evt->user_id}",
                    'user_email' => $user->email ?? '',
                    'type' => $evt->type,
                    'amount' => $evt->amount,
                    'currency' => $evt->currency,
                    'source' => $evt->source,
                    'reference_id' => $evt->reference_id,
                    'metadata' => $evt->metadata,
                    'created_at' => $evt->created_at->toIso8601String(),
                ];
            });

        $users = User::select('id', 'name', 'email')->orderBy('name')->limit(100)->get();

        return Inertia::render('reward/admin/Ledger', [
            'events' => $events,
            'users' => $users,
            'filters' => [
                'user_id' => $request->query('user_id'),
                'type' => $request->query('type'),
                'currency' => $request->query('currency'),
            ],
        ]);
    }

    /**
     * Perform a manual admin point or XP adjustment for a user.
     */
    public function adjust(Request $request): RedirectResponse
    {
        Gate::authorize('reward.manage');

        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'currency' => ['required', 'string', 'in:points,xp,coins'],
            'amount' => ['required', 'integer', 'not_in:0'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        $userId = (int) $validated['user_id'];
        $amount = (int) $validated['amount'];
        $currency = (string) $validated['currency'];

        DB::transaction(function () use ($userId, $amount, $currency, $validated, $request) {
            /** @var User $currentUser */
            $currentUser = $request->user();

            XLocalRewardEvent::create([
                'user_id' => $userId,
                'type' => XLocalRewardEvent::TYPE_ADMIN_ADJUSTMENT,
                'amount' => $amount,
                'currency' => $currency,
                'source' => 'admin_panel',
                'reference_id' => "admin_adj:{$currentUser->id}:".now()->timestamp.':'.rand(1000, 9999),
                'metadata' => [
                    'admin_id' => $currentUser->id,
                    'reason' => $validated['reason'],
                ],
            ]);

            try {
                /** @var XLocalUserRewardBalance $balance */
                $balance = XLocalUserRewardBalance::where('user_id', $userId)
                    ->lockForUpdate()
                    ->firstOrCreate(
                        ['user_id' => $userId],
                        ['points' => 0, 'xp' => 0, 'level' => 1, 'coins' => 0]
                    );
            } catch (QueryException $e) {
                if ($e->getCode() !== '23000') {
                    throw $e;
                }

                /** @var XLocalUserRewardBalance $balance */
                $balance = XLocalUserRewardBalance::where('user_id', $userId)
                    ->lockForUpdate()
                    ->firstOrFail();
            }

            if ($currency === XLocalRewardEvent::CURRENCY_POINTS) {
                $newPoints = max(0, $balance->points + $amount);
                $balance->update(['points' => $newPoints]);
            } elseif ($currency === XLocalRewardEvent::CURRENCY_COINS) {
                $newCoins = max(0, $balance->coins + $amount);
                $balance->update(['coins' => $newCoins]);
            } else {
                $newXP = max(0, $balance->xp + $amount);
                $progression = $this->progressionService->calculateProgression($newXP);
                $balance->update([
                    'xp' => $newXP,
                    'level' => $progression['level'],
                ]);
            }
        });

        // The profile summary shell is cached; drop it so the header/sidebar
        // coin/level/points capsule reflects the manual adjustment immediately.
        Cache::forget("profile.summary.{$userId}");

        return redirect()->back()->with('success', 'Manual reward adjustment recorded successfully.');
    }
}
