<?php

namespace Modules\Radio\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\UserRole;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Radio\Http\Resources\StationResource;
use Modules\Radio\Models\RadioSongHistory;
use Modules\Radio\Models\RadioStation;
use Modules\Radio\Models\RadioStationAnalytics;
use Modules\Radio\Models\RadioStationImage;
use Modules\Radio\Services\Analytics\TrackSanitizer;
use Modules\Radio\Services\Image\RadioImageUploadService;

class PartnerDashboardController extends Controller
{
    /**
     * Display the partner dashboard overview.
     */
    public function overview(Request $request): Response
    {
        $station = $this->resolveStation($request);

        $station->load(['metadataCache', 'activePromotions', 'galleryImages']);
        $station->loadCount('followers');

        return Inertia::render('partner/Overview', [
            'station' => new StationResource($station),
        ]);
    }

    /**
     * Display the branding settings page.
     */
    public function branding(Request $request): Response
    {
        $station = $this->resolveStation($request);

        return Inertia::render('partner/Branding', [
            'station' => new StationResource($station),
        ]);
    }

    /**
     * Update the station branding settings.
     */
    public function updateBranding(Request $request, RadioImageUploadService $imageService): RedirectResponse
    {
        $station = $this->resolveStation($request);

        $validated = $request->validate([
            'primary_color' => ['nullable', 'string', 'max:7'],
            'secondary_color' => ['nullable', 'string', 'max:7'],
            'accent_color' => ['nullable', 'string', 'max:7'],
            'logo' => ['nullable', 'image', 'max:2048'],
            'banner' => ['nullable', 'image', 'max:4096'],
            'cover' => ['nullable', 'image', 'max:4096'],
        ]);

        if ($request->hasFile('logo')) {
            $validated['logo_url'] = $imageService->uploadStationImage($request->file('logo'), 'logo', $station->logo_url);
        }
        if ($request->hasFile('banner')) {
            $validated['banner_url'] = $imageService->uploadStationImage($request->file('banner'), 'banner', $station->banner_url);
        }
        if ($request->hasFile('cover')) {
            $validated['cover_url'] = $imageService->uploadStationImage($request->file('cover'), 'cover', $station->cover_url);
        }

        // Clean up fields not in model
        unset($validated['logo'], $validated['banner'], $validated['cover']);

        $station->update($validated);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Branding updated successfully.')]);

        return back();
    }

    /**
     * Display the SEO settings page.
     */
    public function seo(Request $request): Response
    {
        $station = $this->resolveStation($request);

        $station->load('routeAlias');

        return Inertia::render('partner/Seo', [
            'station' => new StationResource($station),
        ]);
    }

    /**
     * Update the station SEO settings.
     */
    public function updateSeo(Request $request): RedirectResponse
    {
        $station = $this->resolveStation($request);

        $validated = $request->validate([
            'seo_title' => ['nullable', 'string', 'max:255'],
            'seo_description' => ['nullable', 'string', 'max:500'],
            'custom_slug' => ['nullable', 'string', 'max:255', 'alpha_dash', 'unique:route_aliases,alias,'.($station->routeAlias?->id ?? 'NULL')],
        ]);

        if (! empty($validated['custom_slug']) && ! $station->isPremium()) {
            throw ValidationException::withMessages([
                'custom_slug' => [__('validation.custom_slug_premium_only')],
            ]);
        }

        $station->update([
            'seo_title' => $validated['seo_title'],
            'seo_description' => $validated['seo_description'],
            'custom_slug' => $validated['custom_slug'],
        ]);

        // Manage route alias
        if (! empty($validated['custom_slug'])) {
            $station->routeAlias()->updateOrCreate(
                ['model_type' => $station->getMorphClass(), 'model_id' => $station->id],
                ['alias' => $validated['custom_slug']]
            );
        } else {
            $station->routeAlias()->delete();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('SEO settings updated successfully.')]);

        return back();
    }

    /**
     * Display the analytics page.
     */
    public function analytics(Request $request): Response
    {
        $station = $this->resolveStation($request);
        $station->load(['activePromotions']);

        $timeframe = $request->query('timeframe', '24h');
        $startDate = match ($timeframe) {
            '7d' => now()->subDays(7),
            '30d' => now()->subDays(30),
            default => now()->subHours(24),
        };

        $songHistoryQuery = RadioSongHistory::where('station_id', $station->id)
            ->where('played_at', '>=', $startDate);

        $totalPlays = (clone $songHistoryQuery)->count();

        $musicQuery = (clone $songHistoryQuery)->where('content_type', 'song');
        $uniqueSongs = (clone $musicQuery)->distinct('title')->count('title');

        $sanitizer = app(TrackSanitizer::class);

        $effectiveGenreRaw = "COALESCE(NULLIF(radio_song_history.genre, ''), NULLIF(radio_tracks.genre, ''), NULLIF(radio_track_variants.genre, ''))";

        // MySQL/MariaDB strict mode (ONLY_FULL_GROUP_BY) requires every column
        // referenced in the COALESCE below to appear in GROUP BY.
        $genreGroupBy = ['radio_song_history.genre', 'radio_tracks.genre', 'radio_track_variants.genre'];

        $topSongs = Inertia::defer(fn () => (clone $musicQuery)
            ->leftJoin('radio_tracks', 'radio_song_history.track_id', '=', 'radio_tracks.id')
            ->leftJoin('radio_track_variants', 'radio_song_history.track_variant_id', '=', 'radio_track_variants.id')
            ->select(
                'radio_song_history.title',
                'radio_song_history.artist',
                'radio_song_history.artwork_url',
                DB::raw("{$effectiveGenreRaw} as genre"),
                DB::raw('count(*) as play_count')
            )
            ->groupBy('radio_song_history.title', 'radio_song_history.artist', 'radio_song_history.artwork_url', ...$genreGroupBy)
            ->orderBy('play_count', 'desc')
            ->limit(10)
            ->get()
            ->map(function ($item) use ($sanitizer) {
                $sanitized = $sanitizer->sanitize($item->title, $item->artist);

                return [
                    'title' => $sanitized['title'],
                    'artist' => $sanitized['artist'],
                    'genre' => $item->genre,
                    'artwork_url' => $item->artwork_url,
                    'play_count' => (int) $item->play_count,
                ];
            }));

        $topArtists = Inertia::defer(fn () => (clone $musicQuery)
            ->select('artist', DB::raw('count(*) as play_count'))
            ->groupBy('artist')
            ->orderBy('play_count', 'desc')
            ->limit(10)
            ->get()
            ->map(fn ($item) => [
                'artist' => $sanitizer->formatCasing($item->artist),
                'play_count' => (int) $item->play_count,
            ]));

        $analyticsQuery = RadioStationAnalytics::where('station_id', $station->id)
            ->where('recorded_at', '>=', $startDate);

        $peakListeners = (int) ((clone $analyticsQuery)->max('listeners_count') ?? 0);
        $avgListeners = (int) round((float) ((clone $analyticsQuery)->avg('listeners_count') ?? 0));

        $listenersTrend = Inertia::defer(fn () => (clone $analyticsQuery)
            ->select('recorded_at', 'listeners_count')
            ->orderBy('recorded_at', 'asc')
            ->get()
            ->map(fn ($item) => [
                'time' => $item->recorded_at->toIso8601String(),
                'listeners' => $item->listeners_count,
            ]));

        $contentBreakdown = Inertia::defer(fn (): array => [
            'song' => (clone $songHistoryQuery)->where('content_type', 'song')->count(),
            'station_id' => (clone $songHistoryQuery)->where('content_type', 'station_id')->count(),
            'ad_spot' => (clone $songHistoryQuery)->where('content_type', 'ad_spot')->count(),
            'promo' => (clone $songHistoryQuery)->where('content_type', 'promo')->count(),
            'sweeper' => (clone $songHistoryQuery)->where('content_type', 'sweeper')->count(),
            'cue_code' => (clone $songHistoryQuery)->where('content_type', 'cue_code')->count(),
            'news' => (clone $songHistoryQuery)->where('content_type', 'news')->count(),
        ]);

        return Inertia::render('partner/Analytics', [
            'station' => new StationResource($station),
            'filters' => [
                'timeframe' => $timeframe,
            ],
            'metrics' => [
                'total_plays' => $totalPlays,
                'unique_songs' => $uniqueSongs,
                'peak_listeners' => $peakListeners,
                'avg_listeners' => $avgListeners,
            ],
            'topSongs' => $topSongs,
            'topArtists' => $topArtists,
            'contentBreakdown' => $contentBreakdown,
            'listenersTrend' => $listenersTrend,
        ]);
    }

    /**
     * Display the media gallery.
     */
    public function media(Request $request): Response
    {
        $station = $this->resolveStation($request);

        return Inertia::render('partner/Media', [
            'station' => new StationResource($station->load('galleryImages')),
        ]);
    }

    /**
     * Display the team management page.
     */
    public function team(Request $request): Response
    {
        $station = $this->resolveStation($request);

        return Inertia::render('partner/Team', [
            'station' => new StationResource($station->load('managers')),
        ]);
    }

    /**
     * Invite (or attach) another account as a co-manager of the caller's
     * station. Brand-new accounts receive a password reset link so they can
     * claim the account themselves; the reset action also satisfies the
     * force-password-change gate.
     */
    public function inviteTeamMember(Request $request): RedirectResponse
    {
        $station = $this->resolveStation($request);
        $inviter = $request->user();

        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ]);

        $email = Str::lower($validated['email']);

        if (strcasecmp($email, (string) $inviter->email) === 0) {
            return back()->withErrors(['email' => __('You already manage this station.')]);
        }

        $user = User::where('email', $email)->first();
        $isNewUser = $user === null;

        if ($isNewUser) {
            $user = new User;
            $user->name = Str::before($email, '@');
            $user->email = $email;
            $user->password = Str::password(16);
            $user->role = UserRole::RadioManager;
            $user->save();
        } elseif ($user->role === UserRole::User) {
            // Only lift plain listeners to RadioManager; never downgrade or
            // touch staff/admin roles that grant broader access.
            $user->role = UserRole::RadioManager;
            $user->save();
        }

        $station->managers()->syncWithoutDetaching([$user->id => ['role' => 'manager']]);

        if ($isNewUser) {
            try {
                Password::sendResetLink(['email' => $user->email]);
            } catch (\Throwable $e) {
                // The pivot grant still holds; the admin can also trigger a
                // password reset from the users screen when mail is down.
                Log::warning('Failed to send partner invite email', [
                    'station_id' => $station->id,
                    'email' => $email,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __(':name can now manage :station.', ['name' => $user->name, 'station' => $station->name]),
        ]);

        return back();
    }

    /**
     * Remove a co-manager from the caller's station. Users that no longer
     * manage any station are demoted back to the listener role.
     */
    public function removeTeamMember(Request $request, User $manager): RedirectResponse
    {
        $station = $this->resolveStation($request);

        $isManager = $station->managers()->where('users.id', $manager->id)->exists();

        if (! $isManager) {
            abort(404);
        }

        $station->managers()->detach($manager->id);

        if ($manager->role === UserRole::RadioManager) {
            $stillManaging = RadioStation::whereHas('managers', function ($query) use ($manager) {
                $query->where('users.id', $manager->id);
            })->exists();

            if (! $stillManaging) {
                $manager->role = UserRole::User;
                $manager->save();
            }
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __(':name was removed from :station.', ['name' => $manager->name, 'station' => $station->name]),
        ]);

        return back();
    }

    /**
     * Upload a gallery image for the caller's station.
     */
    public function uploadGalleryImage(Request $request, RadioImageUploadService $imageService): RedirectResponse
    {
        $station = $this->resolveStation($request);

        $validated = $request->validate([
            'image' => ['required', 'image', 'max:4096'],
            'caption' => ['nullable', 'string', 'max:160'],
        ]);

        $url = $imageService->uploadStationImage($request->file('image'), 'gallery');

        $nextOrder = (int) $station->galleryImages()->max('sort_order') + 1;

        $station->galleryImages()->create([
            'image_url' => $url,
            'caption' => $validated['caption'] ?? null,
            'sort_order' => $nextOrder,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Image uploaded.')]);

        return back();
    }

    /**
     * Delete a gallery image owned by the caller's station.
     */
    public function deleteGalleryImage(Request $request, RadioStationImage $galleryImage, RadioImageUploadService $imageService): RedirectResponse
    {
        $station = $this->resolveStation($request);

        if ($galleryImage->station_id !== $station->id) {
            abort(404);
        }

        $imageService->deleteImage($galleryImage->getRawOriginal('image_url'));
        $galleryImage->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Image deleted.')]);

        return back();
    }

    /**
     * Resolve the station managed by the authenticated user.
     */
    protected function resolveStation(Request $request): RadioStation
    {
        $user = $request->user();

        $station = RadioStation::where('user_id', $user->id)->first();

        if (! $station) {
            $station = RadioStation::whereHas('managers', function ($query) use ($user) {
                $query->where('users.id', $user->id);
            })->first();
        }

        if (! $station) {
            abort(403, 'No station assigned to this account.');
        }

        return $station;
    }
}
