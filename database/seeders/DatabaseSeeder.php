<?php

namespace Database\Seeders;

use App\Models\User;
use App\UserRole;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Modules\Radio\Database\Seeders\RadioReferenceDataSeeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        User::updateOrCreate(
            ['email' => 'andoru.ray@gmail.com'],
            [
                'name' => 'Andoru Ray',
                'password' => bcrypt('admin'),
                'role' => UserRole::SuperAdmin,
                'email_verified_at' => now(),
                'password_changed_at' => now(),
            ]
        );

        $this->call(RadioReferenceDataSeeder::class);
    }
}
