<?php

namespace Modules\Profile\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Modules\Profile\Http\Requests\XLocalProfileIdentityRequest;
use Modules\Profile\Services\XLocalAvatarStorageService;
use Modules\Profile\Services\XLocalUsernameService;

/**
 * @author Andoru
 */
class XLocalProfileSettingsController extends Controller
{
    /**
     * Update the user's profile identity (handle, bio, avatar, banner, visibility).
     */
    public function update(XLocalProfileIdentityRequest $request): RedirectResponse
    {
        $user = $request->user();
        $profile = app(XLocalUsernameService::class)->ensureFor($user);
        $data = $request->validated();

        $avatarService = app(XLocalAvatarStorageService::class);

        $oldAvatarPath = $profile->avatar_path;
        $oldBannerPath = $profile->banner_path;
        $newAvatarPath = null;
        $newBannerPath = null;

        try {
            DB::transaction(function () use ($user, $profile, $data, $request, $avatarService, &$newAvatarPath, &$newBannerPath): void {
                if (isset($data['name']) && $user) {
                    $user->name = $data['name'];
                    $user->save();
                }

                $profile->username = XLocalUsernameService::normalize($data['username']);
                $profile->bio = $data['bio'] ?? null;
                $profile->location = $data['location'] ?? null;
                $profile->website = $data['website'] ?? null;
                $profile->visibility = $data['visibility'];

                $avatarFile = $request->file('avatar');
                if ($avatarFile) {
                    $newAvatarPath = $avatarService->storeAvatar($avatarFile);
                    $profile->avatar_path = $newAvatarPath;
                } elseif ($request->boolean('remove_avatar')) {
                    $profile->avatar_path = null;
                }

                $bannerFile = $request->file('banner');
                if ($bannerFile) {
                    $newBannerPath = $avatarService->storeBanner($bannerFile);
                    $profile->banner_path = $newBannerPath;
                } elseif ($request->boolean('remove_banner')) {
                    $profile->banner_path = null;
                }

                $profile->save();
            });
        } catch (\Throwable $e) {
            // The transaction rolled back, so discard any files it wrote.
            $avatarService->deleteImage($newAvatarPath);
            $avatarService->deleteImage($newBannerPath);

            throw $e;
        }

        // Persist succeeded — now remove the replaced/removed files so a failed
        // upload can never leave the profile pointing at a deleted image. The
        // old file is kept when it was neither replaced nor flagged for removal.
        if ($oldAvatarPath && ($newAvatarPath || $request->boolean('remove_avatar'))) {
            $avatarService->deleteImage($oldAvatarPath);
        }
        if ($oldBannerPath && ($newBannerPath || $request->boolean('remove_banner'))) {
            $avatarService->deleteImage($oldBannerPath);
        }

        Cache::forget("profile.summary.{$user->id}");

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Profile updated successfully.')]);

        return to_route('profile.edit');
    }
}
