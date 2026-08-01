<?php

namespace Modules\Radio\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Radio\Models\RadioSanitizationRule;
use Modules\Radio\Services\Analytics\TrackSanitizer;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SanitizationRuleController extends Controller
{
    /**
     * Display the sanitization rules manager UI.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('radio.manage');

        $rules = RadioSanitizationRule::orderBy('rule_type')
            ->orderBy('pattern_from')
            ->get();

        return Inertia::render('radio/plugins/SanitizationManager', [
            'rules' => $rules,
        ]);
    }

    /**
     * Store a new sanitization rule.
     */
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('radio.manage');

        $validated = $request->validate([
            'rule_type' => 'required|string|in:artist_variant,track_variant,noise_pattern,preserve_acronym',
            'pattern_from' => 'required|string|max:255',
            'replacement_to' => 'nullable|string|max:255',
            'is_active' => 'boolean',
            'notes' => 'nullable|string|max:255',
        ]);

        RadioSanitizationRule::create($validated);

        return back()->with('success', 'Sanitization rule created successfully.');
    }

    /**
     * Update an existing sanitization rule.
     */
    public function update(Request $request, RadioSanitizationRule $rule): RedirectResponse
    {
        Gate::authorize('radio.manage');

        $validated = $request->validate([
            'rule_type' => 'required|string|in:artist_variant,track_variant,noise_pattern,preserve_acronym',
            'pattern_from' => 'required|string|max:255',
            'replacement_to' => 'nullable|string|max:255',
            'is_active' => 'boolean',
            'notes' => 'nullable|string|max:255',
        ]);

        $rule->update($validated);

        return back()->with('success', 'Sanitization rule updated successfully.');
    }

    /**
     * Delete a sanitization rule.
     */
    public function destroy(RadioSanitizationRule $rule): RedirectResponse
    {
        Gate::authorize('radio.manage');

        $rule->delete();

        return back()->with('success', 'Sanitization rule deleted.');
    }

    /**
     * Export all active rules as a formatted JSON stream.
     */
    public function exportJson(): StreamedResponse
    {
        Gate::authorize('radio.manage');

        $rules = RadioSanitizationRule::active()->get();

        $data = [
            'version' => '1.0',
            'exported_at' => now()->toIso8601String(),
            'artist_variants' => $rules->where('rule_type', 'artist_variant')
                ->pluck('replacement_to', 'pattern_from'),
            'track_variants' => $rules->where('rule_type', 'track_variant')
                ->pluck('replacement_to', 'pattern_from'),
            'noise_patterns' => $rules->where('rule_type', 'noise_pattern')
                ->pluck('pattern_from')
                ->values(),
            'preserve_acronyms' => $rules->where('rule_type', 'preserve_acronym')
                ->pluck('pattern_from')
                ->values(),
        ];

        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return response()->streamDownload(function () use ($json) {
            echo $json;
        }, 'sanitization.json', ['Content-Type' => 'application/json']);
    }

    /**
     * Bulk import sanitization rules from an uploaded JSON file.
     */
    public function importJson(Request $request): RedirectResponse
    {
        Gate::authorize('radio.manage');

        $request->validate([
            'file' => 'required|file|mimes:json,txt|max:2048',
        ]);

        $path = $request->file('file')->getRealPath();
        $content = $path !== false ? file_get_contents($path) : false;

        if ($content === false) {
            return back()->withErrors(['file' => 'Unable to read uploaded file.']);
        }

        $data = json_decode($content, true);

        if (! is_array($data)) {
            return back()->withErrors(['file' => 'Invalid JSON structure.']);
        }

        $imported = 0;

        RadioSanitizationRule::withoutEvents(function () use ($data, &$imported) {
            if (isset($data['artist_variants']) && is_array($data['artist_variants'])) {
                foreach ($data['artist_variants'] as $from => $to) {
                    RadioSanitizationRule::updateOrCreate(
                        ['rule_type' => 'artist_variant', 'pattern_from' => (string) $from],
                        ['replacement_to' => (string) $to, 'is_active' => true]
                    );
                    $imported++;
                }
            }

            if (isset($data['track_variants']) && is_array($data['track_variants'])) {
                foreach ($data['track_variants'] as $from => $to) {
                    RadioSanitizationRule::updateOrCreate(
                        ['rule_type' => 'track_variant', 'pattern_from' => (string) $from],
                        ['replacement_to' => (string) $to, 'is_active' => true]
                    );
                    $imported++;
                }
            }

            if (isset($data['noise_patterns']) && is_array($data['noise_patterns'])) {
                foreach ($data['noise_patterns'] as $pattern) {
                    RadioSanitizationRule::updateOrCreate(
                        ['rule_type' => 'noise_pattern', 'pattern_from' => (string) $pattern],
                        ['is_active' => true]
                    );
                    $imported++;
                }
            }

            if (isset($data['preserve_acronyms']) && is_array($data['preserve_acronyms'])) {
                foreach ($data['preserve_acronyms'] as $acronym) {
                    RadioSanitizationRule::updateOrCreate(
                        ['rule_type' => 'preserve_acronym', 'pattern_from' => (string) $acronym],
                        ['is_active' => true]
                    );
                    $imported++;
                }
            }
        });

        RadioSanitizationRule::flushRuleCache();

        return back()->with('success', "Imported {$imported} sanitization rules successfully.");
    }

    /**
     * Test raw metadata string against active sanitization rules for live sandbox testing.
     */
    public function testRule(Request $request, TrackSanitizer $sanitizer): JsonResponse
    {
        Gate::authorize('radio.manage');

        $validated = $request->validate([
            'raw_title' => 'required|string',
            'raw_artist' => 'required|string',
        ]);

        $sanitized = $sanitizer->sanitize($validated['raw_title'], $validated['raw_artist']);

        return response()->json([
            'input' => [
                'title' => $validated['raw_title'],
                'artist' => $validated['raw_artist'],
            ],
            'output' => [
                'title' => $sanitized['title'],
                'artist' => $sanitized['artist'],
            ],
        ]);
    }
}
