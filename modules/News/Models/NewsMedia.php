<?php

namespace Modules\News\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Modules\News\Database\Factories\NewsMediaFactory;
use Modules\Radio\Models\RadioStation;

/**
 * One image in a station's newsroom media library ("Pustaka Media").
 *
 * @property int $id
 * @property int $station_id
 * @property int|null $uploaded_by
 * @property string $path
 * @property string $url
 * @property string|null $original_name
 * @property string|null $alt
 * @property int|null $width
 * @property int|null $height
 * @property int $size
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User|null $uploader
 */
#[Fillable(['station_id', 'uploaded_by', 'path', 'url', 'original_name', 'alt', 'width', 'height', 'size'])]
class NewsMedia extends Model
{
    /** @use HasFactory<NewsMediaFactory> */
    use HasFactory;

    protected $table = 'news_media';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'width' => 'integer',
            'height' => 'integer',
            'size' => 'integer',
        ];
    }

    protected static function newFactory(): NewsMediaFactory
    {
        return NewsMediaFactory::new();
    }

    /**
     * @return BelongsTo<RadioStation, $this>
     */
    public function station(): BelongsTo
    {
        return $this->belongsTo(RadioStation::class, 'station_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /**
     * Shape sent to the media library grid.
     *
     * @return array{id: int, url: string, alt: string|null, name: string|null, width: int|null, height: int|null, uploaded_at: string|null}
     */
    public function toLibraryItem(): array
    {
        return [
            'id' => $this->id,
            'url' => $this->url,
            'alt' => $this->alt,
            'name' => $this->original_name,
            'width' => $this->width,
            'height' => $this->height,
            'uploaded_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
