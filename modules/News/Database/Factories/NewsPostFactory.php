<?php

namespace Modules\News\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Modules\News\Enums\NewsPostStatus;
use Modules\News\Models\NewsPost;
use Modules\Radio\Models\RadioStation;

/**
 * @extends Factory<NewsPost>
 */
class NewsPostFactory extends Factory
{
    /**
     * @var class-string<NewsPost>
     */
    protected $model = NewsPost::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->unique()->sentence(6);

        return [
            'station_id' => fn (): int => self::makeStation()->id,
            'author_id' => null,
            'byline' => null,
            'title' => $title,
            'slug' => Str::slug($title),
            'excerpt' => fake()->sentence(12),
            'body' => '<p>'.fake()->paragraph().'</p>',
            'status' => NewsPostStatus::Draft,
            'is_featured' => false,
            'featured_image_url' => null,
            'published_at' => null,
        ];
    }

    public function published(): static
    {
        return $this->state(fn (): array => [
            'status' => NewsPostStatus::Published,
            'published_at' => now()->subHour(),
        ]);
    }

    public function pending(): static
    {
        return $this->state(fn (): array => ['status' => NewsPostStatus::Pending]);
    }

    public function scheduled(): static
    {
        return $this->state(fn (): array => [
            'status' => NewsPostStatus::Scheduled,
            'published_at' => now()->addDay(),
        ]);
    }

    public function trashed(): static
    {
        return $this->state(fn (): array => ['status' => NewsPostStatus::Trash]);
    }

    public function featured(): static
    {
        return $this->state(fn (): array => ['is_featured' => true]);
    }

    /**
     * Minimal published station for posts created without an explicit one.
     */
    public static function makeStation(): RadioStation
    {
        $slug = 'news-station-'.Str::lower(Str::random(8));

        return RadioStation::create([
            'provider' => 'manual',
            'name' => 'News Station '.Str::upper(Str::random(4)),
            'slug' => $slug,
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://example.com/'.$slug,
        ]);
    }
}
