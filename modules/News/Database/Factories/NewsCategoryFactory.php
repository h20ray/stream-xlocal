<?php

namespace Modules\News\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Modules\News\Models\NewsCategory;

/**
 * @extends Factory<NewsCategory>
 */
class NewsCategoryFactory extends Factory
{
    /**
     * @var class-string<NewsCategory>
     */
    protected $model = NewsCategory::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->word().' '.fake()->word();

        return [
            'station_id' => fn (): int => NewsPostFactory::makeStation()->id,
            'parent_id' => null,
            'name' => Str::title($name),
            'slug' => Str::slug($name),
            'sort' => 0,
        ];
    }
}
