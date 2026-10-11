<?php

namespace Tests\Feature\Radio;

use Illuminate\Support\Facades\Http;
use Modules\Radio\Services\Stream\StreamHealthCheck;
use Tests\TestCase;

class StreamHealthCheckTest extends TestCase
{
    public function test_healthy_audio_stream_is_up(): void
    {
        Http::fake([
            'https://stream.example.com/live' => Http::response(
                '',
                200,
                ['Content-Type' => 'audio/aac'],
            ),
        ]);

        $result = app(StreamHealthCheck::class)->check('https://stream.example.com/live');

        $this->assertTrue($result['up']);
        $this->assertSame(200, $result['status']);
        $this->assertSame('audio/aac', $result['content_type']);
    }

    public function test_html_error_page_is_not_a_healthy_stream(): void
    {
        Http::fake([
            'https://stream.example.com/live' => Http::response(
                '<html><body>Not Found</body></html>',
                200,
                ['Content-Type' => 'text/html'],
            ),
        ]);

        $result = app(StreamHealthCheck::class)->check('https://stream.example.com/live');

        $this->assertFalse($result['up']);
        $this->assertSame(200, $result['status']);
        $this->assertSame('text/html', $result['content_type']);
    }

    public function test_non_2xx_response_is_down(): void
    {
        Http::fake([
            'https://stream.example.com/live' => Http::response('Gateway Timeout', 504),
        ]);

        $result = app(StreamHealthCheck::class)->check('https://stream.example.com/live');

        $this->assertFalse($result['up']);
        $this->assertSame(504, $result['status']);
    }

    public function test_connection_failure_is_down(): void
    {
        Http::fake(function () {
            throw new \RuntimeException('connection refused');
        });

        $result = app(StreamHealthCheck::class)->check('https://stream.example.com/live');

        $this->assertFalse($result['up']);
        $this->assertNull($result['status']);
        $this->assertSame('connection refused', $result['message']);
    }

    public function test_empty_content_type_is_accepted(): void
    {
        Http::fake([
            'https://stream.example.com/live' => Http::response('', 206, []),
        ]);

        $result = app(StreamHealthCheck::class)->check('https://stream.example.com/live');

        $this->assertTrue($result['up']);
    }
}
