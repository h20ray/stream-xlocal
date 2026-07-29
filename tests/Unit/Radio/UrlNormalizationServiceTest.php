<?php

namespace Tests\Unit\Radio;

use Modules\Radio\Services\UrlNormalizationService;
use PHPUnit\Framework\TestCase;

class UrlNormalizationServiceTest extends TestCase
{
    protected UrlNormalizationService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new UrlNormalizationService;
    }

    public function test_it_strips_revma_and_ephemeral_tokens_from_stream_url(): void
    {
        $inputUrl = 'https://n09-us.rcs.revma.com/h77wwp48kxcwv?rj-ttl=5&rj-tok=AAABn6vlvSAAp1kWRUaIyDpW_A&city=Semarang';
        $expected = 'https://n09-us.rcs.revma.com/h77wwp48kxcwv?city=Semarang';

        $normalized = $this->service->normalizeStreamUrl($inputUrl);

        $this->assertEquals($expected, $normalized);
    }

    public function test_it_handles_stream_url_without_permanent_query_params(): void
    {
        $inputUrl = 'https://n09-us.rcs.revma.com/h77wwp48kxcwv?rj-ttl=5&rj-tok=AAABn6vlvSAAp1kWRUaIyDpW_A';
        $expected = 'https://n09-us.rcs.revma.com/h77wwp48kxcwv';

        $normalized = $this->service->normalizeStreamUrl($inputUrl);

        $this->assertEquals($expected, $normalized);
    }

    public function test_it_preserves_clean_stream_urls(): void
    {
        $inputUrl = 'https://stream.example.com/listen.mp3';

        $normalized = $this->service->normalizeStreamUrl($inputUrl);

        $this->assertEquals($inputUrl, $normalized);
    }
}
