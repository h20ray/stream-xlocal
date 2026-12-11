<?php

namespace Tests\Feature\News\Partner\Concerns;

use App\Models\User;
use App\UserRole;
use Modules\News\Enums\NewsroomRole;
use Modules\Radio\Models\RadioStation;
use Tests\Feature\News\Concerns\CreatesNewsroomStations;

trait ActsInNewsroom
{
    use CreatesNewsroomStations;

    /**
     * Called by Laravel's setUpTraits(). Pages render without a Vite build.
     */
    protected function setUpActsInNewsroom(): void
    {
        $this->withoutVite();
    }

    /**
     * Premium, newsroom-enabled station owned by a fresh user.
     */
    protected function newsroomStation(bool $premium = true, bool $enabled = true): RadioStation
    {
        $owner = User::factory()->create();

        return $this->createStation(['user_id' => $owner->id], $premium, $enabled);
    }

    /**
     * A user for one row of the policy matrix: owner (station user_id),
     * editor, author, contributor, none (plain user), admin (global).
     */
    protected function actor(string $role, RadioStation $station): User
    {
        return match ($role) {
            'owner' => User::query()->findOrFail($station->user_id),
            'none' => User::factory()->create(),
            'admin' => User::factory()->create(['role' => UserRole::Admin->value]),
            default => $this->createMember($station, NewsroomRole::from($role)),
        };
    }

    /**
     * @return array<string, array{string}>
     */
    public static function memberRoles(): array
    {
        return [
            'owner' => ['owner'],
            'editor' => ['editor'],
            'author' => ['author'],
            'contributor' => ['contributor'],
            'global admin' => ['admin'],
        ];
    }
}
