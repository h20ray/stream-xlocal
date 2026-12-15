<?php

namespace Modules\XPet\Models;

use App\Models\Setting;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $user_id
 * @property string $pet_name
 * @property ?string $custom_bubble
 * @property string $stage
 * @property int $level
 * @property int $total_exp
 * @property int $current_streak
 * @property int $longest_streak
 * @property int $mood
 * @property int $interaction_count_today
 * @property bool $has_hatched
 * @property ?string $special_title
 * @property array<string, mixed> $outfits
 * @property array<array-key, string> $unlocked_skins
 * @property array<array-key, string> $unlocked_accessories
 * @property array<array-key, string> $unlocked_emotes
 * @property ?array<string, int> $gacha_duplicates
 * @property ?array<string, int> $gacha_pity
 * @property ?array<string, mixed> $pending_evolution
 * @property bool $is_hidden_from_garden
 * @property CarbonInterface|string|null $last_listening_date
 * @property ?CarbonInterface $last_interaction_at
 * @property CarbonInterface $created_at
 * @property CarbonInterface $updated_at
 * @property-read ?User $user
 * @property-read int $flame_tier
 * @property-read string $honor_title
 */
class XPet extends Model
{
    public const STAGE_CAT = 'cat';

    public const STAGE_COMMON = 'common';

    public const STAGE_UNCOMMON = 'uncommon';

    public const STAGE_RARE = 'rare';

    public const STAGE_EPIC = 'epic';

    public const STAGE_LEGENDARY = 'legendary';

    public const EXP_THRESHOLDS = [
        1 => 0,
        2 => 100,
        3 => 250,
        4 => 500,
        5 => 1000,
        6 => 2000,
        7 => 3500,
        8 => 5500,
        9 => 8000,
        10 => 12000,
        11 => 13600,
        12 => 15200,
        13 => 16800,
        14 => 18400,
        15 => 20000,
        16 => 23000,
        17 => 26000,
        18 => 29000,
        19 => 32000,
        20 => 35000,
    ];

    protected $table = 'xpets';

    protected $fillable = [
        'user_id',
        'pet_name',
        'custom_bubble',
        'stage',
        'level',
        'total_exp',
        'current_streak',
        'longest_streak',
        'mood',
        'interaction_count_today',
        'has_hatched',
        'special_title',
        'outfits',
        'unlocked_skins',
        'unlocked_accessories',
        'unlocked_emotes',
        'gacha_duplicates',
        'gacha_pity',
        'pending_evolution',
        'is_hidden_from_garden',
        'last_listening_date',
        'last_interaction_at',
    ];

    protected $casts = [
        'id' => 'integer',
        'user_id' => 'integer',
        'level' => 'integer',
        'total_exp' => 'integer',
        'current_streak' => 'integer',
        'longest_streak' => 'integer',
        'mood' => 'integer',
        'interaction_count_today' => 'integer',
        'has_hatched' => 'boolean',
        'is_hidden_from_garden' => 'boolean',
        'outfits' => 'array',
        'unlocked_skins' => 'array',
        'unlocked_accessories' => 'array',
        'unlocked_emotes' => 'array',
        'gacha_duplicates' => 'array',
        'gacha_pity' => 'array',
        'pending_evolution' => 'array',
        'last_listening_date' => 'date:Y-m-d',
        'last_interaction_at' => 'datetime',
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return array<string, mixed>
     */
    public function getOutfitsAttribute(mixed $value): array
    {
        $decoded = is_string($value) ? json_decode($value, true) : $value;
        $outfits = is_array($decoded) ? $decoded : [];

        $defaultEmotes = ['SymbolSparkleEmoji', 'FaceHeartSmileEmoji', 'HeartSparklingEmoji'];
        $selectedEmotes = isset($outfits['emotes']) && is_array($outfits['emotes']) && ! empty($outfits['emotes'])
            ? array_slice(array_values($outfits['emotes']), 0, 5)
            : (isset($outfits['emote']) && $outfits['emote'] ? [$outfits['emote']] : $defaultEmotes);

        return [
            'skin' => (string) ($outfits['skin'] ?? 'Cat'),
            'hat' => isset($outfits['hat']) && $outfits['hat'] !== '' ? (string) $outfits['hat'] : null,
            'emote' => (string) ($selectedEmotes[0] ?? 'SymbolSparkleEmoji'),
            'emotes' => $selectedEmotes,
        ];
    }

    /**
     * @return array<array-key, string>
     */
    public function getUnlockedSkinsAttribute(mixed $value): array
    {
        $decoded = is_string($value) ? json_decode($value, true) : $value;

        return is_array($decoded) && ! empty($decoded) ? array_values($decoded) : ['Cat'];
    }

    /**
     * @return array<array-key, string>
     */
    public function getUnlockedAccessoriesAttribute(mixed $value): array
    {
        $decoded = is_string($value) ? json_decode($value, true) : $value;

        return is_array($decoded) ? array_values($decoded) : [];
    }

    /**
     * @return array<array-key, string>
     */
    public function getUnlockedEmotesAttribute(mixed $value): array
    {
        $decoded = is_string($value) ? json_decode($value, true) : $value;
        $unlocked = is_array($decoded) ? $decoded : [];

        return array_values(array_unique(array_merge(
            ['SymbolSparkleEmoji', 'FaceHeartSmileEmoji', 'HeartSparklingEmoji'],
            $unlocked
        )));
    }

    public function getFlameTierAttribute(): int
    {
        if ($this->current_streak >= 200) {
            return 5; // Mythic
        }
        if ($this->current_streak >= 100) {
            return 4; // Cosmic Diamond
        }
        if ($this->current_streak >= 30) {
            return 3; // Gold
        }
        if ($this->current_streak >= 10) {
            return 2; // Silver
        }
        if ($this->current_streak >= 3) {
            return 1; // Bronze
        }

        return 0;
    }

    /**
     * Parse and sort the configured honor titles once so bulk callers (like
     * the community garden) don't query `Setting::get` and re-sort per pet.
     *
     * @return list<array{min_level: int, title: string}>
     */
    public static function resolveHonorTitlesConfig(): array
    {
        try {
            $rawTitles = Setting::get('xpet_honor_titles_json');
            if ($rawTitles !== null && $rawTitles !== '') {
                $parsed = json_decode($rawTitles, true);
                if (is_array($parsed) && ! empty($parsed)) {
                    usort($parsed, fn ($a, $b) => (int) ($b['min_level'] ?? 1) <=> (int) ($a['min_level'] ?? 1));

                    $normalized = [];
                    foreach ($parsed as $item) {
                        if (is_array($item) && ! empty($item['title'])) {
                            $normalized[] = [
                                'min_level' => (int) ($item['min_level'] ?? 1),
                                'title' => (string) $item['title'],
                            ];
                        }
                    }

                    return $normalized;
                }
            }
        } catch (\Throwable) {
            // fallback
        }

        return [];
    }

    /**
     * Resolve this pet's honor title using an optionally pre-parsed title table.
     *
     * @param  list<array{min_level: int, title: string}>|null  $parsedTitles
     */
    public function resolveHonorTitle(?array $parsedTitles = null): string
    {
        if (! empty($this->special_title)) {
            return (string) $this->special_title;
        }

        $lvl = $this->level ?? 1;
        $titles = $parsedTitles ?? self::resolveHonorTitlesConfig();

        foreach ($titles as $item) {
            if ($lvl >= $item['min_level']) {
                return $item['title'];
            }
        }

        if ($lvl >= 20) {
            return 'Audiophile Legend';
        }
        if ($lvl >= 15) {
            return 'Frequency Maestro';
        }
        if ($lvl >= 10) {
            return 'Soundwave Artisan';
        }
        if ($lvl >= 5) {
            return 'Frequency Scout';
        }

        return 'Melody Novice';
    }

    public function getHonorTitleAttribute(): string
    {
        return $this->resolveHonorTitle();
    }

    public static function calculateLevel(int $exp): int
    {
        $currentLevel = 1;
        foreach (self::EXP_THRESHOLDS as $level => $threshold) {
            if ($exp >= $threshold) {
                $currentLevel = $level;
            } else {
                break;
            }
        }

        return $currentLevel;
    }

    public static function getExpForNextLevel(int $level): int
    {
        if (isset(self::EXP_THRESHOLDS[$level + 1])) {
            return self::EXP_THRESHOLDS[$level + 1];
        }

        return self::EXP_THRESHOLDS[20] + ($level - 20) * 5000;
    }

    public static function getExpForCurrentLevel(int $level): int
    {
        return self::EXP_THRESHOLDS[$level] ?? 0;
    }
}
