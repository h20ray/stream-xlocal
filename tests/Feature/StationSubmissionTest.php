<?php

namespace Tests\Feature;

use App\Models\Inquiry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Modules\Radio\DTO\StreamDetection;
use Modules\Radio\Services\Stream\StreamTypeDetector;
use Tests\TestCase;

class StationSubmissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_onboarding_page_can_be_rendered(): void
    {
        $response = $this->get(route('owners.show'));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page->component('front/ForRadioOwners'));
    }

    public function test_station_submission_creates_inquiry_with_fingerprint(): void
    {
        $this->app->instance(StreamTypeDetector::class, $this->fakeDetector(
            (new StreamDetection(url: 'https://stream.example.com/live'))
                ->markReachable('icecast', 'icecast', codec: 'aac', bitrate: 128, name: 'Example Radio'),
        ));

        $response = $this->post(route('owners.submit'), [
            'name' => 'Owner Radio',
            'email' => 'owner@station.id',
            'station_name' => 'Radio Suara Kota',
            'stream_url' => 'https://stream.example.com/live',
            'message' => 'Please list our station.',
        ]);

        $response->assertRedirect(route('contact.thanks'));

        $inquiry = Inquiry::where('type', Inquiry::TYPE_STATION_SUBMISSION)->first();
        $this->assertNotNull($inquiry);
        $this->assertSame('Radio Suara Kota', $inquiry->station_name);
        $this->assertTrue($inquiry->meta['reachable']);
        $this->assertSame('icecast', $inquiry->meta['provider_hint']);
        $this->assertSame('aac', $inquiry->meta['codec']);
        $this->assertSame(128, $inquiry->meta['bitrate']);
    }

    public function test_unreachable_stream_is_stored_with_reachable_false(): void
    {
        $this->app->instance(StreamTypeDetector::class, $this->fakeDetector(
            new StreamDetection(url: 'https://stream.example.com/live'),
        ));

        $response = $this->post(route('owners.submit'), [
            'name' => 'Owner Radio',
            'email' => 'owner@station.id',
            'station_name' => 'Radio Suara Kota',
            'stream_url' => 'https://stream.example.com/live',
        ]);

        $response->assertRedirect(route('contact.thanks'));

        $inquiry = Inquiry::where('type', Inquiry::TYPE_STATION_SUBMISSION)->first();
        $this->assertNotNull($inquiry);
        $this->assertFalse($inquiry->meta['reachable']);
    }

    public function test_station_submission_validation_errors_are_returned(): void
    {
        $response = $this->from(route('owners.show'))->post(route('owners.submit'), [
            'name' => '',
            'email' => 'not-an-email',
            'station_name' => '',
            'stream_url' => 'ftp://bad.example.com/stream',
        ]);

        $response->assertRedirect(route('owners.show'));
        $response->assertSessionHasErrors(['name', 'email', 'station_name', 'stream_url']);

        $this->assertDatabaseCount('inquiries', 0);
    }

    private function fakeDetector(StreamDetection $detection): StreamTypeDetector
    {
        return new class($detection) extends StreamTypeDetector
        {
            public function __construct(
                private readonly StreamDetection $detection
            ) {}

            public function detect(string $url): StreamDetection
            {
                return $this->detection;
            }
        };
    }
}
