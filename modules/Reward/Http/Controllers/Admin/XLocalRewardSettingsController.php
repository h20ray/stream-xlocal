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
                'coins_per_chunk' => (int) Setting::get('xlocal_reward_coins_per_chunk', config('xlocal_reward.coins_per_chunk', 1)),
                'max_daily_listening_coins' => (int) Setting::get('xlocal_reward_max_daily_listening_coins', config('xlocal_reward.max_daily_listening_coins', 20)),
                'happy_hour_enabled' => filter_var(Setting::get('xlocal_reward_happy_hour_enabled', config('xlocal_reward.happy_hour_enabled', true)), FILTER_VALIDATE_BOOLEAN),
                'happy_hour_start' => (string) Setting::get('xlocal_reward_happy_hour_start', config('xlocal_reward.happy_hour_start', '19:00')),
                'happy_hour_end' => (string) Setting::get('xlocal_reward_happy_hour_end', config('xlocal_reward.happy_hour_end', '22:00')),
                'happy_hour_multiplier' => (int) Setting::get('xlocal_reward_happy_hour_multiplier', config('xlocal_reward.happy_hour_multiplier', 2)),
                'reward_interval_seconds' => (int) Setting::get('xlocal_reward_interval_seconds', config('xlocal_reward.reward_interval_seconds', 600)),
                'heartbeat_interval_seconds' => (int) Setting::get('xlocal_reward_heartbeat_interval_seconds', config('xlocal_reward.heartbeat_interval_seconds', 20)),
                'max_heartbeat_delta_seconds' => (int) Setting::get('xlocal_reward_max_heartbeat_delta_seconds', config('xlocal_reward.max_heartbeat_delta_seconds', 45)),
                'session_expiration_seconds' => (int) Setting::get('xlocal_reward_session_expiration_seconds', config('xlocal_reward.session_expiration_seconds', 90)),
                'min_streak_qualifying_seconds' => (int) Setting::get('xlocal_reward_min_streak_seconds', config('xlocal_reward.min_streak_qualifying_seconds', 600)),
                'max_daily_eligible_seconds' => (int) Setting::get('xlocal_reward_max_daily_eligible_seconds', config('xlocal_reward.max_daily_eligible_seconds', 28800)),
                'ptcg_daily_claim_bonus' => (int) Setting::get('xlocal_reward_ptcg_daily_claim_bonus', config('xlocal_reward.ptcg_daily_claim_bonus', 500)),
                'ptcg_pack_cost' => (int) Setting::get('xlocal_reward_ptcg_pack_cost', config('xlocal_reward.ptcg_pack_cost', 120)),
            ],
        ]);
    }

    /**
     * Update the Reward System settings.
     */
    public function update(Request $request): RedirectResponse
    {
        Gate::authorize('reward.manage');

        if ($request->has('happy_hour_enabled')) {
            $request->merge([
                'happy_hour_enabled' => $request->boolean('happy_hour_enabled'),
            ]);
        }

        $validated = $request->validate([
            'points_per_minute' => ['required', 'integer', 'min:0', 'max:1000'],
            'xp_per_minute' => ['required', 'integer', 'min:0', 'max:1000'],
            'coins_per_chunk' => ['required', 'integer', 'min:0', 'max:100'],
            'max_daily_listening_coins' => ['required', 'integer', 'min:0', 'max:10000'],
            'happy_hour_enabled' => ['required', 'boolean'],
            'happy_hour_start' => ['required', 'string', 'regex:/^(?:[01]\d|2[0-3]):[0-5]\d$/'],
            'happy_hour_end' => ['required', 'string', 'regex:/^(?:[01]\d|2[0-3]):[0-5]\d$/'],
            'happy_hour_multiplier' => ['required', 'integer', 'min:1', 'max:10'],
            'reward_interval_seconds' => ['required', 'integer', 'min:60', 'max:86400'],
            'heartbeat_interval_seconds' => ['required', 'integer', 'min:5', 'max:300'],
            'max_heartbeat_delta_seconds' => ['required', 'integer', 'min:5', 'max:600'],
            'session_expiration_seconds' => ['required', 'integer', 'min:30', 'max:600'],
            'min_streak_qualifying_seconds' => ['required', 'integer', 'min:60', 'max:86400'],
            'max_daily_eligible_seconds' => ['required', 'integer', 'min:600', 'max:172800'],
            'ptcg_daily_claim_bonus' => ['required', 'integer', 'min:0', 'max:100000'],
            'ptcg_pack_cost' => ['required', 'integer', 'min:1', 'max:100000'],
        ]);

        Setting::set('xlocal_reward_points_per_minute', (string) $validated['points_per_minute']);
        Setting::set('xlocal_reward_xp_per_minute', (string) $validated['xp_per_minute']);
        Setting::set('xlocal_reward_coins_per_chunk', (string) $validated['coins_per_chunk']);
        Setting::set('xlocal_reward_max_daily_listening_coins', (string) $validated['max_daily_listening_coins']);
        Setting::set('xlocal_reward_happy_hour_enabled', $validated['happy_hour_enabled'] ? '1' : '0');
        Setting::set('xlocal_reward_happy_hour_start', (string) $validated['happy_hour_start']);
        Setting::set('xlocal_reward_happy_hour_end', (string) $validated['happy_hour_end']);
        Setting::set('xlocal_reward_happy_hour_multiplier', (string) $validated['happy_hour_multiplier']);
        Setting::set('xlocal_reward_interval_seconds', (string) $validated['reward_interval_seconds']);
        Setting::set('xlocal_reward_heartbeat_interval_seconds', (string) $validated['heartbeat_interval_seconds']);
        Setting::set('xlocal_reward_max_heartbeat_delta_seconds', (string) $validated['max_heartbeat_delta_seconds']);
        Setting::set('xlocal_reward_session_expiration_seconds', (string) $validated['session_expiration_seconds']);
        Setting::set('xlocal_reward_min_streak_seconds', (string) $validated['min_streak_qualifying_seconds']);
        Setting::set('xlocal_reward_max_daily_eligible_seconds', (string) $validated['max_daily_eligible_seconds']);
        Setting::set('xlocal_reward_ptcg_daily_claim_bonus', (string) $validated['ptcg_daily_claim_bonus']);
        Setting::set('xlocal_reward_ptcg_pack_cost', (string) $validated['ptcg_pack_cost']);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('xLocal Reward settings updated successfully.'),
        ]);

        return redirect()->back();
    }
}
