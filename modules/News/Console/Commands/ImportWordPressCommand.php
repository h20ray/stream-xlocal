<?php

namespace Modules\News\Console\Commands;

use App\Models\RouteAlias;
use DateTimeZone;
use Illuminate\Console\Command;
use Modules\News\Services\WordPress\WordPressImporter;
use Modules\News\Services\WordPress\WordPressImportOptions;
use Modules\Radio\Models\RadioStation;

class ImportWordPressCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'news:import-wordpress
        {station : Station id, slug, custom slug or route alias}
        {--connection=wp_legacy : Database connection holding the WordPress tables}
        {--prefix=VX6LiYo_ : WordPress table prefix}
        {--timezone=UTC : Timezone WordPress post_date was written in (usmjaya WP stores UTC: gmt_offset is 0)}
        {--min-tag-count=3 : Import a tag only when at least this many posts use it}
        {--byline=Redaksi : Byline for imported posts}
        {--dry-run : Run the import and roll it back}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Import (or re-import) WordPress posts, categories and tags into a station newsroom';

    /**
     * Execute the console command.
     */
    public function handle(WordPressImporter $importer): int
    {
        $station = $this->findStation((string) $this->argument('station'));

        if (! $station) {
            $this->error('Station not found: '.$this->argument('station'));

            return self::FAILURE;
        }

        $timezone = (string) $this->option('timezone');

        if (! in_array($timezone, DateTimeZone::listIdentifiers(), true) && $timezone !== 'UTC') {
            $this->error("Unknown timezone: {$timezone}");

            return self::FAILURE;
        }

        if (! $station->isPremium()) {
            $this->warn("Station #{$station->id} is not premium: its newsroom stays unavailable until it is.");
        }

        $options = new WordPressImportOptions(
            connection: (string) $this->option('connection'),
            prefix: (string) $this->option('prefix'),
            timezone: $timezone,
            minTagCount: max(1, (int) $this->option('min-tag-count')),
            byline: (string) $this->option('byline'),
            dryRun: (bool) $this->option('dry-run'),
        );

        $this->info(sprintf(
            '%sImporting WordPress posts into "%s" (#%d) from connection "%s" (prefix %s, timezone %s)...',
            $options->dryRun ? '[dry run] ' : '',
            $station->name,
            $station->id,
            $options->connection,
            $options->prefix,
            $options->timezone,
        ));

        $result = $importer->import($station, $options);

        $this->table(['Item', 'Count'], $result->rows());

        if ($options->dryRun) {
            $this->warn('Dry run: all changes were rolled back.');
        }

        return self::SUCCESS;
    }

    private function findStation(string $value): ?RadioStation
    {
        if (ctype_digit($value)) {
            return RadioStation::query()->find((int) $value);
        }

        $aliased = RouteAlias::query()->where('alias', $value)->first()?->aliasable;

        if ($aliased instanceof RadioStation) {
            return $aliased;
        }

        return RadioStation::query()->where('slug', $value)->first()
            ?? RadioStation::query()->where('custom_slug', $value)->first();
    }
}
