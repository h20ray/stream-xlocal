<?php

namespace Modules\Radio\Actions;

use App\UserRole;
use Illuminate\Http\Request;
use Modules\Radio\Http\Resources\StationResource;
use Modules\Radio\Models\RadioStation;

class BuildStationProfileAction
{
    /**
     * Build the station profile page props (gallery, related stations, follow state).
     *
     * Caller should eager-load these relations before passing the model:
     *   - metadataCache, activePromotions, galleryImages, taxonomies, category
     *   - followers (count)
     */
    public function handle(RadioStation $station, Request $request): array
    {
        $gallery = $station->galleryImages->map(fn ($img) => [
            'id' => $img->id,
            'url' => $img->url,
            'alt' => $img->alt ?? $station->name,
        ])->values()->toArray();

        $related = RadioStation::public()
            ->where('id', '!=', $station->id)
            ->where('genre', $station->genre)
            ->with(['metadataCache', 'activePromotions', 'routeAlias'])
            ->withCount('followers')
            ->latest()
            ->take(6)
            ->get()
            ->map(fn ($s) => [
                'id' => $s->id,
                'name' => $s->name,
                'slug' => $s->slug,
                'country' => $s->country,
                'country_code' => $s->country,
                'genre' => $s->genre,
                'logo_url' => $s->logo_url,
                'stream_url' => $s->stream_url,
                'cover_url' => $s->cover_url,
                'listeners' => $s->metadataCache?->listeners ?? 0,
                'is_premium' => $s->isPremium(),
                'is_verified' => $s->isVerified(),
                'route_alias' => $s->routeAlias?->alias,
            ])
            ->values()
            ->toArray();

        // Reuse the eager-loaded followers collection if present; otherwise query.
        $isFollowing = false;
        if ($request->user()) {
            $isFollowing = $station->relationLoaded('followers')
                ? $station->followers->contains('user_id', $request->user()->id)
                : $station->followers()->where('user_id', $request->user()->id)->exists();
        }

        $editUrl = null;
        $user = $request->user();
        if ($user) {
            if (in_array($user->role, [UserRole::SuperAdmin, UserRole::Admin, UserRole::Editor], true)) {
                $editUrl = route('admin.radio.stations.edit', $station->id);
            } elseif ($user->role === UserRole::RadioManager && $station->user_id === $user->id) {
                $editUrl = route('partner.overview');
            }
        }

        return [
            'station' => (new StationResource($station))->resolve(),
            'gallery' => $gallery,
            'related' => $related,
            'isFollowing' => $isFollowing,
            'editUrl' => $editUrl,
        ];
    }
}
