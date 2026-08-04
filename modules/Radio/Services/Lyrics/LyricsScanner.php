<?php

declare(strict_types=1);

namespace Modules\Radio\Services\Lyrics;

use Illuminate\Support\Facades\Storage;

/**
 * Scans the stored .lrc library, classifies each file as valid/static/invalid,
 * and returns corpus-wide totals plus a bounded, filtered result window.
 */
final class LyricsScanner
{
    /**
     * Matches LRC timestamps: mm:ss, mm:ss.s/m/mm, hh:mm:ss(.s/m/mm), [00:0] 1-digit seconds,
     * and [1:30]. Ignored: metadata tags like [ti:], [ar:], [offset:+500].
     */
    private const TIMESTAMP_REGEX = '/\[\d+(?::\d+){1,2}(?:\.\d+)?s?\]|\[\d+(?:\.\d+)?s\]/';

    public const STATUS_ALL = 'all';

    public const STATUSES = ['all', 'valid', 'static', 'invalid'];

    public const MAX_PER_PAGE = 200;

    public function __construct(
        private readonly string $directory = 'lyrics/lrc'
    ) {}

    /**
     * Scan storage and return totals plus the requested result window.
     *
     * @return array{
     *   total: int,
     *   valid: int,
     *   static: int,
     *   invalid: int,
     *   filtered_total: int,
     *   current_page: int,
     *   per_page: int,
     *   last_page: int,
     *   results: list<array{filename: string, status: string, synced_lines: int, total_lines: int}>
     * }
     */
    public function scan(string $statusFilter, ?string $search, int $page, int $perPage): array
    {
        $perPage = min(max($perPage, 1), self::MAX_PER_PAGE);
        $page = max($page, 1);
        $offset = ($page - 1) * $perPage;

        $total = 0;
        $valid = 0;
        $static = 0;
        $invalid = 0;
        $filteredTotal = 0;
        $results = [];

        foreach ($this->files() as $file) {
            if (pathinfo($file, PATHINFO_EXTENSION) !== 'lrc') {
                continue;
            }

            $total++;
            $filename = pathinfo($file, PATHINFO_BASENAME);

            if ($search !== null && $search !== '' && stripos($filename, $search) === false) {
                continue;
            }

            $scan = $this->classify($file);

            if ($scan['status'] === 'valid') {
                $valid++;
            } elseif ($scan['status'] === 'static') {
                $static++;
            } else {
                $invalid++;
            }

            if ($statusFilter !== self::STATUS_ALL && $statusFilter !== $scan['status']) {
                continue;
            }

            $index = $filteredTotal++;
            if ($index >= $offset && count($results) < $perPage) {
                $results[] = [
                    'filename' => $filename,
                    'status' => $scan['status'],
                    'synced_lines' => $scan['synced_lines'],
                    'total_lines' => $scan['total_lines'],
                ];
            }
        }

        $lastPage = max((int) ceil($filteredTotal / $perPage), 1);

        return [
            'total' => $total,
            'valid' => $valid,
            'static' => $static,
            'invalid' => $invalid,
            'filtered_total' => $filteredTotal,
            'current_page' => min($page, $lastPage),
            'per_page' => $perPage,
            'last_page' => $lastPage,
            'results' => $results,
        ];
    }

    /**
     * Classify a single .lrc file.
     *
     * @return array{status: string, synced_lines: int, total_lines: int}
     */
    protected function classify(string $file): array
    {
        $content = Storage::disk('local')->get($file);

        if (! is_string($content) || trim($content) === '') {
            return ['status' => 'invalid', 'synced_lines' => 0, 'total_lines' => 0];
        }

        $lines = preg_split('/\r\n|\r|\n/', $content) ?: [];
        $totalLines = count($lines);
        $timestamps = [];

        foreach ($lines as $line) {
            if (preg_match_all(self::TIMESTAMP_REGEX, $line, $matches)) {
                foreach ($matches[0] as $tag) {
                    $timestamps[] = $tag;
                }
            }
        }

        // A file is valid only when it carries >1 unique timestamp; a dummy
        // all-zero [00:0] header set classifies as static.
        if (count($timestamps) > 0 && count(array_unique($timestamps)) > 1) {
            return ['status' => 'valid', 'synced_lines' => count($timestamps), 'total_lines' => $totalLines];
        }

        return ['status' => 'static', 'synced_lines' => 0, 'total_lines' => $totalLines];
    }

    /**
     * @return list<string>
     */
    protected function files(): array
    {
        $paths = [];
        foreach (Storage::disk('local')->files($this->directory) as $path) {
            $paths[] = $path;
        }

        return $paths;
    }
}
