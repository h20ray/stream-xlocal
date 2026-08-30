<?php

/**
 * xLocal Pokémon TCG Engine - Trainer Wallet Contract
 *
 * The engine never touches a host's currency implementation directly. Hosts
 * bridge their own economy (e.g. stream-xlocal's Reward module) onto this
 * contract in their service container. The module only depends on the
 * interface and a scalar trainer id, keeping it cleanly decoupled.
 *
 * @author     Andoru Ray <https://xlocal.id>
 * @copyright  (c) xLocal. All rights reserved.
 */

namespace Modules\Ptcg\Contracts;

interface TrainerWallet
{
    /**
     * Current spendable balance for a trainer.
     */
    public function balance(string $trainerId): int;

    /**
     * Spend currency. Must be atomic; throws InsufficientFundsException when
     * the trainer cannot afford $amount. Returns the new balance.
     *
     * @param  array<string, mixed>  $metadata
     */
    public function debit(string $trainerId, int $amount, string $source, string $referenceId, array $metadata = []): int;

    /**
     * Grant currency. Returns the new balance.
     *
     * @param  array<string, mixed>  $metadata
     */
    public function credit(string $trainerId, int $amount, string $source, string $referenceId, array $metadata = []): int;

    /**
     * Claim the daily bonus. Must be idempotent per reference; throws
     * DailyClaimAlreadyClaimedException when already claimed.
     *
     * @param  array<string, mixed>  $metadata
     * @return array{balance:int, awarded:int, can_claim:bool, seconds_until_claim:int}
     */
    public function claimDaily(string $trainerId, int $amount, string $referenceId, array $metadata = []): array;

    /**
     * Current daily-claim eligibility.
     *
     * @return array{can_claim:bool, seconds_until_claim:int}
     */
    public function dailyStatus(string $trainerId): array;
}
