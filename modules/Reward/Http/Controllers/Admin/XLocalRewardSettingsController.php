<?php

namespace Modules\Reward\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class XLocalRewardSettingsController extends Controller
{
    /**
     * Display the Reward System settings form.
     */
    public function edit(): Response
    {
        Gate::authorize('reward.manage');

        return Inertia::render('reward/admin/Settings', [
            'settings' => [
                'points_per_minute' => (int) Setting::get('xlocal_reward_points_per_minute', config('xlocal_reward.points_per_minute', 1)),
                'xp_per_minute' => (int) Setting::get('xlocal_reward_xp_per_minute', config('xlocal_reward.xp_per_minute', 1)),
                'reward_interval_seconds' => (int) Setting::get('xlocal_reward_interval_seconds', config('xlocal_reward.reward_interval_seconds', 600)),
                'heartbeat_interval_seconds' => (int) Setting::get('xlocal_reward_heartbeat_interval_seconds', config('xlocal_reward.heartbeat_interval_seconds', 20)),
                'session_expiration_seconds' => (int) Setting::get('xlocal_reward_session_expiration_seconds', config('xlocal_reward.session_expiration_seconds', 90)),
                'min_streak_qualifying_seconds' => (int) Setting::get('xlocal_reward_min_streak_seconds', config('xlocal_reward.min_streak_qualifying_seconds', 600)),
                'max_daily_eligible_seconds' => (int) Setting::get('xlocal_reward_max_daily_eligible_seconds', config('xlocal_reward.max_daily_eligible_seconds', 28800)),
            ],
        ]);
    }

    /**
     * Update the Reward System settings.
     */
    public function update(Request $request): RedirectResponse
    {
        Gate::authorize('reward.manage');

        $validated = $request->validate([
            'points_per_minute' => ['required', 'integer', 'min:0', 'max:1000'],
            'xp_per_minute' => ['required', 'integer', 'min:0', 'max:1000'],
            'reward_interval_seconds' => ['required', 'integer', 'min:60', 'max:86400'],
            'heartbeat_interval_seconds' => ['required', 'integer', 'min:5', 'max:300'],
            'session_expiration_seconds' => ['required', 'integer', 'min:30', 'max:600'],
            'min_streak_qualifying_seconds' => ['required', 'integer', 'min:60', 'max:86400'],
            'max_daily_eligible_seconds' => ['required', 'integer', 'min:600', 'max:172800'],
        ]);

        Setting::set('xlocal_reward_points_per_minute', (string) $validated['points_per_minute']);
        Setting::set('xlocal_reward_xp_per_minute', (string) $validated['xp_per_minute']);
        Setting::set('xlocal_reward_interval_seconds', (string) $validated['reward_interval_seconds']);
        Setting::set('xlocal_reward_heartbeat_interval_seconds', (string) $validated['heartbeat_interval_seconds']);
        Setting::set('xlocal_reward_session_expiration_seconds', (string) $validated['session_expiration_seconds']);
        Setting::set('xlocal_reward_min_streak_seconds', (string) $validated['min_streak_qualifying_seconds']);
        Setting::set('xlocal_reward_max_daily_eligible_seconds', (string) $validated['max_daily_eligible_seconds']);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('xLocal Reward settings updated successfully.'),
        ]);

        return redirect()->back();
    }
}
