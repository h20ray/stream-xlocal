<?php

namespace Modules\Radio\Models;

use App\Models\RouteAlias;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Modules\News\Enums\NewsroomRole;
use Modules\Radio\Services\StationSearchService;

/**
 * @property int $id
 * @property string $provider
 * @property string $name
 * @property string|null $frequency
 * @property string $slug
 * @property string|null $description
 * @property string|null $search_text
 * @property string|null $website
 * @property string|null $country
 * @property string|null $city
 * @property string|null $language
 * @property string|null $genre
 * @property array|null $tags
 * @property int|null $category_id
 * @property int|null $network_id
 * @property bool $is_network_parent
 * @property-read RadioNetwork|null $network
 * @property string $status
 * @property string $visibility
 * @property string $stream_url
 * @property string|null $api_base_url
 * @property string|null $station_identifier
 * @property string|null $mount_name
 * @property string|null $codec
 * @property int|null $bitrate
 * @property string|null $logo_url
 * @property string|null $banner_url
 * @property string|null $cover_url
 * @property string|null $primary_color
 * @property string|null $secondary_color
 * @property string|null $accent_color
 * @property string|null $custom_slug
 * @property int|null $user_id
 * @property Carbon|null $broadcast_since
 * @property array|null $social_links
 * @property bool $supports_metadata
 * @property bool $supports_history
 * @property bool $supports_listeners
 * @property bool $supports_artwork
 * @property bool $supports_requests
 * @property string $health_status
 * @property Carbon|null $last_health_check
 * @property Carbon|null $last_metadata_sync
 * @property string|null $seo_title
 * @property string|null $seo_description
 * @property array<string, mixed>|null $settings_json
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'provider', 'name', 'frequency', 'slug', 'description', 'website', 'country', 'city', 'language', 'genre', 'tags',
    'category_id', 'network_id', 'is_network_parent', 'status', 'visibility', 'stream_url', 'api_base_url', 'station_identifier',
    'mount_name', 'codec', 'bitrate', 'logo_url', 'banner_url', 'cover_url',
    'primary_color', 'secondary_color', 'accent_color', 'custom_slug', 'user_id',
    'broadcast_since', 'social_links', 'supports_metadata',
    'supports_history', 'supports_listeners', 'supports_artwork', 'supports_requests',
    'health_status', 'last_health_check', 'last_metadata_sync', 'seo_title', 'seo_description',
    'settings_json',
])]
class RadioStation extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The "booted" method of the model.
     */
    protected static function booted(): void
    {
        static::saving(function (RadioStation $station): void {
            $indexedAttributes = [
                'name',
                'frequency',
                'slug',
                'custom_slug',
                'city',
                'country',
                'genre',
                'tags',
                'network_id',
            ];

            if ($station->isDirty($indexedAttributes) || empty($station->search_text)) {
                $station->search_text = StationSearchService::buildSearchText($station);
            }
        });

        static::created(function (): void {
            DB::afterCommit(static fn () => StationSearchService::flushIndexCache());
        });

        static::updated(function (RadioStation $station): void {
            if ($station->wasChanged(StationSearchService::INDEX_ATTRIBUTES)) {
                DB::afterCommit(static fn () => StationSearchService::flushIndexCache());
            }
        });

        static::deleted(function (): void {
            DB::afterCommit(static fn () => StationSearchService::flushIndexCache());
        });
    }

    /**
     * Curated list of supported premium station title effect IDs.
     *
     * @var array<int, string>
     */
    public const TITLE_EFFECTS = [
        'aurora',
        'liquid',
        'ember',
        'mesh',
        'chrome',
        'spotlight',
        'foil',
        'starlight',
        'wave',
        'heartbeat',
        'mirror',
        'pendulum',
        'neon',
        'extrude',
        'anaglyph',
        'sundial',
        'glitch',
        'sliced',
        'duotone',
        'scanner',
        'hologram',
        'prismcut',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tags' => 'array',
            'social_links' => 'array',
            'supports_metadata' => 'boolean',
            'supports_history' => 'boolean',
            'supports_listeners' => 'boolean',
            'supports_artwork' => 'boolean',
            'supports_requests' => 'boolean',
            'is_network_parent' => 'boolean',
            'last_health_check' => 'datetime',
            'last_metadata_sync' => 'datetime',
            'broadcast_since' => 'date',
            'settings_json' => 'array',
        ];
    }

    /**
     * Get the category that owns the station.
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(RadioCategory::class, 'category_id');
    }

    /**
     * Get the radio network that owns the station.
     *
     * @return BelongsTo<RadioNetwork, $this>
     */
    public function network(): BelongsTo
    {
        return $this->belongsTo(RadioNetwork::class, 'network_id');
    }

    /**
     * Get all taxonomies associated with this station.
     */
    public function taxonomies(): BelongsToMany
    {
        return $this->belongsToMany(RadioTaxonomy::class, 'radio_station_taxonomy', 'station_id', 'taxonomy_id');
    }

    /**
     * Get the genres associated with this station.
     */
    public function genres(): BelongsToMany
    {
        return $this->taxonomies()->where('type', 'genre');
    }

    /**
     * Get the countries associated with this station.
     */
    public function countries(): BelongsToMany
    {
        return $this->taxonomies()->where('type', 'country');
    }

    /**
     * Get the languages associated with this station.
     */
    public function languages(): BelongsToMany
    {
        return $this->taxonomies()->where('type', 'language');
    }

    /**
     * Get the tags associated with this station.
     */
    public function tagsTaxonomy(): BelongsToMany
    {
        return $this->taxonomies()->where('type', 'tag');
    }

    /**
     * Get the collections associated with this station.
     */
    public function collections(): BelongsToMany
    {
        return $this->belongsToMany(RadioCollection::class, 'radio_collection_station', 'station_id', 'collection_id');
    }

    /**
     * Get the health logs for the station.
     */
    public function healthLogs(): HasMany
    {
        return $this->hasMany(RadioStationHealthLog::class, 'station_id');
    }

    /**
     * Get the metadata cache for the station.
     *
     * @return HasOne<RadioMetadataCache, $this>
     */
    public function metadataCache(): HasOne
    {
        return $this->hasOne(RadioMetadataCache::class, 'station_id');
    }

    /**
     * Get the song history for the station.
     */
    public function songHistory(): HasMany
    {
        return $this->hasMany(RadioSongHistory::class, 'station_id');
    }

    /**
     * Get the analytics records for the station.
     */
    public function analytics(): HasMany
    {
        return $this->hasMany(RadioStationAnalytics::class, 'station_id');
    }

    /**
     * Get the revision history of this station.
     */
    public function revisions(): HasMany
    {
        return $this->hasMany(RadioStationRevision::class, 'station_id');
    }

    /**
     * Get all promotions for the station.
     */
    public function promotions(): HasMany
    {
        return $this->hasMany(RadioStationPromotion::class, 'station_id');
    }

    /**
     * Get currently active promotions for the station.
     */
    public function activePromotions(): HasMany
    {
        return $this->promotions()
            ->where(function (Builder $query) {
                $query->whereNull('starts_at')->orWhere('starts_at', '<=', now());
            })
            ->where(function (Builder $query) {
                $query->whereNull('ends_at')->orWhere('ends_at', '>=', now());
            });
    }

    /**
     * Get the managers (users with 'manager' role) for this station.
     *
     * @return BelongsToMany<User, $this>
     */
    public function managers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'radio_station_user', 'station_id', 'user_id')
            ->wherePivot('role', 'manager')
            ->withPivot('role')
            ->withTimestamps();
    }

    /**
     * Every row of the station team (radio_station_user) with its pivot.
     * Access levels are owned by Modules\Radio\Services\StationTeam.
     *
     * @return BelongsToMany<User, $this>
     */
    public function teamMembers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'radio_station_user', 'station_id', 'user_id')
            ->withPivot('role', 'newsroom_role')
            ->withTimestamps();
    }

    /**
     * The user's newsroom role on this station. The station owner
     * (radio_stations.user_id) and the station's managers are Owner.
     * Reuses a loaded `teamMembers` relation (lists of stations eager-load
     * it constrained to the viewer) instead of querying the pivot. A loaded
     * relation must contain `$user` if they are a member: one constrained to
     * a different user makes this return null.
     */
    public function newsroomRoleFor(User $user): ?NewsroomRole
    {
        if ($this->user_id !== null && $this->user_id === $user->id) {
            return NewsroomRole::Owner;
        }

        $member = $this->relationLoaded('teamMembers')
            ? $this->teamMembers->firstWhere('id', $user->id)
            : $this->teamMembers()->where('users.id', $user->id)->first();

        $pivot = $member?->getRelationValue('pivot');

        if ($pivot === null) {
            return null;
        }

        if ($pivot->getAttribute('role') === 'manager') {
            return NewsroomRole::Owner;
        }

        $role = $pivot->getAttribute('newsroom_role');

        return is_string($role) ? NewsroomRole::tryFrom($role) : null;
    }

    /**
     * Get the owner of the station.
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Get the followers for this station.
     */
    public function followers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'radio_station_follows', 'station_id', 'user_id')
            ->withTimestamps();
    }

    /**
     * Get the gallery images for this station.
     */
    public function galleryImages(): HasMany
    {
        return $this->hasMany(RadioStationImage::class, 'station_id')
            ->orderBy('sort_order');
    }

    /**
     * Get the route alias for the station.
     *
     * @return MorphOne<RouteAlias, $this>
     */
    public function routeAlias(): MorphOne
    {
        return $this->morphOne(RouteAlias::class, 'aliasable', 'model_type', 'model_id');
    }

    /**
     * Scope to filter stations by promotion type.
     */
    public function scopePromoted(Builder $query, ?string $type = null): Builder
    {
        return $query->whereHas('activePromotions', function (Builder $q) use ($type) {
            if ($type) {
                $q->where('type', $type);
            }
        });
    }

    /**
     * Scope to filter public and published stations.
     */
    public function scopePublic(Builder $query): Builder
    {
        return $query->where('status', 'published')
            ->where('visibility', 'public');
    }

    /**
     * Scope to apply tolerant and fuzzy station search.
     *
     * @param  Builder<RadioStation>  $query
     * @return Builder<RadioStation>
     */
    public function scopeSearch(
        Builder $query,
        string $term,
        bool $includeDescription = true,
        bool $enableFuzzyFallback = true,
        ?int $limit = null,
        int $fuzzyThreshold = 5,
    ): Builder {
        return app(StationSearchService::class)->applyToQuery(
            $query,
            $term,
            $includeDescription,
            $enableFuzzyFallback,
            $limit,
            $fuzzyThreshold,
        );
    }

    /**
     * Determine if the station has an active premium promotion.
     */
    public function isPremium(): bool
    {
        if ($this->relationLoaded('activePromotions')) {
            return $this->activePromotions->contains('type', 'premium');
        }

        return $this->activePromotions()->where('type', 'premium')->exists();
    }

    /**
     * Determine if the station has an active featured promotion.
     */
    public function isFeatured(): bool
    {
        if ($this->relationLoaded('activePromotions')) {
            return $this->activePromotions->contains('type', 'featured');
        }

        return $this->activePromotions()->where('type', 'featured')->exists();
    }

    /**
     * Determine if the station has an active verified promotion.
     */
    public function isVerified(): bool
    {
        if ($this->relationLoaded('activePromotions')) {
            return $this->activePromotions->contains('type', 'verified');
        }

        return $this->activePromotions()->where('type', 'verified')->exists();
    }

    /**
     * Resolve a saved storage URL to be relative or match the current host, scheme, and production fallback.
     */
    public function resolveStorageUrl(?string $url): ?string
    {
        if (empty($url)) {
            return null;
        }

        // If the URL contains "storage/", let's resolve it dynamically.
        if (preg_match('#/?storage/(.+)$#', $url, $matches)) {
            $path = $matches[1];
            $localFilePath = storage_path('app/public/'.ltrim($path, '/'));

            // If the file exists on local disk (or fake testing disk), return local asset URL
            if (file_exists($localFilePath) || Storage::disk('public')->exists($path)) {
                return asset('storage/'.$path);
            }

            // In production, fallback to production storage URL if configured
            $prodUrl = config('filesystems.production_storage_url');
            if (! app()->environment('local', 'testing') && ! empty($prodUrl)) {
                return rtrim((string) $prodUrl, '/').'/storage/'.ltrim($path, '/');
            }

            // If the file physically does not exist on disk, return null so UI renders default placeholder
            return null;
        }

        return $url;
    }

    /**
     * Get the station's logo URL.
     */
    protected function logoUrl(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => $this->resolveStorageUrl($value),
        );
    }

    /**
     * Get the station's banner URL.
     */
    protected function bannerUrl(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => $this->resolveStorageUrl($value),
        );
    }

    /**
     * Get the station's cover URL.
     */
    protected function coverUrl(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => $this->resolveStorageUrl($value),
        );
    }

    /**
     * Get the authoritative public relative path for the station.
     */
    public function publicPath(): string
    {
        if ($this->isPremium()) {
            $alias = $this->routeAlias?->alias ?: ($this->custom_slug ?: $this->slug);

            return '/'.ltrim($alias, '/');
        }

        if ($this->routeAlias) {
            return '/'.ltrim($this->routeAlias->alias, '/');
        }

        $country = strtolower(trim((string) ($this->country ?: 'intl')));

        return '/radio/'.rawurlencode($country).'/'.rawurlencode($this->slug);
    }

    /**
     * Get the authoritative canonical public URL for the station.
     */
    public function publicUrl(): string
    {
        $appUrl = rtrim((string) config('app.url', url('/')), '/');

        return $appUrl.$this->publicPath();
    }
}
