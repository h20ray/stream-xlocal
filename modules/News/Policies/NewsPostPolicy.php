<?php

namespace Modules\News\Policies;

use App\Models\User;
use App\UserRole;
use Modules\News\Enums\NewsPostStatus;
use Modules\News\Enums\NewsroomRole;
use Modules\News\Models\NewsPost;
use Modules\Radio\Models\RadioStation;

/**
 * WordPress-like permissions on news posts, based on the user's newsroom
 * role on the post's station (RadioStation::newsroomRoleFor()).
 *
 *  - owner / editor: everything on every post of the station
 *  - author: create; edit, publish, trash and restore own posts
 *  - contributor: create; edit and submit own draft/pending posts; trash own
 *    unpublished posts; never publish or touch a post once published/scheduled
 *  - global super_admin / admin: everything (before())
 *
 * Station-level abilities take the station as argument:
 *   $user->can('viewAny', [NewsPost::class, $station])
 *   $user->can('create', [NewsPost::class, $station])
 *
 * This policy checks roles only. Whether the station's newsroom is available
 * (premium + enabled) is checked by the `news.access` gate on the routes.
 */
class NewsPostPolicy
{
    public function before(User $user): ?bool
    {
        if (in_array($user->role, [UserRole::SuperAdmin, UserRole::Admin], true)) {
            return true;
        }

        return null;
    }

    public function viewAny(User $user, RadioStation $station): bool
    {
        return $station->newsroomRoleFor($user) !== null;
    }

    public function view(User $user, NewsPost $post): bool
    {
        return $this->roleFor($user, $post) !== null;
    }

    public function create(User $user, RadioStation $station): bool
    {
        return $station->newsroomRoleFor($user) !== null;
    }

    public function update(User $user, NewsPost $post): bool
    {
        $role = $this->roleFor($user, $post);

        if ($role === null) {
            return false;
        }

        if ($role->canManageAllPosts()) {
            return true;
        }

        if (! $this->owns($user, $post)) {
            return false;
        }

        return $role === NewsroomRole::Author || $post->status->isEditableByContributor();
    }

    /**
     * Publish or schedule the post (status published / scheduled).
     */
    public function publish(User $user, NewsPost $post): bool
    {
        $role = $this->roleFor($user, $post);

        if ($role === null || ! $role->canPublish()) {
            return false;
        }

        return $role->canManageAllPosts() || $this->owns($user, $post);
    }

    /**
     * Move a draft into the review queue (status pending).
     */
    public function submitForReview(User $user, NewsPost $post): bool
    {
        return $post->status->isEditableByContributor() && $this->update($user, $post);
    }

    /**
     * Move the post to the trash (status trash).
     */
    public function delete(User $user, NewsPost $post): bool
    {
        $role = $this->roleFor($user, $post);

        if ($role === null) {
            return false;
        }

        if ($role->canManageAllPosts()) {
            return true;
        }

        if (! $this->owns($user, $post)) {
            return false;
        }

        return $role === NewsroomRole::Author || $post->status->isEditableByContributor();
    }

    /**
     * Take the post out of the trash.
     */
    public function restore(User $user, NewsPost $post): bool
    {
        $role = $this->roleFor($user, $post);

        if ($role === null || $post->status !== NewsPostStatus::Trash) {
            return false;
        }

        return $role->canManageAllPosts() || ($role === NewsroomRole::Author && $this->owns($user, $post));
    }

    /**
     * Delete the row for good ("Delete Permanently" in the trash).
     */
    public function forceDelete(User $user, NewsPost $post): bool
    {
        return $this->roleFor($user, $post)?->canManageAllPosts() ?? false;
    }

    private function roleFor(User $user, NewsPost $post): ?NewsroomRole
    {
        return $post->station->newsroomRoleFor($user);
    }

    private function owns(User $user, NewsPost $post): bool
    {
        return $post->author_id !== null && $post->author_id === $user->id;
    }
}
