<?php

namespace Modules\News\Enums;

/**
 * Per-station newsroom role, stored in radio_station_user.newsroom_role.
 * The station's owner (radio_stations.user_id) is always treated as Owner.
 *
 * Mirrors WordPress roles: owner/editor manage every post of the station,
 * author publishes their own posts, contributor writes drafts for review.
 */
enum NewsroomRole: string
{
    case Owner = 'owner';
    case Editor = 'editor';
    case Author = 'author';
    case Contributor = 'contributor';

    /**
     * Translated label (lang/{locale}/news.php).
     */
    public function label(): string
    {
        return __('news.role.'.$this->value);
    }

    /**
     * May edit, publish and trash posts written by other members.
     */
    public function canManageAllPosts(): bool
    {
        return $this === self::Owner || $this === self::Editor;
    }

    /**
     * May publish (or schedule) posts, at least their own.
     */
    public function canPublish(): bool
    {
        return $this !== self::Contributor;
    }

    /**
     * May create, rename and delete the station's categories.
     */
    public function canManageCategories(): bool
    {
        return $this->canManageAllPosts();
    }

    /**
     * May invite members and change their newsroom roles.
     */
    public function canManageTeam(): bool
    {
        return $this === self::Owner;
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(fn (self $role): string => $role->value, self::cases());
    }
}
