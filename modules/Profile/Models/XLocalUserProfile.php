<?php

namespace Modules\Profile\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $user_id
 * @property string $username
 * @property string|null $avatar_path
 * @property string|null $banner_path
 * @property string|null $bio
 * @property string|null $location
 * @property string|null $website
 * @property string $visibility
 * @property string|null $avatar_url
 * @property string|null $banner_url
 * @property-read User|null $user
 */
class XLocalUserProfile extends Model
{
    public const VISIBILITY_PRIVATE = 'private';

    public const VISIBILITY_PUBLIC = 'public';

    protected $table = 'xlocal_user_profiles';

    protected $primaryKey = 'user_id';

    public $incrementing = false;

    protected $fillable = [
        'user_id',
        'username',
        'avatar_path',
        'banner_path',
        'bio',
        'location',
        'website',
        'visibility',
    ];

    protected function casts(): array
    {
        return [
            'visibility' => 'string',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getAvatarUrlAttribute(): ?string
    {
        return $this->resolveStorageUrl($this->avatar_path);
    }

    public function getBannerUrlAttribute(): ?string
    {
        return $this->resolveStorageUrl($this->banner_path);
    }

    /**
     * Resolve a stored public-disk path into a URL that points at the host
     * actually serving the request (mirrors RadioStation::resolveStorageUrl).
     *
     * Storage::disk('public')->url() builds an absolute URL from APP_URL, which
     * breaks local dev whenever the app is served on a different host/port
     * (e.g. 127.0.0.1:8000 while APP_URL=http://localhost). asset() derives the
     * root from the incoming request, so images resolve on any origin.
     */
    public function resolveStorageUrl(?string $path): ?string
    {
        if (empty($path)) {
            return null;
        }

        $path = ltrim($path, '/');

        $localFilePath = storage_path('app/public/'.$path);

        if (file_exists($localFilePath) || Storage::disk('public')->exists($path)) {
            return asset('storage/'.$path);
        }

        // File missing on disk — return null so the UI renders its placeholder
        // instead of a broken image request.
        return null;
    }

    public function isPublic(): bool
    {
        return $this->visibility === self::VISIBILITY_PUBLIC;
    }
}
