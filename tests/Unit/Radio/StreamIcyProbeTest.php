<?php

namespace Tests\Unit\Radio;

use Modules\Radio\Services\StreamIcyProbe;
use PHPUnit\Framework\TestCase;

class StreamIcyProbeTest extends TestCase
{
    private function exposedProbe(): StreamIcyProbe
    {
        return new class extends StreamIcyProbe
        {
            /**
             * @param  array<string, string>  $raw
             * @return array{name?: string, genre?: string, description?: string, url?: string, codec?: string, bitrate?: int}
             */
            public function normalizePublic(array $raw): array
            {
                return $this->normalize($raw);
            }
        };
    }

    public function test_it_extracts_all_icy_fields_from_headers(): void
    {
        $probe = $this->exposedProbe();

        $result = $probe->normalizePublic([
            'icy-name' => 'iSwara (MRA Relay)',
            'icy-genre' => 'Hits',
            'icy-description' => 'Jakarta hits radio',
            'icy-url' => 'https://iswara.com',
            'content-type' => 'audio/aac',
            'icy-audio-info' => 'bitrate=64;samplerate=44100;channels=2',
        ]);

        $this->assertSame([
            'name' => 'iSwara (MRA Relay)',
            'genre' => 'Hits',
            'description' => 'Jakarta hits radio',
            'url' => 'https://iswara.com',
            'content_type' => 'audio/aac',
            'codec' => 'aac',
            'bitrate' => 64,
        ], $result);
    }

    public function test_it_infers_codec_from_content_type(): void
    {
        $probe = $this->exposedProbe();

        $this->assertSame('aac', $probe->normalizePublic(['content-type' => 'audio/aacp'])['codec']);
        $this->assertSame('ogg', $probe->normalizePublic(['content-type' => 'audio/ogg'])['codec']);
        $this->assertSame('mp3', $probe->normalizePublic(['content-type' => 'audio/mpeg'])['codec']);
        $this->assertSame('mp3', $probe->normalizePublic(['content-type' => 'audio/mp3'])['codec']);
        $this->assertArrayNotHasKey('codec', $probe->normalizePublic(['content-type' => 'text/plain']));
    }

    public function test_it_reads_bitrate_from_icy_br_fallback(): void
    {
        $probe = $this->exposedProbe();

        $result = $probe->normalizePublic(['icy-br' => '128', 'content-type' => 'audio/mpeg']);

        $this->assertSame(128, $result['bitrate']);
    }

    public function test_it_returns_empty_array_for_empty_headers(): void
    {
        $probe = $this->exposedProbe();

        $this->assertSame(['content_type' => null], $probe->normalizePublic([]));
    }

    public function test_probe_is_bounded_on_stalled_stream(): void
    {
        $server = $this->spawnStallServer();
        if (! $server) {
            $this->markTestSkipped('Could not spawn local stall server.');

            return;
        }

        try {
            $url = 'http://127.0.0.1:'.$server['port'].'/stream.mp3';
            $probe = new StreamIcyProbe(timeout: 1, connectTimeout: 1);

            $start = microtime(true);
            $result = $probe->probe($url);
            $elapsed = microtime(true) - $start;

            // Worst case is roughly timeout + scheduling slack; a hang (the old
            // streaming-GET behavior) would block until max_execution_time kills us.
            $this->assertLessThan(2.5, $elapsed, 'Probe exceeded its bound on a stalled stream.');
            $this->assertSame([], $result);
        } finally {
            $this->stopServer($server);
        }
    }

    /**
     * Spawn a bare TCP server that accepts one connection and then stays silent,
     * so the probe must time out waiting for headers.
     *
     * @return array{proc: resource, port: int, script: string, portFile: string}|null
     */
    private function spawnStallServer(): ?array
    {
        $script = tempnam(sys_get_temp_dir(), 'icy_probe_');
        $portFile = $script.'.port';

        $code = <<<'PHP'
            <?php
            $server = stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
            if (! $server) { exit(1); }
            $name = stream_socket_get_name($server, false);
            [$host, $port] = explode(':', $name, 2);
            file_put_contents($argv[1], (string) $port);
            $conn = @stream_socket_accept($server, 30);
            if ($conn) {
                // Accept the probe's connection, then never send anything back.
                sleep(30);
            }
            PHP;

        file_put_contents($script, $code);

        $proc = proc_open(
            [PHP_BINARY, $script, $portFile],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes
        );

        if (! is_resource($proc)) {
            @unlink($script);
            @unlink($portFile);

            return null;
        }

        $port = null;
        $waited = 0;
        while ($waited < 3000 && ! is_numeric($port)) {
            usleep(50_000);
            $waited += 50;
            $port = file_exists($portFile) ? file_get_contents($portFile) : null;
        }

        if (! is_numeric($port)) {
            $this->stopServer(['proc' => $proc, 'script' => $script, 'portFile' => $portFile, 'pipes' => $pipes]);

            return null;
        }

        return ['proc' => $proc, 'port' => (int) $port, 'script' => $script, 'portFile' => $portFile, 'pipes' => $pipes];
    }

    /**
     * @param  array{proc: resource, script: string, portFile: string, pipes?: array<int, resource>}  $server
     */
    private function stopServer(array $server): void
    {
        foreach ($server['pipes'] ?? [] as $pipe) {
            if (is_resource($pipe)) {
                fclose($pipe);
            }
        }

        proc_terminate($server['proc']);
        proc_close($server['proc']);

        @unlink($server['script']);
        @unlink($server['portFile']);
    }
}
