<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

use Illuminate\Support\Facades\Schedule;
use Modules\Radio\Jobs\FetchMetadataJob;
use Modules\Radio\Jobs\HealthCheckJob;

// Synchronize radio metadata every 5 seconds
Schedule::job(new FetchMetadataJob)->everyFiveSeconds();

// Run radio health check probes every minute
Schedule::job(new HealthCheckJob)
    ->everyMinute()
    ->withoutOverlapping();

// Run station metadata harvester background scheduler every minute; the
// configured harvest interval (1m/2m/5m) is enforced inside the command.
Schedule::command('radio:harvest-metadata')
    ->everyMinute()
    ->withoutOverlapping();

// Update MaxMind GeoLite2 IP Geolocation database automatically on Tuesdays & Fridays at 04:00 AM UTC.
// `weeklyOn(2, ...)` alone would run on Tuesday only, so `days([2, 5])` adds Friday.
Schedule::command('radio:update-geoip')
    ->weekly()
    ->days([2, 5])
    ->at('04:00')
    ->timezone('UTC')
    ->withoutOverlapping()
    ->runInBackground();

// Proactively warm Top Chart cache every 30 minutes so visitors experience instant sub-10ms loads.
Schedule::command('radio:warm-top-chart --force')
    ->everyThirtyMinutes()
    ->withoutOverlapping();

// Prune old raw listener count analytics snapshots daily to keep the database bounded.
Schedule::command('radio:prune-analytics')
    ->daily()
    ->withoutOverlapping();

// Newsroom: publish "Terjadwal" posts whose publish time has passed.
Schedule::command('news:publish-scheduled')
    ->everyMinute()
    ->withoutOverlapping();
