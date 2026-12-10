<?php

namespace Modules\Radio\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Radio\Services\Lyrics\LyricsScanner;
use Modules\Radio\Services\Lyrics\XLocalProvider;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class StationLyricsController extends Controller
{
    /**
     * Display the lyrics file manager.
     */
    public function lyricsManager(Request $request): Response
    {
        if (Setting::get('lyrics_plugin_enabled', 'false') !== 'true') {
            abort(403, 'Lyrics plugin is disabled.');
        }

        $search = $request->input('search');
        $page = max((int) $request->input('page', 1), 1);
        $perPage = 50;

        $lrcFiles = [];
        try {
            $storageFiles = Storage::disk('local')->files('lyrics/lrc');
            foreach ($storageFiles as $file) {
                if (pathinfo($file, PATHINFO_EXTENSION) === 'lrc') {
                    $basename = pathinfo($file, PATHINFO_BASENAME);
                    if ($search) {
                        if (stripos($basename, $search) !== false) {
                            $lrcFiles[] = $file;
                        }
                    } else {
                        $lrcFiles[] = $file;
                    }
                }
            }
        } catch (\Throwable) {
            // storage doesn't exist yet or empty
        }

        // Natural sort by filename (case-insensitive alphabetical)
        natcasesort($lrcFiles);
        // Convert back to index array after natcasesort
        $lrcFiles = array_values($lrcFiles);

        $totalCount = count($lrcFiles);
        $lastPage = max((int) ceil($totalCount / $perPage), 1);
        $page = min($page, $lastPage);
        $offset = ($page - 1) * $perPage;

        $pagedFiles = array_slice($lrcFiles, $offset, $perPage);
        $filesData = [];

        foreach ($pagedFiles as $file) {
            try {
                $filesData[] = [
                    'name' => pathinfo($file, PATHINFO_BASENAME),
                    'size' => $this->formatBytes(Storage::disk('local')->size($file)),
                    'uploaded_at' => Carbon::createFromTimestamp(Storage::disk('local')->lastModified($file))->toIso8601String(),
                ];
            } catch (\Throwable) {
                // skip file if deleted in the meantime
            }
        }

        $paginator = new LengthAwarePaginator(
            $filesData,
            $totalCount,
            $perPage,
            $page,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );

        return Inertia::render('radio/LyricsManager', [
            'files' => $paginator->toArray(),
            'filters' => [
                'search' => $search,
            ],
            'max_file_uploads' => max((int) ini_get('max_file_uploads'), 1),
        ]);
    }

    /**
     * Check if any files from the uploaded batch already exist in the lyrics directory.
     */
    public function checkLyricDuplicates(Request $request): SymfonyResponse
    {
        if (Setting::get('lyrics_plugin_enabled', 'false') !== 'true') {
            abort(403, 'Lyrics plugin is disabled.');
        }

        $request->validate([
            'files' => 'required|array',
            'files.*' => 'required|string',
        ]);

        $filenames = $request->input('files');
        $duplicates = [];

        // Build set of existing filenames for O(1) high-speed duplicate checking
        $existingFilesMap = [];
        try {
            $storageFiles = Storage::disk('local')->files('lyrics/lrc');
            foreach ($storageFiles as $file) {
                $existingFilesMap[pathinfo($file, PATHINFO_BASENAME)] = true;
            }
        } catch (\Throwable) {
            // disk empty
        }

        foreach ($filenames as $filename) {
            $baseName = $this->sanitizeFilename($filename);
            if (isset($existingFilesMap[$baseName])) {
                $duplicates[] = $baseName;
            }
        }

        return response()->json([
            'duplicates' => array_values(array_unique($duplicates)),
        ]);
    }

    /**
     * Upload one or more .lrc files in batch.
     */
    public function uploadLyricFile(Request $request): SymfonyResponse
    {
        if (Setting::get('lyrics_plugin_enabled', 'false') !== 'true') {
            abort(403, 'Lyrics plugin is disabled.');
        }

        $request->validate([
            'file' => 'nullable|file|max:1024',
            'files' => 'nullable|array',
            'files.*' => 'file|max:1024',
        ]);

        $uploadedFiles = [];
        if ($request->hasFile('files')) {
            $uploadedFiles = $request->file('files');
        } elseif ($request->hasFile('file')) {
            $uploadedFiles = [$request->file('file')];
        }

        if (empty($uploadedFiles)) {
            return response()->json([
                'status' => 'error',
                'message' => __('No valid files provided for upload.'),
            ], 422);
        }

        $overwrite = filter_var($request->input('overwrite', 'true'), FILTER_VALIDATE_BOOLEAN);

        // Pre-build set of existing filenames for O(1) checks
        $existingFilesMap = [];
        try {
            $storageFiles = Storage::disk('local')->files('lyrics/lrc');
            foreach ($storageFiles as $f) {
                $existingFilesMap[pathinfo($f, PATHINFO_BASENAME)] = true;
            }
        } catch (\Throwable) {
            // empty
        }

        $uploadedCount = 0;
        $skippedCount = 0;
        $failedCount = 0;

        foreach ($uploadedFiles as $file) {
            if (strtolower($file->getClientOriginalExtension()) !== 'lrc') {
                $failedCount++;

                continue;
            }

            $filename = $this->sanitizeFilename($file->getClientOriginalName());
            $filePath = 'lyrics/lrc/'.$filename;

            if (! $overwrite && isset($existingFilesMap[$filename])) {
                $skippedCount++;

                continue;
            }

            try {
                $file->storeAs('lyrics/lrc', $filename, 'local');
                $existingFilesMap[$filename] = true;
                $uploadedCount++;
            } catch (\Throwable) {
                $failedCount++;
            }
        }

        if ($uploadedCount > 0) {
            XLocalProvider::flushLocalIndex();
        }

        if ($request->wantsJson()) {
            return response()->json([
                'status' => 'success',
                'uploaded' => $uploadedCount,
                'skipped' => $skippedCount,
                'failed' => $failedCount,
                'message' => __('Uploaded :uploaded files, skipped :skipped, failed :failed.', [
                    'uploaded' => $uploadedCount,
                    'skipped' => $skippedCount,
                    'failed' => $failedCount,
                ]),
            ]);
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Files uploaded successfully.'),
        ]);

        return redirect()->back();
    }

    /**
     * Delete a .lrc file.
     */
    public function deleteLyricFile(string $filename): RedirectResponse
    {
        if (Setting::get('lyrics_plugin_enabled', 'false') !== 'true') {
            abort(403, 'Lyrics plugin is disabled.');
        }

        $filename = basename($filename);
        $filePath = 'lyrics/lrc/'.$filename;

        if (Storage::disk('local')->exists($filePath)) {
            Storage::disk('local')->delete($filePath);
            XLocalProvider::flushLocalIndex();
            Inertia::flash('toast', [
                'type' => 'success',
                'message' => __('Lyric file deleted successfully.'),
            ]);
        } else {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => __('File not found.'),
            ]);
        }

        return redirect()->back();
    }

    /**
     * Get raw content and metadata of a specific .lrc file.
     */
    public function getLyricContent(string $filename): SymfonyResponse
    {
        if (Setting::get('lyrics_plugin_enabled', 'false') !== 'true') {
            abort(403, 'Lyrics plugin is disabled.');
        }

        $filename = basename($filename);

        if (pathinfo($filename, PATHINFO_EXTENSION) !== 'lrc') {
            return response()->json(['error' => 'Invalid file format. Only .lrc files are accessible.'], 400);
        }

        $filePath = 'lyrics/lrc/'.$filename;

        if (! Storage::disk('local')->exists($filePath)) {
            return response()->json(['error' => 'File not found'], 404);
        }

        $size = Storage::disk('local')->size($filePath);
        $maxBytes = 5 * 1024 * 1024;
        $isTruncated = $size > $maxBytes;

        $stream = Storage::disk('local')->readStream($filePath);
        $content = $stream !== false ? stream_get_contents($stream, $maxBytes) : '';
        if (is_resource($stream)) {
            fclose($stream);
        }

        $lastModified = Carbon::createFromTimestamp(Storage::disk('local')->lastModified($filePath))->toIso8601String();

        return response()->json([
            'filename' => $filename,
            'content' => $content,
            'size' => $this->formatBytes($size),
            'uploaded_at' => $lastModified,
            'is_truncated' => $isTruncated,
        ]);
    }

    /**
     * Audit and scan all stored .lrc files for format validity and timestamp synchronization.
     */
    public function scanLyrics(Request $request): SymfonyResponse
    {
        if (Setting::get('lyrics_plugin_enabled', 'false') !== 'true') {
            abort(403, 'Lyrics plugin is disabled.');
        }

        $validated = $request->validate([
            'status' => ['sometimes', 'in:all,valid,static,invalid'],
            'per_page' => ['sometimes', 'integer', 'min:1'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'search' => ['sometimes', 'nullable', 'string', 'max:255'],
        ]);

        $page = (int) ($validated['page'] ?? 1);
        $perPage = (int) ($validated['per_page'] ?? 50);
        $statusFilter = $validated['status'] ?? LyricsScanner::STATUS_ALL;
        $search = $validated['search'] ?? null;

        $scan = app(LyricsScanner::class)->scan($statusFilter, $search, $page, $perPage);

        return response()->json($scan);
    }

    protected function sanitizeFilename(string $name): string
    {
        $basename = basename($name);
        // Strip control characters (\x00-\x1F, \x7F) and path traversal separators (/ and \)
        $sanitized = preg_replace('/[\x00-\x1F\x7F\/\\\\]/u', '', $basename);
        $sanitized = trim($sanitized ?? '');

        if (empty($sanitized)) {
            return 'unnamed_lyric.lrc';
        }

        return $sanitized;
    }

    protected function formatBytes(int $bytes, int $precision = 2): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= (1 << (10 * $pow));

        return round($bytes, $precision).' '.$units[$pow];
    }
}
