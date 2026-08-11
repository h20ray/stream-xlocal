<?php

namespace Modules\Reward\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Reward\Services\XLocalLevelProgressionService;

class XLocalRewardLevelsController extends Controller
{
    public function __construct(
        protected XLocalLevelProgressionService $progressionService
    ) {}

    /**
     * Display level XP configuration page.
     */
    public function index(): Response
    {
        Gate::authorize('reward.manage');

        return Inertia::render('reward/admin/Levels', [
            'levels' => $this->progressionService->getLevels(),
        ]);
    }

    /**
     * Save level XP milestones.
     */
    public function update(Request $request): RedirectResponse
    {
        Gate::authorize('reward.manage');

        $validated = $request->validate([
            'levels' => ['required', 'array', 'min:1'],
            'levels.*.level' => ['required', 'integer', 'min:1'],
            'levels.*.required_xp' => ['required', 'integer', 'min:0'],
        ]);

        $levels = $validated['levels'];
        usort($levels, fn ($a, $b) => $a['level'] <=> $b['level']);

        $encoded = json_encode($levels);
        Setting::set('xlocal_reward_levels_json', $encoded !== false ? $encoded : '[]');

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('xLocal Level XP thresholds updated successfully.'),
        ]);

        return redirect()->back();
    }
}
