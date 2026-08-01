<?php

namespace Modules\Radio\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * @property int $id
 * @property string $rule_type
 * @property string $pattern_from
 * @property string|null $replacement_to
 * @property bool $is_active
 * @property string|null $notes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class RadioSanitizationRule extends Model
{
    protected $table = 'radio_sanitization_rules';

    protected $fillable = [
        'rule_type',
        'pattern_from',
        'replacement_to',
        'is_active',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public static function boot(): void
    {
        parent::boot();

        static::saved(function () {
            self::flushRuleCache();
        });

        static::deleted(function () {
            self::flushRuleCache();
        });
    }

    public static function flushRuleCache(): void
    {
        Cache::forget('radio_sanitization_rules_cached');
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeOfType(Builder $query, string $type): Builder
    {
        return $query->where('rule_type', $type);
    }
}
