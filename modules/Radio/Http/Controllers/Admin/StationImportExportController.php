<?php

namespace Modules\Radio\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Radio\Models\RadioCategory;
use Modules\Radio\Models\RadioCollection;
use Modules\Radio\Models\RadioStation;
use Modules\Radio\Services\StationService;
use Modules\Radio\Services\UrlSafetyGuard;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class StationImportExportController extends Controller
{
    public function __construct(
        protected StationService $stationService
    ) {}

    /**
     * Normalize an exported status value to the app's internal statuses.
     * Older exports may contain `active`; the model only understands
     * `draft`/`published`.
     *
     * @param  array<string, mixed>  $stationData
     * @return array<string, mixed>
     */
    private function normalizeStatus(array $stationData): array
    {
        if (isset($stationData['status']) && $stationData['status'] === 'active') {
            $stationData['status'] = 'published';
        }

        return $stationData;
    }

    /**
     * Prepare raw import data and attach category if present.
     *
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    private function prepareStationData(array $item): array
    {
        $stationData = $this->normalizeStatus($item);

        if (! empty($item['category_name'])) {
            $cat = RadioCategory::firstOrCreate([
                'slug' => Str::slug($item['category_name']),
            ], [
                'name' => $item['category_name'],
            ]);
            $stationData['category_id'] = $cat->id;
        }

        unset($stationData['category_name'], $stationData['collections']);

        // Tag source of truth is the taxonomy-derived list; prefer it over the
        // raw `tags` JSON column so a station whose column is stale or empty
        // still round-trips its actual tags.
        if (isset($item['tags_list']) && is_array($item['tags_list'])) {
            $stationData['tags'] = array_values($item['tags_list']);
        }
        unset($stationData['tags_list']);

        return $stationData;
    }

    /**
     * Display imports page.
     */
    public function imports(): Response
    {
        return Inertia::render('radio/Imports');
    }

    /**
     * Export all stations configurations as JSON.
     */
    public function export(): SymfonyResponse
    {
        Gate::authorize('radio.view');

        $stations = RadioStation::with(['category', 'taxonomies', 'collections'])->get();
        $exportData = [];

        foreach ($stations as $station) {
            $category = $station->category;
            $tags = $station->taxonomies
                ->where('type', 'tag')
                ->pluck('name')
                ->values()
                ->all();

            $exportData[] = [
                'provider' => $station->provider,
                'name' => $station->name,
                'frequency' => $station->frequency,
                'slug' => $station->slug,
                'description' => $station->description,
                'website' => $station->website,
                'country' => $station->country,
                'city' => $station->city,
                'language' => $station->language,
                'genre' => $station->genre,
                'tags' => $station->tags,
                'status' => $station->status,
                'visibility' => $station->visibility,
                'stream_url' => $station->stream_url,
                'api_base_url' => $station->api_base_url,
                'station_identifier' => $station->station_identifier,
                'mount_name' => $station->mount_name,
                'codec' => $station->codec,
                'bitrate' => $station->bitrate,
                'supports_metadata' => $station->supports_metadata,
                'supports_history' => $station->supports_history,
                'supports_listeners' => $station->supports_listeners,
                'supports_artwork' => $station->supports_artwork,
                'supports_requests' => $station->supports_requests,
                'seo_title' => $station->seo_title,
                'seo_description' => $station->seo_description,
                'settings_json' => $station->settings_json,
                'category_name' => $category?->name,
                'collections' => $station->collections->pluck('slug')->toArray(),
                'tags_list' => $tags,
            ];
        }

        $json = json_encode($exportData, JSON_PRETTY_PRINT);
        $filename = 'radio_stations_export_'.now()->format('Y_m_d_His').'.json';

        return response($json, 200, [
            'Content-Type' => 'application/json',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    /**
     * Import stations configurations from JSON.
     */
    public function import(Request $request): RedirectResponse
    {
        Gate::authorize('radio.create');

        $request->validate([
            'file' => ['required', 'file', 'mimes:json', 'max:5120'],
            'policy' => ['required', 'string', 'in:overwrite,skip,rename'],
        ]);

        $file = $request->file('file');
        $policy = $request->input('policy');

        $importData = json_decode(file_get_contents($file->getRealPath()), true);

        if (! is_array($importData)) {
            Inertia::flash('toast', ['type' => 'error', 'message' => __('Invalid import file format.')]);

            return redirect()->back();
        }

        $importedCount = 0;
        $updatedCount = 0;
        $skippedCount = 0;

        $urlSafety = app(UrlSafetyGuard::class);

        DB::transaction(function () use ($importData, $policy, $urlSafety, &$importedCount, &$updatedCount, &$skippedCount) {
            foreach ($importData as $item) {
                if (! is_array($item) || empty($item['name']) || ! is_string($item['name'])) {
                    $skippedCount++;

                    continue;
                }

                if (! empty($item['stream_url']) && (! is_string($item['stream_url']) || ! $urlSafety->isAllowed($item['stream_url']))) {
                    $skippedCount++;

                    continue;
                }

                $slug = ! empty($item['slug']) && is_string($item['slug'])
                    ? $item['slug']
                    : Str::slug($item['name']);
                $existing = RadioStation::where('slug', $slug)->first();

                if ($existing) {
                    if ($policy === 'skip') {
                        $skippedCount++;

                        continue;
                    }

                    if ($policy === 'overwrite') {
                        $stationData = $this->prepareStationData($item);

                        $this->stationService->update($existing, $stationData);

                        if (isset($item['collections']) && is_array($item['collections'])) {
                            $collectionIds = [];
                            foreach ($item['collections'] as $cSlug) {
                                $cName = ucwords(str_replace('-', ' ', (string) $cSlug));
                                $coll = RadioCollection::firstOrCreate(['slug' => $cSlug], ['name' => $cName]);
                                $collectionIds[] = $coll->id;
                            }
                            $existing->collections()->sync($collectionIds);
                        }

                        $updatedCount++;

                        continue;
                    }

                    if ($policy === 'rename') {
                        $originalSlug = $slug;
                        $count = 1;
                        while (RadioStation::where('slug', $slug)->exists()) {
                            $slug = $originalSlug.'-'.$count++;
                        }
                        $item['slug'] = $slug;
                        $item['name'] = $item['name'].' (Imported)';
                    }
                }

                $stationData = $this->prepareStationData($item);

                $newStation = $this->stationService->create($stationData);

                if (isset($item['collections']) && is_array($item['collections'])) {
                    $collectionIds = [];
                    foreach ($item['collections'] as $cSlug) {
                        $cName = ucwords(str_replace('-', ' ', (string) $cSlug));
                        $coll = RadioCollection::firstOrCreate(['slug' => $cSlug], ['name' => $cName]);
                        $collectionIds[] = $coll->id;
                    }
                    $newStation->collections()->sync($collectionIds);
                }

                $importedCount++;
            }
        });

        $message = sprintf(
            __('Import completed: %d imported, %d updated, %d skipped.'),
            $importedCount,
            $updatedCount,
            $skippedCount
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return redirect()->back();
    }
}
