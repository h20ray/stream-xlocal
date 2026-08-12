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
        return $this->avatar_path ? Storage::disk('public')->url($this->avatar_path) : null;
    }

    public function getBannerUrlAttribute(): ?string
    {
        return $this->banner_path ? Storage::disk('public')->url($this->banner_path) : null;
    }

    public function isPublic(): bool
    {
        return $this->visibility === self::VISIBILITY_PUBLIC;
    }
}
