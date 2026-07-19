<?php

namespace Modules\Radio\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RadioReferenceDataSeeder extends Seeder
{
    /**
     * Default radio station categories.
     */
    protected array $categories = [
        'Music' => 'General music programming across various genres',
        'News/Talk' => 'News updates, talk shows, opinion, and current affairs',
        'Sports' => 'Live sports coverage, sports talk, and analysis',
        'Religious' => 'Religious and spiritual programming',
        'Community' => 'Local community radio, public access programming',
        'Educational' => 'Campus, school, and educational programming',
        'Public Radio' => 'Public broadcasting, non-commercial programming',
        'Variety' => 'Mixed-format programming spanning multiple genres',
        'Ethnic/Multicultural' => 'Programming for specific cultural or language communities',
        'Business/Finance' => 'Business news, financial markets, and economic analysis',
    ];

    /**
     * Default radio music genres/formats.
     */
    protected array $genres = [
        // Pop & Mainstream
        'Pop',
        'Top 40 / CHR',
        'Adult Contemporary',
        'K-Pop',
        'J-Pop',
        'Mandopop',

        // Rock
        'Rock',
        'Classic Rock',
        'Alternative / Indie',
        'Metal',
        'Punk',
        'Hard Rock',

        // Urban & Rhythmic
        'Hip Hop / Rap',
        'R&B / Soul',
        'Reggae',
        'Dancehall',

        // Electronic & Dance
        'Electronic / Dance',
        'House',
        'Techno',
        'Trance',
        'Drum and Bass',

        // Jazz, Blues & Soul
        'Jazz',
        'Smooth Jazz',
        'Blues',

        // Classical & Arts
        'Classical',
        'Opera',

        // Country & Folk
        'Country',
        'Folk',
        'Americana',
        'Bluegrass',

        // World & Regional
        'World / International',
        'Latin',
        'Salsa / Merengue',
        'Regional Mexican',
        'Bollywood / Indian',
        'Afrobeat',

        // Indonesian (regional relevance)
        'Dangdut',
        'Koplo',
        'Campursari',
        'Sundanese',
        'Javanese',
        'Balinese',

        // Religious & Inspirational
        'Gospel',
        'Christian Contemporary',
        'Islamic / Nasyid',
        'Inspirational',

        // Easy Listening & Nostalgia
        'Easy Listening',
        'Oldies',
        'Golden Oldies',

        // Talk & Spoken
        'Talk / Interview',
        'News / Information',
        'Comedy',
        'Storytelling / Drama',
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->seedCategories();
        $this->seedGenres();
    }

    /**
     * Seed default radio categories.
     */
    protected function seedCategories(): void
    {
        foreach ($this->categories as $name => $description) {
            DB::table('radio_taxonomies')->insertOrIgnore([
                'type' => 'category',
                'name' => $name,
                'slug' => Str::slug($name),
                'description' => $description,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /**
     * Seed default radio genres.
     */
    protected function seedGenres(): void
    {
        foreach ($this->genres as $name) {
            DB::table('radio_taxonomies')->insertOrIgnore([
                'type' => 'genre',
                'name' => $name,
                'slug' => Str::slug($name),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
