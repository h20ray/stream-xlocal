<?php

namespace Modules\News\Services\WordPress;

final class WordPressImportOptions
{
    /**
     * @param  string  $connection  database connection holding the WP tables
     * @param  string  $prefix  WP table prefix, e.g. "VX6LiYo_"
     * @param  string  $timezone  zone WP post_date is written in; stored as UTC
     * @param  int  $minTagCount  import a tag only when used by at least this many posts
     * @param  string  $byline  byline for imported posts (author_id stays null)
     * @param  bool  $dryRun  run everything inside a transaction and roll it back
     */
    public function __construct(
        public readonly string $connection = 'wp_legacy',
        public readonly string $prefix = 'wp_',
        public readonly string $timezone = 'UTC',
        public readonly int $minTagCount = 3,
        public readonly string $byline = 'Redaksi',
        public readonly bool $dryRun = false,
    ) {}
}
