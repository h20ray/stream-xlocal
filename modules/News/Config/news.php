<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Newsroom Path
    |--------------------------------------------------------------------------
    |
    | The URL segment used after a Pro station's alias when the station has
    | not chosen its own, e.g. xlocal.id/<alias>/berita. Stored per station in
    | radio_stations.settings_json.newsroom.path.
    |
    */

    'default_path' => 'berita',

    /*
    |--------------------------------------------------------------------------
    | Embed Hosts
    |--------------------------------------------------------------------------
    |
    | Hosts allowed as <iframe src> in sanitized post bodies. Only https URLs
    | on these exact hosts survive sanitization; every other iframe is removed.
    |
    */

    'embed_hosts' => [
        'www.youtube.com',
        'youtube.com',
        'www.youtube-nocookie.com',
        'youtube-nocookie.com',
        'www.instagram.com',
        'instagram.com',
        'platform.twitter.com',
        'twitter.com',
        'x.com',
        'platform.x.com',
    ],

    /*
    |--------------------------------------------------------------------------
    | WordPress Import
    |--------------------------------------------------------------------------
    |
    | media_base_url: joined with an attachment's _wp_attached_file to build
    | the featured image URL (the uploads already live on media.xlocal.id).
    |
    | denied_tags: generic tags that were bulk-applied for SEO and carry no
    | topic meaning. Compared case-insensitively against tag name and slug.
    |
    */

    'wordpress' => [
        'media_base_url' => 'https://media.xlocal.id/usmjaya/uploads/',

        'denied_tags' => [
            'talk',
            'talking',
            'talk radio',
            'npr',
            'public radio',
            'startup',
            'record',
            'discussion',
            'conversation',
        ],
    ],

];
