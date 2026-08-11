<?php

namespace Modules\Reward\Services;

use App\Models\Setting;

class XLocalLevelProgressionService
{
    /**
     * Get configured level milestones.
     *
     * @return array<int, array{level: int, required_xp: int}>
     */
    public function getLevels(): array
    {
        try {
            $json = Setting::get('xlocal_reward_levels_json', null);
            if ($json) {
                $decoded = json_decode($json, true);
                if (is_array($decoded) && ! empty($decoded)) {
                    usort($decoded, fn ($a, $b) => $a['level'] <=> $b['level']);

                    return $decoded;
                }
            }
        } catch (\Throwable) {
            // Fallback to config
        }

        return config('xlocal_reward.levels', [
            ['level' => 1, 'required_xp' => 0],
            ['level' => 2, 'required_xp' => 100],
            ['level' => 3, 'required_xp' => 300],
            ['level' => 4, 'required_xp' => 700],
            ['level' => 5, 'required_xp' => 1500],
            ['level' => 6, 'required_xp' => 3000],
        ]);
    }

    /**
     * Calculate current level and progress array for given total XP.
     *
     * @return array{level: int, xp: int, currentLevelXP: int, nextLevelXP: int, progress: float}
     */
    public function calculateProgression(int $totalXP): array
    {
        $levels = $this->getLevels();
        $currentLevel = 1;
        $currentLevelXP = 0;
        $nextLevelXP = 100;

        for ($i = 0; $i < count($levels); $i++) {
            if ($totalXP >= $levels[$i]['required_xp']) {
                $currentLevel = $levels[$i]['level'];
                $currentLevelXP = $levels[$i]['required_xp'];

                if (isset($levels[$i + 1])) {
                    $nextLevelXP = $levels[$i + 1]['required_xp'];
                } else {
                    // Max level reached
                    $nextLevelXP = $currentLevelXP;
                }
            } else {
                break;
            }
        }

        $progress = 1.0;
        if ($nextLevelXP > $currentLevelXP) {
            $earnedInLevel = $totalXP - $currentLevelXP;
            $span = $nextLevelXP - $currentLevelXP;
            $progress = min(1.0, max(0.0, round($earnedInLevel / $span, 4)));
        }

        return [
            'level' => $currentLevel,
            'xp' => $totalXP,
            'currentLevelXP' => $currentLevelXP,
            'nextLevelXP' => $nextLevelXP,
            'progress' => $progress,
        ];
    }
}
