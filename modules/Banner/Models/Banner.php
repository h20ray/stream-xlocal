<?php

declare(strict_types=1);

namespace Modules\Banner\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Banner extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'title',
        'image_url',
        'alt_text',
        'link_url',
        'link_target',
        'placement',
        'sort_order',
        'is_active',
        'starts_at',
        'ends_at',
        'click_count',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'placement' => 'array',
        'is_active' => 'boolean',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'sort_order' => 'integer',
        'click_count' => 'integer',
    ];

    /**
     * Resolve the image URL dynamically so it always matches the current request host.
     *
     * Locally-stored paths (e.g. "banners/abc.jpg") are converted via asset(),
     * while external URLs (http/https) are returned unchanged.
     */
    protected function imageUrl(): Attribute
    {
        return Attribute::make(
            get: function (?string $value): ?string {
                if ($value === null || $value === '') {
                    return $value;
                }

                // Already an absolute URL (external or legacy full-URL storage)
                if (str_starts_with($value, 'http://') || str_starts_with($value, 'https://')) {
                    return $value;
                }

                return asset('storage/'.$value);
            },
        );
    }

    /**
     * Click log relationship.
     */
    public function clickLogs(): HasMany
    {
        return $this->hasMany(BannerClickLog::class);
    }

    /**
     * Scope to only active, non-expired banners.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query
            ->where('is_active', true)
            ->where(function (Builder $q): void {
                $q->whereNull('starts_at')
                    ->orWhere('starts_at', '<=', now());
            })
            ->where(function (Builder $q): void {
                $q->whereNull('ends_at')
                    ->orWhere('ends_at', '>', now());
            });
    }

    /**
     * Scope to banners targeting a specific page placement.
     */
    public function scopeForPage(Builder $query, string $page): Builder
    {
        return $query->whereJsonContains('placement', $page);
    }

    /**
     * Determine whether this banner is currently live.
     */
    public function isLive(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->starts_at && $this->starts_at->isFuture()) {
            return false;
        }

        if ($this->ends_at && $this->ends_at->isPast()) {
            return false;
        }

        return true;
    }
}
