<?php

namespace Modules\News\Services;

use Illuminate\Validation\ValidationException;
use Modules\Radio\Models\RadioStation;

/**
 * Per-station newsroom settings, stored in
 * radio_stations.settings_json.newsroom = {"enabled": bool, "path": string}.
 *
 * The newsroom is available only when the station is premium (Pro) AND the
 * flag is on; see isAvailable().
 */
final class NewsroomSettings
{
    /**
     * Key inside radio_stations.settings_json.
     */
    public const SETTINGS_KEY = 'newsroom';

    /**
     * Allowed newsroom path segment: lowercase words joined by single hyphens.
     */
    public const PATH_PATTERN = '[a-z0-9]+(?:-[a-z0-9]+)*';

    public const PATH_MAX_LENGTH = 40;

    public function __construct(
        public readonly bool $enabled,
        public readonly string $path,
    ) {}

    public static function forStation(RadioStation $station): self
    {
        $stored = $station->settings_json[self::SETTINGS_KEY] ?? [];
        $stored = is_array($stored) ? $stored : [];
        $path = is_string($stored['path'] ?? null) && self::isValidPath($stored['path'])
            ? $stored['path']
            : self::defaultPath();

        return new self(
            enabled: filter_var($stored['enabled'] ?? false, FILTER_VALIDATE_BOOLEAN),
            path: $path,
        );
    }

    /**
     * Whether the station's newsroom is usable: premium station + flag on.
     */
    public static function isAvailable(RadioStation $station): bool
    {
        return self::forStation($station)->enabled && $station->isPremium();
    }

    /**
     * Persist the settings, keeping every other settings_json key intact.
     *
     * @throws ValidationException when the path is not a valid segment
     */
    public static function save(RadioStation $station, bool $enabled, ?string $path = null): self
    {
        $path = $path === null || $path === '' ? self::defaultPath() : strtolower(trim($path));

        if (! self::isValidPath($path)) {
            throw ValidationException::withMessages([
                'newsroom.path' => __('news.validation.path_format'),
            ]);
        }

        $settings = $station->settings_json ?? [];
        $settings[self::SETTINGS_KEY] = ['enabled' => $enabled, 'path' => $path];
        $station->settings_json = $settings;
        $station->save();

        return new self($enabled, $path);
    }

    public static function isValidPath(string $path): bool
    {
        return strlen($path) <= self::PATH_MAX_LENGTH
            && preg_match('/^'.self::PATH_PATTERN.'$/', $path) === 1;
    }

    public static function defaultPath(): string
    {
        return (string) config('news.default_path', 'berita');
    }
}
