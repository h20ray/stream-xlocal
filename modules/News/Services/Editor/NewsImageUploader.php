<?php

namespace Modules\News\Services\Editor;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Modules\News\Models\NewsMedia;
use Modules\Radio\Models\RadioStation;
use Modules\Radio\Services\Image\RadioImageUploadService;

/**
 * Stores newsroom images with the app's existing image pipeline
 * (RadioImageUploadService: resize + WebP on the public disk), under a
 * per-station prefix: news/{station_id}/{yyyy}/{mm}/{random}.webp.
 */
class NewsImageUploader extends RadioImageUploadService
{
    private const DISK = 'public';

    /**
     * Longest side of a stored news image, in pixels. Large enough for a
     * full-width article image, small enough for phones on mobile data.
     */
    public const MAX_DIMENSION = 1920;

    public function store(RadioStation $station, UploadedFile $file, User $uploader, ?string $alt = null): NewsMedia
    {
        $content = $this->convertToWebp($file, self::MAX_DIMENSION, self::MAX_DIMENSION, 82);
        $path = sprintf('news/%d/%s/%s.webp', $station->id, now()->format('Y/m'), Str::random(32));

        Storage::disk(self::DISK)->put($path, $content);

        $size = @getimagesizefromstring($content);

        return NewsMedia::create([
            'station_id' => $station->id,
            'uploaded_by' => $uploader->id,
            'path' => $path,
            'url' => Storage::disk(self::DISK)->url($path),
            'original_name' => Str::limit($file->getClientOriginalName(), 250, ''),
            'alt' => $alt,
            'width' => $size !== false ? $size[0] : null,
            'height' => $size !== false ? $size[1] : null,
            'size' => strlen($content),
        ]);
    }

    public function delete(NewsMedia $media): void
    {
        Storage::disk(self::DISK)->delete($media->path);
        $media->delete();
    }
}
