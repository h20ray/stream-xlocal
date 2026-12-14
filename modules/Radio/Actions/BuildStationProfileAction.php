<?php

namespace Modules\Radio\Actions;

use App\UserRole;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Modules\News\Services\Public\StationLatestNews;
use Modules\Radio\Http\Controllers\Front\StreamProxyController;
use Modules\Radio\Http\Resources\StationResource;
use Modules\Radio\Models\RadioNetwork;
use Modules\Radio\Models\RadioStation;

class BuildStationProfileAction
{
    /**
     * Build the station profile page props (gallery, related stations, follow
     * state, latest newsroom posts).
     *
     * Caller should eager-load these relations before passing the model:
     *   - metadataCache, activePromotions, galleryImages, taxonomies, category
     *   - followers (count)
     */
    public function handle(RadioStation $station, Request $request): array
    {
        $gallery = [];
        foreach ($station->galleryImages as $img) {
            $gallery[] = [
                'id' => $img->id,
                'url' => $img->url,
                'alt' => $img->alt ?? $station->name,
            ];
        }

        $name = $station->name;
        $city = $station->city;
        $genre = $station->genre;

        // Candidate pool: stations that share the current station's name, city,
        // or genre. Ordered below so same-name matches rank first, then same
        // city, then same genre.
        $related = RadioStation::public()
            ->where('id', '!=', $station->id)
            ->where(function (Builder $query) use ($name, $city, $genre) {
                $query->where('name', $name)
                    ->orWhere('city', $city)
                    ->orWhere('genre', $genre);
            })
            ->with(['metadataCache', 'activePromotions', 'routeAlias'])
            ->withCount('followers')
            ->latest()
            ->take(20)
            ->get();

        // Priority: exact-name match first, then same city, then same genre.
        // Guards treat null/empty city or genre as "not a match" so two
        // no-city stations are not ranked as if they share a city.
        $rank = fn (RadioStation $s): int => match (true) {
            strcasecmp($s->name, $name) === 0 => 0,
            $city !== null && $s->city !== null && strcasecmp($s->city, $city) === 0 => 1,
            $genre !== null && $s->genre !== null && strcasecmp($s->genre, $genre) === 0 => 2,
            default => 3,
        };

        $related = $related
            ->sortBy(fn (RadioStation $s) => [$rank($s), $s->created_at])
            ->values();

        $related = $related
            ->take(6)
            ->map(fn ($s) => [
                'id' => $s->id,
                'name' => $s->name,
                'frequency' => $s->frequency,
                'slug' => $s->slug,
                'country' => $s->country,
                'country_code' => $s->country,
                'city' => $s->city,
                'genre' => $s->genre,
                'logo_url' => $s->logo_url,
                'stream_url' => StreamProxyController::getCloakedStreamUrl($s),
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
                $editUrl = route('admin.radio.stations.edit', $station->id, false);
            } elseif ($user->role === UserRole::RadioManager && $user->can('radio.manage-station', $station)) {
                $editUrl = route('partner.overview', ['station' => $station->id], false);
            }
        }

        $stationPwa = null;
        if ($station->isPremium()) {
            $settings = $station->settings_json ?? [];
            $icon = $settings['pwa_icon_url'] ?? $station->logo_url;
            if ($icon && ! str_starts_with($icon, 'http://') && ! str_starts_with($icon, 'https://')) {
                $icon = url($icon);
            }
            $stationPwa = [
                'manifestUrl' => route('pwa.manifest', ['station_id' => $station->id], false),
                'themeColor' => $settings['pwa_theme_color'] ?? $station->primary_color ?? '#4f46e5',
                'icon' => $icon ?: asset('apple-touch-icon.png'),
                'title' => $settings['pwa_name'] ?? $station->name,
            ];
        }

        $networkData = null;
        if ($station->network_id) {
            /** @var RadioNetwork|null $network */
            $network = $station->relationLoaded('network') && $station->network
                ? $station->network
                : $station->network()->first();

            if ($network) {
                $siblingStations = RadioStation::public()
                    ->where('network_id', $station->network_id)
                    ->where('id', '!=', $station->id)
                    ->with(['metadataCache', 'activePromotions', 'routeAlias'])
                    ->orderByDesc('is_network_parent')
                    ->orderBy('city')
                    ->orderBy('name')
                    ->get()
                    ->map(fn (RadioStation $s) => [
                        'id' => $s->id,
                        'name' => $s->name,
                        'frequency' => $s->frequency,
                        'slug' => $s->slug,
                        'country' => $s->country,
                        'country_code' => $s->country,
                        'city' => $s->city,
                        'genre' => $s->genre,
                        'logo_url' => $s->logo_url,
                        'stream_url' => StreamProxyController::getCloakedStreamUrl($s),
                        'cover_url' => $s->cover_url,
                        'listeners' => $s->metadataCache->listeners ?? 0,
                        'is_premium' => $s->isPremium(),
                        'is_verified' => $s->isVerified(),
                        'is_network_parent' => (bool) $s->is_network_parent,
                        'route_alias' => $s->routeAlias?->alias,
                    ])
                    ->values()
                    ->toArray();

                $networkData = [
                    'id' => $network->id,
                    'name' => $network->name,
                    'slug' => $network->slug,
                    'description' => $network->description,
                    'website' => $network->website,
                    'logo_url' => $network->logo_url,
                    'is_current_parent' => (bool) $station->is_network_parent,
                    'total_stations' => count($siblingStations) + 1,
                    'stations' => $siblingStations,
                ];
            }
        }

        return [
            'station' => (new StationResource($station))->resolve(),
            'gallery' => $gallery,
            'network' => $networkData,
            'related' => $related,
            'isFollowing' => $isFollowing,
            'editUrl' => $editUrl,
            'stationPwa' => $stationPwa,
            'latestNews' => app(StationLatestNews::class)->forStation($station),
        ];
    }

    /**
     * Share Blade View variables for PWA metadata if station is premium.
     */
    public static function sharePwaView(RadioStation $station): void
    {
        if (! $station->isPremium()) {
            return;
        }

        View::share('pwaManifestUrl', route('pwa.manifest', ['station_id' => $station->id]));
        if ($station->primary_color) {
            View::share('pwaThemeColor', $station->primary_color);
        }
        $settings = $station->settings_json ?? [];
        $icon = $settings['pwa_icon_url'] ?? $station->logo_url;
        if ($icon) {
            if (! str_starts_with($icon, 'http://') && ! str_starts_with($icon, 'https://')) {
                $icon = url($icon);
            }
            View::share('pwaIcon', $icon);
        }
        View::share('pwaTitle', $settings['pwa_name'] ?? $station->name);
    }
}
