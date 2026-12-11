<?php

namespace Modules\News\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Modules\News\Models\NewsMedia;

/**
 * @extends Factory<NewsMedia>
 */
class NewsMediaFactory extends Factory
{
    protected $model = NewsMedia::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $path = 'news/0/'.now()->format('Y/m').'/'.Str::random(32).'.webp';

        return [
            'station_id' => fn (): int => NewsPostFactory::makeStation()->id,
            'uploaded_by' => null,
            'path' => $path,
            'url' => '/storage/'.$path,
            'original_name' => fake()->word().'.jpg',
            'alt' => null,
            'width' => 1200,
            'height' => 800,
            'size' => 120_000,
        ];
    }
}
