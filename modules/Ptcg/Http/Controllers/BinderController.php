<?php

/**
 * xLocal Pokémon TCG Engine - Binder Controller
 *
 * @author     Andoru Ray <https://xlocal.id>
 * @copyright  (c) xLocal. All rights reserved.
 */

namespace Modules\Ptcg\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Ptcg\Contracts\TrainerWallet;
use Modules\Ptcg\Models\Card;
use Modules\Ptcg\Models\Expansion;
use Modules\Ptcg\Models\UserCard;
use Modules\Ptcg\Models\UserPackStat;

class BinderController extends Controller
{
    public function index(Request $request, TrainerWallet $wallet): Response
    {
        $trainerId = (string) Auth::id();
        $userId = (int) $trainerId;

        $selectedSet = $request->input('set', 'a1');
        $selectedRarity = $request->input('rarity', 'all');
        $selectedType = $request->input('type', 'all');
        $selectedSubtype = $request->input('subtype', 'all');
        $selectedOwnership = $request->input('ownership', 'all');
        $search = $request->input('search');

        // Fetch all expansions with user progress
        $expansions = Expansion::orderBy('release_date', 'asc')->get()->map(function ($exp) use ($userId) {
            $totalInSet = $exp->total_cards ?: Card::where('set_code', $exp->id)->count();
            $ownedInSet = UserCard::where('user_id', $userId)
                ->whereHas('card', function ($q) use ($exp) {
                    $q->where('set_code', $exp->id);
                })->count();

            return [
                'id' => $exp->id,
                'name' => $exp->name,
                'release_date' => $exp->release_date?->format('Y-m-d'),
                'total_cards' => $totalInSet,
                'owned_cards' => $ownedInSet,
                'completion_pct' => $totalInSet > 0 ? round(($ownedInSet / $totalInSet) * 100, 1) : 0,
            ];
        });

        // User owned cards map [card_id => quantity]
        $userOwnedCards = UserCard::where('user_id', $userId)
            ->pluck('quantity', 'card_id')
            ->toArray();
        $userOwnedCardIds = array_keys($userOwnedCards);

        // Standard rarities that have permanent slots in the binder (Common up to 4-Diamond).
        // Matches the distinct values stored in the DB by the dataset importer.
        $standardRarities = ['◊', '◊◊', '◊◊◊', '◊◊◊◊'];

        // Query cards
        $query = Card::query();

        // Base visibility rules for binder:
        // - Standard rarities (Common to 4-Diamond) are always visible (face-down/locked if unowned)
        // - Higher rarities (> 4-Diamond: Star, Immersive, Crown, Promo) ONLY appear if the user owns them
        if ($selectedOwnership === 'owned') {
            $query->whereIn('id', $userOwnedCardIds);
        } elseif ($selectedOwnership === 'unowned') {
            $query->whereNotIn('id', $userOwnedCardIds)
                ->whereIn('rarity', $standardRarities);
        } else {
            $query->where(function ($q) use ($standardRarities, $userOwnedCardIds) {
                $q->whereIn('rarity', $standardRarities)
                    ->orWhereIn('id', $userOwnedCardIds);
            });
        }

        if ($selectedSet !== 'all') {
            $query->where('set_code', $selectedSet);
        }

        if ($selectedRarity !== 'all') {
            $query->where('rarity', $selectedRarity);
        }

        if ($selectedType !== 'all') {
            $query->where('type', $selectedType);
        }

        if ($selectedSubtype !== 'all') {
            $query->where('subtype', $selectedSubtype);
        }

        if (! empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('card_text', 'like', "%{$search}%")
                    ->orWhere('flavour_text', 'like', "%{$search}%")
                    ->orWhere('artist', 'like', "%{$search}%");
            });
        }

        // Order cards cleanly by deckBuilderNr or id
        $cards = $query->orderBy('set_code')
            ->orderByRaw('CAST(deck_builder_nr AS INTEGER) ASC')
            ->orderBy('id')
            ->paginate(60)
            ->withQueryString()
            ->through(function ($card) use ($userOwnedCards) {
                $qty = $userOwnedCards[$card->id] ?? 0;
                $data = $card->toArray();
                $data['quantity'] = $qty;
                $data['is_owned'] = $qty > 0;

                return $data;
            });

        // Total stats
        $totalUniqueCards = Card::count();
        $totalUniqueOwned = count($userOwnedCards);
        $totalCopiesOwned = array_sum($userOwnedCards);

        $packsOpened = (int) UserPackStat::where('user_id', $userId)->value('packs_opened_count');

        return Inertia::render('front/ptcg/Binder', [
            'cards' => $cards,
            'expansions' => $expansions,
            'filters' => [
                'set' => $selectedSet,
                'rarity' => $selectedRarity,
                'type' => $selectedType,
                'subtype' => $selectedSubtype,
                'ownership' => $selectedOwnership,
                'search' => $search,
            ],
            'stats' => [
                'total_cards' => $totalUniqueCards,
                'total_owned_unique' => $totalUniqueOwned,
                'total_copies' => $totalCopiesOwned,
                'global_completion_pct' => $totalUniqueCards > 0 ? round(($totalUniqueOwned / $totalUniqueCards) * 100, 1) : 0,
                'coins' => $wallet->balance($trainerId),
                'packs_opened' => $packsOpened,
            ],
        ]);
    }
}
