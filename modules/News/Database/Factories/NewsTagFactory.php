<?php

namespace Modules\News\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Modules\News\Models\NewsTag;

/**
 * @extends Factory<NewsTag>
 */
class NewsTagFactory extends Factory
{
    /**
     * @var class-string<NewsTag>
     */
    protected $model = NewsTag::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->word().' '.fake()->unique()->word();

        return [
            'station_id' => fn (): int => NewsPostFactory::makeStation()->id,
            'name' => $name,
            'slug' => Str::slug($name),
        ];
    }
}
