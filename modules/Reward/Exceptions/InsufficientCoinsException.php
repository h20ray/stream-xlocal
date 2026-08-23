<?php

namespace Modules\Reward\Exceptions;

use RuntimeException;

/**
 * Thrown when a wallet debit cannot be satisfied because the user's coin
 * balance is too low. The wallet bridge maps this to the engine's
 * InsufficientFundsException so the ptcg package never sees host types.
 */
class InsufficientCoinsException extends RuntimeException
{
    public function __construct(int $userId, int $requested, int $available)
    {
        parent::__construct(
            "User [{$userId}] tried to spend {$requested} coins but only has {$available}."
        );
    }
}
