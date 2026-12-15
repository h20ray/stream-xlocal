<?php

namespace Modules\XPet\Services;

use Modules\XPet\Models\XPet;

class XPetGardenService
{
    /**
     * Get active listener companions for the Community Garden.
     *
     * Only the top 50 companions by garden ranking are returned so every public
     * pet is not loaded into memory. The current user is always ranked first;
     * the rest are ordered by evolution stage, current streak, then total EXP.
     *
     * @return list<array<string, mixed>>
     */
    public function getGardenPets(?int $currentUserId = null): array
    {
        $currentUserId ??= auth()->id();
        $currentUserId = $currentUserId !== null ? (int) $currentUserId : 0;

        $pets = XPet::with(['user:id,name,email'])
            ->where('is_hidden_from_garden', false)
            ->orderByRaw(
                "CASE WHEN user_id = ? THEN 0 ELSE 1 END,
                 CASE stage
                     WHEN 'legendary' THEN 1
                     WHEN 'epic' THEN 2
                     WHEN 'rare' THEN 3
                     WHEN 'uncommon' THEN 4
                     WHEN 'common' THEN 5
                     WHEN 'cat' THEN 6
                     ELSE 7
                 END,
                 current_streak DESC,
                 level DESC",
                [$currentUserId]
            )
            ->limit(50)
            ->get();

        $parsedHonorTitles = XPet::resolveHonorTitlesConfig();

        $result = [];
        foreach ($pets as $pet) {
            $user = $pet->user;
            $listenerName = $user ? explode(' ', trim($user->name))[0] : 'Listener';

            $result[] = [
                'id' => $pet->id,
                'user_id' => $pet->user_id,
                'is_current_user' => $currentUserId && (int) $pet->user_id === (int) $currentUserId,
                'listener_name' => $listenerName,
                'listener_full_name' => $user ? $user->name : 'Listener',
                'pet_name' => $pet->pet_name,
                'custom_bubble' => $pet->custom_bubble,
                'stage' => $pet->stage,
                'level' => $pet->level,
                'honor_title' => $pet->resolveHonorTitle($parsedHonorTitles),
                'flame_tier' => $pet->flame_tier,
                'current_streak' => $pet->current_streak,
                'outfits' => $pet->outfits,
            ];
        }

        return $result;
    }
}
