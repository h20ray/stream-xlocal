<?php

namespace Modules\Reward\Services;

use Carbon\CarbonInterface;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Reward\Exceptions\InsufficientCoinsException;
use Modules\Reward\Models\XLocalRewardEvent;
use Modules\Reward\Models\XLocalUserRewardBalance;

/**
 * Ledger-backed coin wallet for the Reward module.
 *
 * Every mutation runs inside a transaction that locks the balance row so two
 * concurrent spends serialize their read-modify-write instead of losing an
 * update. Ledger entries are written idempotently (insertOrIgnore on the
 * `(user_id, reference_id, currency)` unique key), so a retried reference can
 * never double-credit or double-debit.
 *
 * This service is the host-side economy the ptcg engine bridges onto; it is
 * consumed by App\Services\Ptcg\RewardTrainerWallet.
 */
class XLocalRewardCurrencyService
{
    /**
     * Current coin balance for a user.
     */
    public function balance(int $userId): int
    {
        $balance = XLocalUserRewardBalance::where('user_id', $userId)->first();

        return $balance ? (int) $balance->coins : 0;
    }

    /**
     * Credit coins and write an idempotent ledger entry. Returns new balance.
     *
     * @param  array<string, mixed>  $metadata
     */
    public function credit(int $userId, int $amount, string $type, string $source, string $referenceId, array $metadata = []): int
    {
        $this->assertPositive($amount);

        $newBalance = 0;

        DB::transaction(function () use (&$newBalance, $userId, $amount, $type, $source, $referenceId, $metadata): void {
            $balance = $this->lockingBalance($userId);

            // Idempotency guard: if this exact ledger row already exists, the
            // credit already happened; return the current balance untouched.
            $alreadyApplied = DB::table('xlocal_reward_events')
                ->where('user_id', $userId)
                ->where('reference_id', $referenceId)
                ->where('currency', XLocalRewardEvent::CURRENCY_COINS)
                ->exists();

            if ($alreadyApplied) {
                $newBalance = (int) $balance->coins;

                return;
            }

            DB::table('xlocal_reward_events')->insert([
                'id' => (string) Str::uuid(),
                'user_id' => $userId,
                'type' => $type,
                'amount' => $amount,
                'currency' => XLocalRewardEvent::CURRENCY_COINS,
                'source' => $source,
                'reference_id' => $referenceId,
                'metadata' => json_encode($metadata),
                'created_at' => now(),
            ]);

            $newBalance = $balance->coins + $amount;
            $balance->update(['coins' => $newBalance]);
        });

        return $newBalance;
    }

    /**
     * Debit coins and write an idempotent ledger entry. Throws
     * InsufficientCoinsException when the user cannot afford the amount.
     * Returns new balance.
     *
     * @param  array<string, mixed>  $metadata
     */
    public function debit(int $userId, int $amount, string $type, string $source, string $referenceId, array $metadata = []): int
    {
        $this->assertPositive($amount);

        $newBalance = 0;

        DB::transaction(function () use (&$newBalance, $userId, $amount, $type, $source, $referenceId, $metadata): void {
            $balance = $this->lockingBalance($userId);

            $alreadyApplied = DB::table('xlocal_reward_events')
                ->where('user_id', $userId)
                ->where('reference_id', $referenceId)
                ->where('currency', XLocalRewardEvent::CURRENCY_COINS)
                ->exists();

            if ($alreadyApplied) {
                $newBalance = (int) $balance->coins;

                return;
            }

            if ($balance->coins < $amount) {
                throw new InsufficientCoinsException($userId, $amount, (int) $balance->coins);
            }

            DB::table('xlocal_reward_events')->insert([
                'id' => (string) Str::uuid(),
                'user_id' => $userId,
                'type' => $type,
                'amount' => -$amount,
                'currency' => XLocalRewardEvent::CURRENCY_COINS,
                'source' => $source,
                'reference_id' => $referenceId,
                'metadata' => json_encode($metadata),
                'created_at' => now(),
            ]);

            $newBalance = $balance->coins - $amount;
            $balance->update(['coins' => $newBalance]);
        });

        return $newBalance;
    }

    /**
     * Lock (or create) the user's balance row for an update.
     *
     * `lockForUpdate()->firstOrCreate()` on a user that has no balance row yet
     * can race: two concurrent requests both `SELECT` a miss, both try to
     * `INSERT`, and one hits the `user_id` primary-key duplicate. Catch that
     * and re-fetch the row the other request just created.
     */
    protected function lockingBalance(int $userId): XLocalUserRewardBalance
    {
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

        return $balance;
    }

    /**
     * Claim the daily coin bonus. Idempotent per UTC day; returns claim status.
     *
     * @param  array<string, mixed>  $metadata
     * @return array{balance:int, awarded:int, can_claim:bool, seconds_until_claim:int}
     */
    public function claimDaily(int $userId, int $amount, string $source, string $referenceId, array $metadata = []): array
    {
        $this->assertPositive($amount);

        $newBalance = 0;
        $awarded = 0;

        DB::transaction(function () use (&$newBalance, &$awarded, $userId, $amount, $source, $referenceId, $metadata): void {
            $balance = $this->lockingBalance($userId);

            $existing = DB::table('xlocal_reward_events')
                ->where('user_id', $userId)
                ->where('reference_id', $referenceId)
                ->where('currency', XLocalRewardEvent::CURRENCY_COINS)
                ->exists();

            if ($existing) {
                $newBalance = (int) $balance->coins;

                return;
            }

            DB::table('xlocal_reward_events')->insert([
                'id' => (string) Str::uuid(),
                'user_id' => $userId,
                'type' => XLocalRewardEvent::TYPE_DAILY_CLAIM,
                'amount' => $amount,
                'currency' => XLocalRewardEvent::CURRENCY_COINS,
                'source' => $source,
                'reference_id' => $referenceId,
                'metadata' => json_encode($metadata),
                'created_at' => now(),
            ]);

            $newBalance = $balance->coins + $amount;
            $awarded = $amount;
            $balance->update(['coins' => $newBalance, 'last_daily_claim_at' => now()]);
        });

        return [
            'balance' => $newBalance,
            'awarded' => $awarded,
            ...$this->dailyStatusAfter($userId, $newBalance),
        ];
    }

    /**
     * Daily-claim eligibility. `can_claim` is true when there is no claim yet
     * today; otherwise `seconds_until_claim` counts down to the next UTC day.
     *
     * @return array{can_claim:bool, seconds_until_claim:int}
     */
    public function dailyStatus(int $userId): array
    {
        $balance = XLocalUserRewardBalance::where('user_id', $userId)->first();

        return $this->statusFrom($balance?->last_daily_claim_at);
    }

    /**
     * @return array{can_claim:bool, seconds_until_claim:int}
     */
    protected function statusFrom(?CarbonInterface $lastClaim): array
    {
        $todayStart = Carbon::today();

        // No claim yet, or the last claim predates today's start.
        if ($lastClaim === null || $lastClaim->lt($todayStart)) {
            return ['can_claim' => true, 'seconds_until_claim' => 0];
        }

        $nextDay = $todayStart->copy()->addDay();

        return [
            'can_claim' => false,
            'seconds_until_claim' => max(0, $nextDay->getTimestamp() - now()->getTimestamp()),
        ];
    }

    /**
     * @return array{can_claim:bool, seconds_until_claim:int}
     */
    protected function dailyStatusAfter(int $userId, int $newBalance): array
    {
        return $this->statusFrom(XLocalUserRewardBalance::where('user_id', $userId)->value('last_daily_claim_at'));
    }

    protected function assertPositive(int $amount): void
    {
        if ($amount <= 0) {
            throw new \InvalidArgumentException('Currency amounts must be positive.');
        }
    }
}
