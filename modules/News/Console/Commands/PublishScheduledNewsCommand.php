<?php

namespace Modules\News\Console\Commands;

use Illuminate\Console\Command;
use Modules\News\Enums\NewsPostStatus;
use Modules\News\Models\NewsPost;

/**
 * Flips "Terjadwal" (scheduled) posts whose publish time has come to
 * "Terbit" (published). Runs every minute from routes/console.php.
 */
class PublishScheduledNewsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'news:publish-scheduled';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Publish scheduled news posts whose publish time has passed';

    public function handle(): int
    {
        $published = NewsPost::query()
            ->where('status', NewsPostStatus::Scheduled->value)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->update([
                'status' => NewsPostStatus::Published->value,
                'updated_at' => now(),
            ]);

        $this->info("Published {$published} scheduled post(s).");

        return self::SUCCESS;
    }
}
