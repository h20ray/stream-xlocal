<?php

return [
    /*
    |--------------------------------------------------------------------------
    | xLocal Profile Configuration
    |--------------------------------------------------------------------------
    |
    | Defaults for the unified user profile: default visibility, avatar/banner
    | storage sizing, and WebP quality.
    |
    */

    'default_visibility' => 'private',

    'avatar' => [
        'directory' => 'profiles/avatars',
        'max_width' => 512,
        'max_height' => 512,
        'quality' => 88,
    ],

    'banner' => [
        'directory' => 'profiles/banners',
        'max_width' => 1600,
        'max_height' => 533,
        'quality' => 82,
    ],
];
