<?php

/**
 * xLocal Pokémon TCG Engine - Pack Controller
 *
 * @author     Andoru Ray <https://xlocal.id>
 * @copyright  (c) xLocal. All rights reserved.
 */

namespace Modules\Ptcg\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Ptcg\Contracts\TrainerWallet;
use Modules\Ptcg\Exceptions\InsufficientFundsException;
use Modules\Ptcg\Models\Card;
use Modules\Ptcg\Models\Expansion;
use Modules\Ptcg\Models\Pack;
use Modules\Ptcg\Models\UserCard;
use Modules\Ptcg\Models\UserPackStat;
use Modules\Ptcg\Services\PackOpeningService;

class PackController extends Controller
{
    public function index(Request $request, TrainerWallet $wallet, PackOpeningService $service): Response
    {
        $trainerId = (string) Auth::id();
        $userId = (int) $trainerId;

        $userOwnedCardIds = UserCard::where('user_id', $userId)
            ->pluck('card_id')
            ->toArray();

        $userOwnedMap = array_flip($userOwnedCardIds);

        // Fetch expansions with packs (excluding event promo sets: Promo-A, Promo-B, ...)
        // Note: packs.expansion is eager-loaded to prevent lazy loading under strict mode.
        $expansions = Expansion::with('packs.expansion')
            ->where(fn ($q) => $q
                ->where('id', 'not like', 'pa%')
                ->where('id', 'not like', 'pb%')
                ->where('name', 'not like', '%Promo%'))
            ->whereHas('packs')
            ->orderBy('release_date', 'asc')
            ->get();

        // Preload all card pools in a single batched query, then group by expansion
        /** @var array<string, Collection<string, Card>> $cardPoolByExpansion */
        $cardPoolByExpansion = Card::whereIn('set_code', $expansions->pluck('id')->all())
            ->get()
            ->groupBy('set_code')
            ->map(fn (Collection $cards): Collection => $cards->keyBy('id'))
            ->all();

        $expansions = $expansions
            ->map(function (Expansion $expansion) use ($userOwnedMap, $cardPoolByExpansion) {
                $packs = $expansion->packs
                    ->filter(fn (Pack $pack) => ! $this->isPromoPack($pack))
                    ->values()
                    ->map(function (Pack $pack) use ($expansion, $userOwnedMap, $cardPoolByExpansion) {
                        // Calculate pool size and owned count from preloaded pools
                        $expansionPool = $cardPoolByExpansion[$expansion->id] ?? collect();

                        $pool = $expansionPool->filter(function (Card $card) use ($pack) {
                            $packName = $card->pack ?? '';

                            return $packName === $pack->name
                                || str_starts_with($packName, 'Shared')
                                || $packName === '';
                        });

                        if ($pool->isEmpty()) {
                            $pool = $expansionPool;
                        }

                        $totalCardsInPool = $pool->count();
                        $ownedInPool = $pool->filter(fn (Card $card) => isset($userOwnedMap[$card->id]))->count();

                        // Derive featured cards (3-Diamond: 50%, 4-Diamond: 30%, 1-Star: 20%, total ~10 cards)
                        $threeDiamonds = $pool->filter(function (Card $card) {
                            $r = (string) ($card->rarity ?? '');

                            return $r === '◊◊◊' || strtolower($r) === 'three diamond';
                        })->values();

                        $fourDiamonds = $pool->filter(function (Card $card) {
                            $r = (string) ($card->rarity ?? '');

                            return $r === '◊◊◊◊' || strtolower($r) === 'four diamond';
                        })->values();

                        $oneStars = $pool->filter(function (Card $card) {
                            $r = (string) ($card->rarity ?? '');

                            return $r === '☆' || strtolower($r) === 'one star';
                        })->values();

                        $targetTotal = 10;
                        $count3D = min($threeDiamonds->count(), 5); // 50%
                        $count4D = min($fourDiamonds->count(), 3);   // 30%
                        $count1S = min($oneStars->count(), 2);      // 20%

                        // Backfill shortfall if any category is scarce
                        $shortfall = $targetTotal - ($count3D + $count4D + $count1S);
                        if ($shortfall > 0 && $threeDiamonds->count() > $count3D) {
                            $add = min($shortfall, $threeDiamonds->count() - $count3D);
                            $count3D += $add;
                            $shortfall -= $add;
                        }
                        if ($shortfall > 0 && $fourDiamonds->count() > $count4D) {
                            $add = min($shortfall, $fourDiamonds->count() - $count4D);
                            $count4D += $add;
                            $shortfall -= $add;
                        }
                        if ($shortfall > 0 && $oneStars->count() > $count1S) {
                            $add = min($shortfall, $oneStars->count() - $count1S);
                            $count1S += $add;
                            $shortfall -= $add;
                        }

                        $picked3D = $threeDiamonds->shuffle()->take($count3D);
                        $picked4D = $fourDiamonds->shuffle()->take($count4D);
                        $picked1S = $oneStars->shuffle()->take($count1S);

                        $featuredCards = $picked3D->concat($picked4D)->concat($picked1S)->shuffle()->values()->map(function (Card $card) use ($userOwnedMap) {
                            return [
                                'id' => $card->id,
                                'name' => $card->name,
                                'set_code' => $card->set_code,
                                'set_name' => $card->set_name,
                                'pack' => $card->pack,
                                'rarity' => $card->rarity,
                                'type' => $card->type,
                                'subtype' => $card->subtype,
                                'stage' => $card->stage,
                                'health' => $card->health,
                                'attacks' => $card->attacks,
                                'ability' => $card->ability,
                                'retreat' => $card->retreat,
                                'evolves_from' => $card->evolves_from,
                                'weakness' => $card->weakness,
                                'flavour_text' => $card->flavour_text,
                                'artist' => $card->artist,
                                'pack_points' => $card->pack_points,
                                'image' => $card->image,
                                'image_png' => $card->image_png,
                                'ex' => (bool) $card->ex,
                                'is_owned' => isset($userOwnedMap[$card->id]),
                            ];
                        })->all();

                        return [
                            'id' => $pack->id,
                            'name' => $pack->name,
                            'expansion_id' => $pack->expansion_id,
                            'expansion_name' => $expansion->name,
                            'image' => $pack->image,
                            'total_cards' => $totalCardsInPool,
                            'owned_cards' => $ownedInPool,
                            'completion_pct' => $totalCardsInPool > 0 ? round(($ownedInPool / $totalCardsInPool) * 100, 1) : 0,
                            'featured_cards' => $featuredCards,
                        ];
                    })
                    ->all();

                return [
                    'id' => $expansion->id,
                    'name' => $expansion->name,
                    'release_date' => $expansion->release_date?->format('Y-m-d'),
                    'total_cards' => $expansion->total_cards,
                    'packs' => $packs,
                ];
            })
            ->filter(fn ($exp) => count($exp['packs']) > 0)
            ->values();

        $packCost = $service->getPackCost();

        $dailyStatus = $wallet->dailyStatus($trainerId);

        return Inertia::render('front/ptcg/PackOpener', [
            'expansions' => $expansions,
            'packCost' => $packCost,
            'user' => [
                'coins' => $wallet->balance($trainerId),
                'packs_opened' => (int) UserPackStat::where('user_id', $userId)->value('packs_opened_count'),
                'can_claim_daily' => $dailyStatus['can_claim'],
                'seconds_until_claim' => $dailyStatus['seconds_until_claim'],
            ],
        ]);
    }

    protected function isPromoPack(Pack $pack): bool
    {
        $expansionName = $pack->expansion ? $pack->expansion->name : '';

        return str_starts_with($pack->id, 'pa-')
            || str_starts_with($pack->id, 'pb-')
            || str_starts_with((string) $pack->expansion_id, 'pa')
            || str_starts_with((string) $pack->expansion_id, 'pb')
            || str_contains(strtolower($pack->name), 'promo')
            || str_contains(strtolower($expansionName), 'promo');
    }

    public function open(Request $request, PackOpeningService $service, TrainerWallet $wallet): JsonResponse
    {
        $trainerId = (string) Auth::id();

        $request->validate([
            'pack_id' => ['required', 'string', 'exists:packs,id'],
        ]);

        $pack = Pack::with('expansion')->whereKey($request->input('pack_id'))->firstOrFail();

        if ($this->isPromoPack($pack)) {
            return response()->json([
                'success' => false,
                'message' => 'Promo packs are event-exclusive and cannot be purchased or opened in the Booster Pack Opener.',
            ], 422);
        }
        $packCost = $service->getPackCost();

        if ($wallet->balance($trainerId) < $packCost) {
            return response()->json([
                'success' => false,
                'message' => "Insufficient PokéCoins. You need at least {$packCost} PokéCoins to open a booster pack.",
            ], 422);
        }

        try {
            $result = $service->openPack($trainerId, $pack, $wallet);

            return response()->json([
                'success' => true,
                'cards' => $result['cards'],
                'is_god_pack' => $result['is_god_pack'],
                'remaining_coins' => $result['remaining_coins'],
                'new_cards_count' => $result['new_cards_count'],
                'pack' => [
                    'id' => $pack->id,
                    'name' => $pack->name,
                    'expansion_name' => $pack->expansion->name,
                    'image' => $pack->image,
                ],
            ]);
        } catch (InsufficientFundsException $e) {
            return response()->json([
                'success' => false,
                'message' => "Insufficient PokéCoins. You need at least {$packCost} PokéCoins to open a booster pack.",
            ], 422);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => 'The card catalog is empty, so this pack cannot be opened.',
            ], 422);
        } catch (\Throwable $e) {
            Log::error('Failed to open PTCG booster pack.', [
                'trainer_id' => $trainerId,
                'pack_id' => $pack->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Unable to open booster pack right now. Please try again.',
            ], 400);
        }
    }
}
