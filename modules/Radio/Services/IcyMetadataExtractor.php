<?php

namespace Modules\Radio\Services;

use Modules\Radio\DTO\MetadataInfo;

class IcyMetadataExtractor
{
    /**
     * Pull metadata from direct SHOUTcast/Icecast stream headers (ICY protocol).
     */
    public function extractFromIcyStream(string $streamUrl): ?MetadataInfo
    {
        $opts = [
            'http' => [
                'method' => 'GET',
                'header' => "Icy-MetaData: 1\r\nUser-Agent: VLC/3.0.18",
                'timeout' => 3,
            ],
        ];

        $context = stream_context_create($opts);
        $stream = @fopen($streamUrl, 'r', false, $context);

        if (! $stream) {
            return null;
        }

        $headers = stream_get_meta_data($stream);
        $wrapperData = $headers['wrapper_data'] ?? [];

        $metaint = null;
        foreach ($wrapperData as $header) {
            if (stripos($header, 'icy-metaint:') === 0) {
                $parts = explode(':', $header);
                $metaint = isset($parts[1]) ? (int) trim($parts[1]) : null;
                break;
            }
        }

        if (! $metaint || $metaint > 65536) {
            fclose($stream);

            return null;
        }

        // Read stream data up to the metaint block (capped for safety)
        $this->readExact($stream, min($metaint, 65536));

        // Read the metadata block length (1 byte)
        $metaLengthByte = $this->readExact($stream, 1);
        if (empty($metaLengthByte)) {
            fclose($stream);

            return null;
        }

        $metaLength = ord($metaLengthByte) * 16;
        if ($metaLength <= 0) {
            fclose($stream);

            return null;
        }

        // Read the actual metadata string
        $metadataString = $this->readExact($stream, $metaLength);
        fclose($stream);

        // Parse StreamTitle='Artist - Title';
        if (preg_match('/StreamTitle=\'(.*?)\';/i', $metadataString, $matches)) {
            $titleAndArtist = $matches[1];
            $parts = explode(' - ', $titleAndArtist, 2);

            if (count($parts) === 2) {
                $artist = trim($parts[0]);
                $title = trim($parts[1]);
            } else {
                $artist = 'Unknown';
                $title = trim($parts[0]);
            }

            $duration = null;
            if (preg_match('/duration=([\d%A-F:]+)/i', $metadataString, $durMatches)) {
                $rawDur = urldecode($durMatches[1]);
                if (str_contains($rawDur, ':')) {
                    $durParts = explode(':', $rawDur);
                    if (count($durParts) === 3) {
                        $duration = ((int) $durParts[0] * 3600) + ((int) $durParts[1] * 60) + (int) $durParts[2];
                    } else {
                        $duration = ((int) $durParts[0] * 60) + (int) ($durParts[1] ?? 0);
                    }
                } elseif (is_numeric($rawDur)) {
                    $duration = (int) $rawDur;
                }
            }

            return new MetadataInfo(
                title: $title,
                artist: $artist,
                listeners: 0,
                artworkUrl: null,
                historyJson: [],
                playedAt: time(),
                duration: $duration
            );
        }

        return null;
    }

    /**
     * Read exact byte length from stream across TCP chunk boundaries.
     *
     * @param  resource  $stream
     */
    protected function readExact($stream, int $length): string
    {
        stream_set_timeout($stream, 3);
        $data = '';
        $attempts = 0;

        while (strlen($data) < $length && ! feof($stream) && $attempts < 50) {
            $attempts++;
            $chunk = @fread($stream, max(1, $length - strlen($data)));
            if ($chunk === false || $chunk === '') {
                break;
            }
            $data .= $chunk;

            $meta = stream_get_meta_data($stream);
            if ($meta['timed_out']) {
                break;
            }
        }

        return $data;
    }
}
