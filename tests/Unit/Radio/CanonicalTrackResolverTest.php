<?php

namespace Tests\Unit\Radio;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Radio\Models\RadioTrack;
use Modules\Radio\Models\RadioTrackVariant;
use Modules\Radio\Services\Analytics\CanonicalTrackResolver;
use Modules\Radio\Services\Analytics\ItunesTrackLookup;
use Tests\TestCase;

class CanonicalTrackResolverTest extends TestCase
{
    use RefreshDatabase;

    protected CanonicalTrackResolver $resolver;

    protected function setUp(): void
    {
        parent::setUp();
        $this->resolver = app(CanonicalTrackResolver::class);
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

    public function test_does_not_overwrite_original_track_title_with_itunes_remix_title(): void
    {
        $mockLookup = $this->mock(ItunesTrackLookup::class);
        $mockLookup->shouldReceive('lookup')
            ->once()
            ->with("Don't Worry About Me", 'Frances')
            ->andReturn([
                'trackName' => "Don't Worry About Me (T. Williams Remix)",
                'artistName' => 'Frances',
                'primaryGenreName' => 'Pop',
                'artworkUrl100' => 'https://example.com/art.jpg',
                'trackId' => '12345',
            ]);

        $mockLookup->shouldReceive('upgradeArtworkUrl')
            ->andReturn('https://example.com/art-600.jpg');

        // Re-resolve after the mock is bound: the setUp resolver captured the real lookup.
        /** @var CanonicalTrackResolver $resolver */
        $resolver = app(CanonicalTrackResolver::class);
        $result = $resolver->resolve("Don't Worry About Me", 'Frances');

        $this->assertSame("Don't Worry About Me", $result->variantTitle);
        $this->assertSame('Frances', $result->variantArtist);
        $this->assertSame('Pop', $result->genre);
        $this->assertSame('https://example.com/art-600.jpg', $result->artworkUrl);
    }

    public function test_adopts_itunes_title_when_version_types_match(): void
    {
        $mockLookup = $this->mock(ItunesTrackLookup::class);
        $mockLookup->shouldReceive('lookup')
            ->once()
            ->with('Sunny', 'Boney M')
            ->andReturn([
                'trackName' => 'Sunny',
                'artistName' => 'Boney M',
                'primaryGenreName' => 'Disco',
                'artworkUrl100' => 'https://example.com/sunny.jpg',
                'trackId' => '54321',
            ]);

        $mockLookup->shouldReceive('upgradeArtworkUrl')
            ->andReturn('https://example.com/sunny-600.jpg');

        /** @var CanonicalTrackResolver $resolver */
        $resolver = app(CanonicalTrackResolver::class);
        $result = $resolver->resolve('SUNNY', 'BONEY M');

        $this->assertSame('Sunny', $result->variantTitle);
        $this->assertSame('Boney M', $result->variantArtist);
        $this->assertSame('Disco', $result->genre);
        $this->assertSame('https://example.com/sunny-600.jpg', $result->artworkUrl);
    }

    public function test_adopts_itunes_title_when_both_are_remixes(): void
    {
        $mockLookup = $this->mock(ItunesTrackLookup::class);
        $mockLookup->shouldReceive('lookup')
            ->once()
            ->with('Sunny (Riva Starr Remix)', 'Boney M')
            ->andReturn([
                'trackName' => 'Sunny (Riva Starr Remix)',
                'artistName' => 'Boney M',
                'primaryGenreName' => 'Dance',
                'artworkUrl100' => 'https://example.com/sunny-remix.jpg',
                'trackId' => '98765',
            ]);

        $mockLookup->shouldReceive('upgradeArtworkUrl')
            ->andReturn('https://example.com/sunny-remix-600.jpg');

        /** @var CanonicalTrackResolver $resolver */
        $resolver = app(CanonicalTrackResolver::class);
        $result = $resolver->resolve('Sunny (Riva Starr Remix)', 'Boney M');

        $this->assertSame('Sunny (Riva Starr Remix)', $result->variantTitle);
        $this->assertSame('Boney M', $result->variantArtist);
        $this->assertSame('Dance', $result->genre);
        $this->assertSame('https://example.com/sunny-remix-600.jpg', $result->artworkUrl);
    }
}
