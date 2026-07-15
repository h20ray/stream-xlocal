<?php

namespace Modules\Radio\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $provider
 * @property string $name
 * @property string $slug
 * @property string|null $description
 * @property string|null $website
 * @property string|null $country
 * @property string|null $language
 * @property string|null $genre
 * @property array|null $tags
 * @property int|null $category_id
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
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'provider', 'name', 'slug', 'description', 'website', 'country', 'language', 'genre', 'tags',
    'category_id', 'status', 'visibility', 'stream_url', 'api_base_url', 'station_identifier',
    'mount_name', 'codec', 'bitrate', 'logo_url', 'banner_url', 'supports_metadata',
    'supports_history', 'supports_listeners', 'supports_artwork', 'supports_requests',
    'health_status', 'last_health_check', 'last_metadata_sync', 'seo_title', 'seo_description',
])]
class RadioStation extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tags' => 'array',
            'supports_metadata' => 'boolean',
            'supports_history' => 'boolean',
            'supports_listeners' => 'boolean',
            'supports_artwork' => 'boolean',
            'supports_requests' => 'boolean',
            'last_health_check' => 'datetime',
            'last_metadata_sync' => 'datetime',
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
     * Get the health logs for the station.
     */
    public function healthLogs(): HasMany
    {
        return $this->hasMany(RadioStationHealthLog::class, 'station_id');
    }

    /**
     * Get the metadata cache for the station.
     */
    public function metadataCache(): HasOne
    {
        return $this->hasOne(RadioMetadataCache::class, 'station_id');
    }
}
