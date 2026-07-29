<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Maximum Banners
    |--------------------------------------------------------------------------
    |
    | The maximum number of banners that can be stored and served. When this
    | limit is reached the admin UI will disable the "Add Banner" button.
    |
    */

    'max_banners' => 10,

    /*
    |--------------------------------------------------------------------------
    | Autoplay Interval
    |--------------------------------------------------------------------------
    |
    | Duration in milliseconds between automatic slide transitions on the
    | public-facing BannerSlider component.
    |
    */

    'autoplay_interval_ms' => 5000,

    /*
    |--------------------------------------------------------------------------
    | Transition Style
    |--------------------------------------------------------------------------
    |
    | The transition animation used between banner slides.
    | Supported: "fade", "slide"
    |
    */

    'transition' => 'fade',

    /*
    |--------------------------------------------------------------------------
    | Banner Cache TTL
    |--------------------------------------------------------------------------
    |
    | How long (in seconds) active banners are cached on the public API to
    | avoid repeated DB queries on every page load.
    |
    */

    'cache_ttl' => 60,

];
