<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Default Radio Provider
    |--------------------------------------------------------------------------
    |
    | Supported: "azuracast", "icecast", "shoutcast", "manual"
    |
    */
    'default_provider' => env('RADIO_DEFAULT_PROVIDER', 'azuracast'),

    /*
    |--------------------------------------------------------------------------
    | Radio Metadata Cache TTL
    |--------------------------------------------------------------------------
    |
    | Time to live in seconds for cached stream metadata.
    |
    */
    'cache_ttl' => env('RADIO_CACHE_TTL', 3),

    /*
    |--------------------------------------------------------------------------
    | Health Check Intervals
    |--------------------------------------------------------------------------
    |
    | Interval settings for automated background tasks.
    |
    */
    'health_interval' => env('RADIO_HEALTH_INTERVAL', 60), // in seconds
    'metadata_interval' => env('RADIO_METADATA_INTERVAL', 5), // in seconds

    /*
    |--------------------------------------------------------------------------
    | Request Client Tuning
    |--------------------------------------------------------------------------
    |
    | Timeout and retry parameters for outbound HTTP checks.
    |
    */
    'request_timeout' => env('RADIO_REQUEST_TIMEOUT', 5), // in seconds
    'retry_count' => env('RADIO_RETRY_COUNT', 3),
    'nginx_accel_secret' => env('RADIO_NGINX_ACCEL_SECRET', ''),

    /*
    |--------------------------------------------------------------------------
    | Customer Support
    |--------------------------------------------------------------------------
    |
    | Default destination for listener / playback-error support. Used by the
    | "Contact Support" action in the player error fallback and editable from
    | Radio Settings. Stored in the `radio_cs_whatsapp_number` Setting row when
    | overridden.
    |
    */
    'customer_support' => [
        'whatsapp_number' => env('RADIO_CS_WHATSAPP_NUMBER', '+62 896-1529-7777'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Radio Plugins Configuration
    |--------------------------------------------------------------------------
    |
    | Enable or disable optional plugins within the Radio CMS module.
    |
    */
    'plugins' => [
        'artwork' => env('RADIO_PLUGIN_ARTWORK', true),
        'lyrics' => env('RADIO_PLUGIN_LYRICS', true),
        'analytics' => env('RADIO_PLUGIN_ANALYTICS', true),
        'schedule' => env('RADIO_PLUGIN_SCHEDULE', true),
        'notifications' => env('RADIO_PLUGIN_NOTIFICATIONS', true),
        'requests' => env('RADIO_PLUGIN_REQUESTS', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Artwork Resolution
    |--------------------------------------------------------------------------
    |
    | Configuration for the iTunes artwork resolver pipeline.
    |
    | itunes_cache_ttl
    |   How long (seconds) to cache each search-term result. Default: 30 days.
    |   Set to 0 to disable per-query caching (not recommended for production).
    |
    | artist_spelling_variants
    |   Map of wrong → correct artist name substrings (case-insensitive).
    |   Used to correct known metadata encoding issues or regional spellings
    |   before querying iTunes.
    |
    | track_spelling_variants
    |   Same as above for track titles.
    |
    */
    'artwork' => [
        'itunes_cache_ttl' => env('RADIO_ARTWORK_CACHE_TTL', 2592000),

        'artist_spelling_variants' => [
            // Indonesian artists with known iTunes spelling differences
            'sheila on7' => 'sheila on 7',   // space missing
            'dmassiv' => "d'massiv",        // D'Massiv apostrophe
            'd massiv' => "d'massiv",
            'krisdayanti' => 'kris dayanti',   // space missing
            'marionjola' => 'marion jola',
            'nadinamizah' => 'nadin amizah',
            'fourtwnty' => '4wnty',           // Fourtwnty / 4wnty
            'hehanusa' => 'hehanussa',        // Andre Hehanusa
            'iskandar' => 'iskander',
        ],

        'track_spelling_variants' => [
            // Common OCR / encoding errors in Indonesian radio metadata
            'kuta baly' => 'kuta bali',
            'baly' => 'bali',
            'terlaly' => 'terlalu',
            'seandainy' => 'seandainya',
            'rinduku' => 'rindu ku',
            'kaupilih' => 'kamu pilih',
            'kucinta' => 'ku cinta',
            'disayang' => 'di sayang',
            'kuteringin' => 'ku teringin',
        ],

        'sanitization_overrides' => [
            // Explicit metadata corrections for stream encoding bugs
            'tulu' => 'Tulus',
            'chappell roa' => 'Chappell Roan',
            'goodluck, babe!' => 'Goodluck, Babe!',
            'goodluck babe!' => 'Goodluck, Babe!',
            'goodluck babe' => 'Goodluck, Babe!',
            'goodluck, babe' => 'Goodluck, Babe!',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | IP Geolocation (MaxMind GeoLite2)
    |--------------------------------------------------------------------------
    |
    | Configuration for listener & visitor IP geolocation resolution.
    |
    */
    'geoip' => [
        'enabled' => env('RADIO_GEOIP_ENABLED', true),
        'license_key' => env('MAXMIND_LICENSE_KEY', ''),
        'db_path' => storage_path('app/geoip/GeoLite2-City.mmdb'),
        'download_url' => 'https://download.maxmind.com/app/geoip_download?edition_id=GeoLite2-City&license_key=%s&suffix=tar.gz',
    ],
];
