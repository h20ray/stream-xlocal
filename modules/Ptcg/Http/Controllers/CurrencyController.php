<?php

/**
 * xLocal Pokémon TCG Engine - Currency Controller
 *
 * @author     Andoru Ray <https://xlocal.id>
 * @copyright  (c) xLocal. All rights reserved.
 */

namespace Modules\Ptcg\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Modules\Ptcg\Contracts\TrainerWallet;
use Modules\Ptcg\Exceptions\DailyClaimAlreadyClaimedException;

class CurrencyController extends Controller
{
    public const DAILY_COINS_BONUS = 500;

    public function claimDaily(Request $request, TrainerWallet $wallet): JsonResponse
    {
        $trainerId = (string) Auth::id();
        $bonus = (int) config('xlocal-ptcg.daily_coins_bonus', self::DAILY_COINS_BONUS);

        try {
            // Reference is date-scoped so the host can enforce idempotency per day.
            $result = $wallet->claimDaily(
                $trainerId,
                $bonus,
                'daily:'.now()->toDateString(),
            );
        } catch (DailyClaimAlreadyClaimedException) {
            $status = $wallet->dailyStatus($trainerId);

            return response()->json([
                'success' => false,
                'message' => 'Daily bonus has already been claimed! Check back soon.',
                'seconds_remaining' => $status['seconds_until_claim'],
                'coins' => $wallet->balance($trainerId),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Claimed +'.$result['awarded'].' PokéCoins successfully!',
            'coins_awarded' => $result['awarded'],
            'total_coins' => $result['balance'],
            'can_claim_daily' => $result['can_claim'],
            'seconds_until_claim' => $result['seconds_until_claim'],
        ]);
    }
}
