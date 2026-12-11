<?php

namespace Modules\News\Enums;

enum NewsPostStatus: string
{
    case Draft = 'draft';
    case Pending = 'pending';
    case Scheduled = 'scheduled';
    case Published = 'published';
    case Trash = 'trash';

    /**
     * Translated label (lang/{locale}/news.php).
     */
    public function label(): string
    {
        return __('news.status.'.$this->value);
    }

    /**
     * Whether the post has gone (or is queued to go) live. Contributors may
     * no longer edit a post once it reaches one of these statuses.
     */
    public function isPublishedOrScheduled(): bool
    {
        return $this === self::Published || $this === self::Scheduled;
    }

    /**
     * Statuses a contributor may still edit on their own posts.
     */
    public function isEditableByContributor(): bool
    {
        return $this === self::Draft || $this === self::Pending;
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(fn (self $status): string => $status->value, self::cases());
    }
}
