<?php

namespace App\Services\Ptcg;

use App\Models\Setting;
use Modules\Ptcg\Contracts\TrainerWallet;
use Modules\Ptcg\Exceptions\DailyClaimAlreadyClaimedException;
use Modules\Ptcg\Exceptions\InsufficientFundsException;
use Modules\Reward\Exceptions\InsufficientCoinsException;
use Modules\Reward\Models\XLocalRewardEvent;
use Modules\Reward\Services\XLocalRewardCurrencyService;

/**
 * Bridges the ptcg engine's TrainerWallet contract onto the host Reward
 * module's coin ledger. The engine only ever sees this adapter's results and
 * its own exceptions — never host types.
 */
class RewardTrainerWallet implements TrainerWallet
{
    public function __construct(
        protected XLocalRewardCurrencyService $currency
    ) {}

    public function balance(string $trainerId): int
    {
        return $this->currency->balance($this->userId($trainerId));
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    public function debit(string $trainerId, int $amount, string $source, string $referenceId, array $metadata = []): int
    {
        try {
            return $this->currency->debit(
                $this->userId($trainerId),
                $amount,
                XLocalRewardEvent::TYPE_PACK_PURCHASE,
                $source,
                $referenceId,
                $metadata
            );
        } catch (InsufficientCoinsException $e) {
            throw new InsufficientFundsException($e->getMessage(), 0, $e);
        }
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    public function credit(string $trainerId, int $amount, string $source, string $referenceId, array $metadata = []): int
    {
        return $this->currency->credit(
            $this->userId($trainerId),
            $amount,
            XLocalRewardEvent::TYPE_ADMIN_ADJUSTMENT,
            $source,
            $referenceId,
            $metadata
        );
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    public function claimDaily(string $trainerId, int $amount, string $referenceId, array $metadata = []): array
    {
        $userId = $this->userId($trainerId);
        $configuredRaw = Setting::get('xlocal_reward_ptcg_daily_claim_bonus');
        $effectiveAmount = ($configuredRaw !== null && is_numeric($configuredRaw))
            ? (int) $configuredRaw
            : $amount;

        if ($effectiveAmount <= 0) {
            throw new DailyClaimAlreadyClaimedException('Daily bonus is currently disabled.');
        }

        $result = $this->currency->claimDaily(
            $userId,
            $effectiveAmount,
            'daily_ptcg',
            $referenceId,
            $metadata
        );

        // The pre-check above is a fast path; two concurrent claims can both
        // pass it, then the loser blocks on the balance lock, finds the ledger
        // row already written, and the host silently returns `awarded = 0`.
        // Surface that as the engine's already-claimed signal so the caller
        // 422s instead of reporting a successful zero-coin claim.
        if ($result['awarded'] <= 0) {
            throw new DailyClaimAlreadyClaimedException(
                "Daily claim already awarded; next claim in {$result['seconds_until_claim']}s."
            );
        }

        return $result;
    }

    public function dailyStatus(string $trainerId): array
    {
        $configuredRaw = Setting::get('xlocal_reward_ptcg_daily_claim_bonus');
        if ($configuredRaw !== null && is_numeric($configuredRaw) && (int) $configuredRaw <= 0) {
            return ['can_claim' => false, 'seconds_until_claim' => 0];
        }

        return $this->currency->dailyStatus($this->userId($trainerId));
    }

    protected function userId(string $trainerId): int
    {
        return (int) $trainerId;
    }
}
