<?php

namespace Modules\Reward\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Reward\Services\XLocalListeningRewardService;
use Modules\Reward\Services\XLocalListeningValidationService;
use Modules\Reward\Services\XLocalRewardSettings;

class XLocalListeningSessionController extends Controller
{
    public function __construct(
        protected XLocalListeningValidationService $validationService,
        protected XLocalListeningRewardService $rewardService,
        protected XLocalRewardSettings $rewardSettings
    ) {}

    /**
     * Start a new listening session.
     */
    public function start(Request $request): JsonResponse
    {
        if (Setting::get('reward_plugin_enabled', 'true') === 'false') {
            return response()->json([
                'success' => false,
                'message' => 'Reward system is currently disabled.',
            ], 403);
        }

        $validated = $request->validate([
            'station_id' => ['required', 'integer', 'exists:radio_stations,id'],
        ]);

        /** @var User $user */
        $user = $request->user();

        $session = $this->validationService->startSession(
            $user,
            (int) $validated['station_id']
        );

        $heartbeatIntervalSeconds = (int) $this->rewardSettings->get(
            'heartbeat_interval_seconds',
            config('xlocal_reward.heartbeat_interval_seconds', 20)
        );

        return response()->json([
            'success' => true,
            'heartbeat_interval_seconds' => $heartbeatIntervalSeconds,
            'session' => [
                'id' => $session->id,
                'station_id' => $session->station_id,
                'status' => $session->status,
                'started_at' => $session->started_at->toIso8601String(),
                'eligible_seconds' => $session->eligible_seconds,
            ],
        ]);
    }

    /**
     * Send periodic activity heartbeat pulse.
     */
    public function heartbeat(Request $request, string $id): JsonResponse
    {
        if (Setting::get('reward_plugin_enabled', 'true') === 'false') {
            return response()->json([
                'success' => false,
                'message' => 'Reward system is currently disabled.',
            ], 403);
        }

        $validated = $request->validate([
            'sequence' => ['nullable', 'integer', 'min:0'],
        ]);

        $seq = isset($validated['sequence']) ? (int) $validated['sequence'] : null;

        /** @var User $user */
        $user = $request->user();

        $result = $this->validationService->processHeartbeat(
            $user,
            $id,
            $seq
        );

        if (! $result['success'] || ! $result['session']) {
            return response()->json([
                'success' => false,
                'message' => $result['message'] ?? 'Invalid heartbeat',
                'eligible_seconds' => $result['eligible_seconds'],
            ], 400);
        }

        // Evaluate rewards for accumulated eligible time
        $rewardResult = $this->rewardService->evaluateAndAward($result['session']);
        $result['session']->refresh();

        return response()->json([
            'success' => true,
            'session_id' => $result['session']->id,
            'eligible_seconds' => $result['session']->eligible_seconds,
            'rewarded_seconds' => $result['session']->rewarded_seconds,
            'status' => $result['session']->status,
            'reward' => [
                'rewarded_chunks' => $rewardResult['rewarded_chunks'],
                'points_awarded' => $rewardResult['points_awarded'],
                'xp_awarded' => $rewardResult['xp_awarded'],
                'coins_awarded' => $rewardResult['coins_awarded'],
                'new_level' => $rewardResult['new_level'],
                'xpet' => $rewardResult['xpet'],
            ],
        ]);
    }

    /**
     * Pause an active listening session.
     */
    public function pause(Request $request, string $id): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $session = $this->validationService->pauseSession($user, $id);

        if (! $session) {
            return response()->json(['success' => false, 'message' => 'Session not found'], 404);
        }

        return response()->json([
            'success' => true,
            'session_id' => $session->id,
            'status' => $session->status,
        ]);
    }

    /**
     * Stop and complete a listening session.
     */
    public function stop(Request $request, string $id): JsonResponse
    {
        if (Setting::get('reward_plugin_enabled', 'true') === 'false') {
            return response()->json([
                'success' => false,
                'message' => 'Reward system is currently disabled.',
            ], 403);
        }

        /** @var User $user */
        $user = $request->user();

        $session = $this->validationService->stopSession($user, $id);

        if (! $session) {
            return response()->json(['success' => false, 'message' => 'Session not found'], 404);
        }

        // Final reward evaluation upon stopping
        $rewardResult = $this->rewardService->evaluateAndAward($session);
        $session->refresh();

        return response()->json([
            'success' => true,
            'session_id' => $session->id,
            'status' => $session->status,
            'eligible_seconds' => $session->eligible_seconds,
            'rewarded_seconds' => $session->rewarded_seconds,
            'reward' => $rewardResult,
        ]);
    }
}
