<?php

namespace Modules\Reward\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Modules\Reward\Models\XLocalListeningSession;
use Modules\Reward\Models\XLocalUserListeningStat;

class XLocalListeningValidationService
{
    public function __construct(
        protected XLocalRewardSettings $settings
    ) {}

    /**
     * Start a new listening session for user and station.
     * Enforces single active session policy by marking previous active sessions as completed.
     */
    public function startSession(User $user, int $stationId): XLocalListeningSession
    {
        return DB::transaction(function () use ($user, $stationId): XLocalListeningSession {
            // Enforce 1 active reward-eligible session per user
            $closedCount = XLocalListeningSession::where('user_id', $user->id)
                ->where('status', XLocalListeningSession::STATUS_ACTIVE)
                ->lockForUpdate()
                ->update([
                    'status' => XLocalListeningSession::STATUS_COMPLETED,
                    'ended_at' => now(),
                ]);

            // Only count sessions that actually ended here.
            if ($closedCount > 0) {
                $this->incrementSessionCount($user, $closedCount);
            }

            return XLocalListeningSession::create([
                'user_id' => $user->id,
                'station_id' => $stationId,
                'status' => XLocalListeningSession::STATUS_ACTIVE,
                'started_at' => now(),
                'last_heartbeat_at' => now(),
                'sequence_number' => 0,
                'eligible_seconds' => 0,
                'rewarded_seconds' => 0,
            ]);
        });
    }

    /**
     * Process a client heartbeat for a session.
     *
     * Runs inside a transaction with the session row locked so two concurrent
     * heartbeats cannot both read the same `eligible_seconds` and lose an
     * update.
     *
     * @return array{success: bool, eligible_seconds: int, session: XLocalListeningSession|null, message?: string}
     */
    public function processHeartbeat(User $user, string $sessionId, ?int $clientSequence = null): array
    {
        return DB::transaction(function () use ($user, $sessionId, $clientSequence) {
            /** @var XLocalListeningSession|null $session */
            $session = XLocalListeningSession::where('id', $sessionId)
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            if (! $session) {
                return [
                    'success' => false,
                    'eligible_seconds' => 0,
                    'session' => null,
                    'message' => 'Session not found',
                ];
            }

            if ($session->status !== XLocalListeningSession::STATUS_ACTIVE) {
                return [
                    'success' => false,
                    'eligible_seconds' => $session->eligible_seconds,
                    'session' => $session,
                    'message' => "Session is not active (status: {$session->status})",
                ];
            }

            $now = now();
            $expirationSeconds = (int) $this->settings->get(
                'session_expiration_seconds',
                config('xlocal_reward.session_expiration_seconds', 90)
            );
            $maxDeltaSeconds = (int) $this->settings->get(
                'max_heartbeat_delta_seconds',
                config('xlocal_reward.max_heartbeat_delta_seconds', 45)
            );

            // Check if session has expired due to missed heartbeats
            $timeSinceLastHeartbeat = abs($now->diffInSeconds($session->last_heartbeat_at));
            if ($timeSinceLastHeartbeat > $expirationSeconds) {
                $session->update([
                    'status' => XLocalListeningSession::STATUS_EXPIRED,
                    'ended_at' => $now,
                ]);

                $this->incrementSessionCount($user);

                return [
                    'success' => false,
                    'eligible_seconds' => $session->eligible_seconds,
                    'session' => $session,
                    'message' => 'Session expired due to inactivity',
                ];
            }

            // Validate sequence number if provided
            if ($clientSequence !== null && $clientSequence <= $session->sequence_number) {
                // Duplicate or out-of-order sequence number
                return [
                    'success' => true, // Return success without double-crediting
                    'eligible_seconds' => $session->eligible_seconds,
                    'session' => $session,
                    'message' => 'Duplicate or out-of-order sequence ignored',
                ];
            }

            // Calculate bounded delta seconds
            $delta = min($timeSinceLastHeartbeat, $maxDeltaSeconds);
            $newEligible = $session->eligible_seconds + (int) $delta;
            $nextSeq = $clientSequence !== null ? max($clientSequence, $session->sequence_number + 1) : $session->sequence_number + 1;

            $session->update([
                'eligible_seconds' => $newEligible,
                'last_heartbeat_at' => $now,
                'sequence_number' => $nextSeq,
            ]);

            return [
                'success' => true,
                'eligible_seconds' => $session->eligible_seconds,
                'session' => $session,
            ];
        });
    }

    /**
     * Pause an active session.
     */
    public function pauseSession(User $user, string $sessionId): ?XLocalListeningSession
    {
        return DB::transaction(function () use ($user, $sessionId): ?XLocalListeningSession {
            $session = XLocalListeningSession::where('id', $sessionId)
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            if ($session && $session->status === XLocalListeningSession::STATUS_ACTIVE) {
                $session->update([
                    'status' => XLocalListeningSession::STATUS_PAUSED,
                    'last_heartbeat_at' => now(),
                ]);
            }

            return $session;
        });
    }

    /**
     * Stop and complete a session.
     */
    public function stopSession(User $user, string $sessionId): ?XLocalListeningSession
    {
        return DB::transaction(function () use ($user, $sessionId): ?XLocalListeningSession {
            $session = XLocalListeningSession::where('id', $sessionId)
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            if ($session && in_array($session->status, [XLocalListeningSession::STATUS_ACTIVE, XLocalListeningSession::STATUS_PAUSED], true)) {
                $session->update([
                    'status' => XLocalListeningSession::STATUS_COMPLETED,
                    'ended_at' => now(),
                ]);

                $this->incrementSessionCount($user);
            }

            return $session;
        });
    }

    /**
     * Count ended sessions in the user's listening stats.
     */
    protected function incrementSessionCount(User $user, int $count = 1): void
    {
        if ($count <= 0) {
            return;
        }

        XLocalUserListeningStat::firstOrCreate(
            ['user_id' => $user->id],
            [
                'total_seconds' => 0,
                'total_eligible_seconds' => 0,
                'total_sessions' => 0,
                'unique_stations_count' => 0,
                'current_streak_days' => 0,
            ]
        )->increment('total_sessions', $count);
    }
}
