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
    'cache_ttl' => env('RADIO_CACHE_TTL', 5),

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
];
