<?php

namespace Tests\Unit\Radio;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Radio\Models\RadioTrack;
use Modules\Radio\Models\RadioTrackVariant;
use Modules\Radio\Services\Analytics\CanonicalTrackResolver;
use Modules\Radio\Services\Analytics\ItunesTrackLookup;
use Modules\Radio\Services\Analytics\TrackSanitizer;
use Tests\TestCase;

class CanonicalTrackResolverTest extends TestCase
{
    use RefreshDatabase;

    protected CanonicalTrackResolver $resolver;

    protected function setUp(): void
    {
        parent::setUp();
        $this->resolver = new CanonicalTrackResolver(new TrackSanitizer, new ItunesTrackLookup(new TrackSanitizer));
    }

    public function test_resolves_local_track_first_without_mangling_artist(): void
    {
        // Pre-create canonical parent track and variant
        $parent = RadioTrack::create([
            'canonical_title' => 'Gajah',
            'canonical_artist' => 'Tulus',
            'slug' => 'tulus-gajah',
            'genre' => 'Pop',
            'play_count' => 5,
        ]);

        RadioTrackVariant::create([
            'track_id' => $parent->id,
            'variant_title' => 'Gajah',
            'variant_artist' => 'Tulus',
            'version_type' => 'original',
            'genre' => 'Pop',
            'artwork_url' => 'https://example.com/tulus.jpg',
            'play_count' => 5,
        ]);

        $result = $this->resolver->resolve('Gajah', 'Tulus');

        $this->assertSame('Gajah', $result->canonicalTitle);
        $this->assertSame('Tulus', $result->canonicalArtist);
        $this->assertSame('Pop', $result->genre);
        $this->assertSame('https://example.com/tulus.jpg', $result->artworkUrl);
    }
}
