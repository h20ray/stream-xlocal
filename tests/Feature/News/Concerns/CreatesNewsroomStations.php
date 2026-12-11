<?php

namespace Tests\Feature\News\Concerns;

use App\Models\User;
use Modules\News\Enums\NewsroomRole;
use Modules\News\Services\NewsroomSettings;
use Modules\Radio\Models\RadioStation;
use Modules\Radio\Models\RadioStationPromotion;

trait CreatesNewsroomStations
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function createStation(array $attributes = [], bool $premium = true, bool $newsroomEnabled = true, ?string $newsPath = null): RadioStation
    {
        $slug = $attributes['slug'] ?? 'station-'.fake()->unique()->numberBetween(1000, 999999);

        $station = RadioStation::create(array_merge([
            'provider' => 'manual',
            'name' => 'Test Station '.$slug,
            'slug' => $slug,
            'status' => 'published',
            'visibility' => 'public',
            'stream_url' => 'https://example.com/'.$slug,
        ], $attributes));

        if ($premium) {
            RadioStationPromotion::create(['station_id' => $station->id, 'type' => 'premium']);
        }

        NewsroomSettings::save($station, $newsroomEnabled, $newsPath);

        return $station->fresh();
    }

    protected function createMember(RadioStation $station, NewsroomRole $role, array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        $station->newsroomMembers()->attach($user->id, ['newsroom_role' => $role->value]);

        return $user;
    }
}
