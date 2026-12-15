<?php

namespace Modules\Radio\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Radio\Actions\RefreshMetadataAction;
use Modules\Radio\Http\Resources\StationResource;
use Modules\Radio\Models\RadioCategory;
use Modules\Radio\Models\RadioSongHistory;
use Modules\Radio\Models\RadioStation;
use Modules\Radio\Models\RadioStationAnalytics;
use Modules\Radio\Models\RadioStationImage;
use Modules\Radio\Rules\ValidSocialLinkUrl;
use Modules\Radio\Services\Analytics\TrackSanitizer;
use Modules\Radio\Services\Image\RadioImageUploadService;
use Modules\Radio\Services\StationTeam;

class PartnerDashboardController extends Controller
{
    public const ACTIVE_STATION_SESSION_KEY = 'partner.active_station_id';

    /**
     * Display the partner dashboard overview.
     */
    public function overview(Request $request): Response
    {
        if ($request->filled('station')) {
            $requestedId = $request->integer('station');
            $requested = $request->user()->partnerStation($requestedId);

            if ($requested !== null && $requested->id === $requestedId) {
                $request->session()->put(self::ACTIVE_STATION_SESSION_KEY, $requested->id);
            }
        }

        $station = $this->resolveStation($request);

        $station->load(['metadataCache', 'activePromotions', 'galleryImages', 'routeAlias', 'category']);
        $station->loadCount('followers');

        return Inertia::render('partner/Overview', [
            'station' => $this->stationPayload($station, $request),
        ]);
    }

    /**
     * Display the station profile settings page.
     */
    public function profile(Request $request): Response
    {
        $station = $this->resolveStation($request);
        $station->load(['category', 'routeAlias', 'activePromotions']);

        return Inertia::render('partner/Profile', [
            'station' => $this->stationPayload($station, $request),
            'categories' => RadioCategory::orderBy('name')->get(['id', 'name']),
        ]);
    }

    /**
     * Update the station profile settings.
     */
    public function updateProfile(Request $request): RedirectResponse
    {
        $station = $this->resolveStation($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'frequency' => ['nullable', 'string', 'max:50'],
            'city' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'max:100'],
            'language' => ['nullable', 'string', 'max:100'],
            'genre' => ['nullable', 'string', 'max:100'],
            'category_id' => ['nullable', 'integer', Rule::exists('radio_taxonomies', 'id')->where('type', 'category')],
            'website' => ['nullable', 'url', 'max:255'],
            'broadcast_since' => ['nullable', 'date'],
            ...ValidSocialLinkUrl::listRules(),
        ]);

        $station->update($validated);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Station profile updated successfully.')]);

        return back();
    }

    /**
     * Display the branding settings page.
     */
    public function branding(Request $request): Response
    {
        $station = $this->resolveStation($request);

        return Inertia::render('partner/Branding', [
            'station' => $this->stationPayload($station, $request),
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
            'station' => $this->stationPayload($station, $request),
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
        $station->load(['activePromotions', 'metadataCache']);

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
            'station' => $this->stationPayload($station, $request),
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
     * Display the song history log for the station.
     */
    public function history(Request $request): Response
    {
        $station = $this->resolveStation($request);
        $search = trim((string) $request->query('search', ''));

        $query = RadioSongHistory::where('station_id', $station->id);

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('artist', 'like', "%{$search}%");
            });
        }

        $history = $query->orderBy('played_at', 'desc')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('partner/History', [
            'station' => $this->stationPayload($station, $request),
            'history' => $history,
            'filters' => [
                'search' => $search,
            ],
        ]);
    }

    /**
     * Trigger an immediate metadata refresh for the station.
     */
    public function refreshMetadata(Request $request, RefreshMetadataAction $action): RedirectResponse
    {
        $station = $this->resolveStation($request);
        $result = $action->handle($station);

        if ($result !== null) {
            Inertia::flash('toast', ['type' => 'success', 'message' => __('Metadata refreshed successfully.')]);
        } else {
            Inertia::flash('toast', ['type' => 'warning', 'message' => __('Failed to fetch metadata for this station.')]);
        }

        return back();
    }

    /**
     * Display the media gallery.
     */
    public function media(Request $request): Response
    {
        $station = $this->resolveStation($request);

        return Inertia::render('partner/Media', [
            'station' => $this->stationPayload($station->load('galleryImages'), $request),
        ]);
    }

    /**
     * Display the team management page.
     */
    public function team(Request $request): Response
    {
        $station = $this->resolveStation($request);

        return Inertia::render('partner/Team', [
            'station' => $this->stationPayload($station->load('managers'), $request),
        ]);
    }

    /**
     * Invite (or attach) another account as a co-manager of the caller's
     * station. Unknown emails get an account plus an invite link.
     */
    public function inviteTeamMember(Request $request, StationTeam $team): RedirectResponse
    {
        $station = $this->resolveStation($request);
        $inviter = $request->user();

        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ]);

        if (strcasecmp(trim($validated['email']), (string) $inviter->email) === 0) {
            return back()->withErrors(['email' => __('You already manage this station.')]);
        }

        $user = $team->findByEmail($validated['email']) ?? $team->createInvitedAccount($validated['email']);

        $team->grant($station, $user, StationTeam::MANAGER);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __(':name can now manage :station.', ['name' => $user->name, 'station' => $station->name]),
        ]);

        return back();
    }

    /**
     * Remove a co-manager from the caller's station.
     */
    public function removeTeamMember(Request $request, User $manager, StationTeam $team): RedirectResponse
    {
        $station = $this->resolveStation($request);

        if (! $station->managers()->where('users.id', $manager->id)->exists()) {
            abort(404);
        }

        $team->revoke($station, $manager);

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
     * Switch the active station stored in session for multi-station partners.
     */
    public function switchStation(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'station_id' => ['required', 'integer'],
        ]);

        $stationId = (int) $validated['station_id'];
        $station = $request->user()->partnerStation($stationId);

        if ($station === null || $station->id !== $stationId) {
            abort(403, 'You do not have access to this station.');
        }

        $request->session()->put(self::ACTIVE_STATION_SESSION_KEY, $station->id);

        return back();
    }

    /**
     * Resolve a StationResource to a flat array without the `data` wrapper.
     *
     * @return array<string, mixed>
     */
    protected function stationPayload(RadioStation $station, Request $request): array
    {
        return (new StationResource($station))->resolve($request);
    }

    /**
     * Resolve the station managed by the authenticated user.
     */
    protected function resolveStation(Request $request): RadioStation
    {
        // Writes name the station their form was loaded for, so a stale tab cannot
        // land on whichever station the session switched to since.
        $targetId = $request->input('station_id');

        if (! $request->isMethodSafe() && is_numeric($targetId)) {
            $station = $request->user()->partnerStation((int) $targetId);

            if ($station === null || $station->id !== (int) $targetId) {
                abort(403, 'You do not have access to this station.');
            }

            return $station;
        }

        $preferredId = $request->session()->get(self::ACTIVE_STATION_SESSION_KEY);
        $station = $request->user()->partnerStation(is_numeric($preferredId) ? (int) $preferredId : null);

        if ($station === null) {
            abort(403, 'No station assigned to this account.');
        }

        if ($preferredId !== null && (int) $preferredId !== $station->id) {
            $request->session()->put(self::ACTIVE_STATION_SESSION_KEY, $station->id);
        }

        return $station;
    }
}
