<?php

declare(strict_types=1);

use App\Console\Commands\GenerateSitemap;
use App\Console\Commands\PromoRaise;
use App\Console\Commands\PromoRestart;
use App\Console\Commands\UserSyncCrm;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function (): void {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Both may be late or run twice, see the actions. The server has to call "php artisan schedule:run" every minute.
Schedule::command(PromoRestart::class)->everyFiveMinutes()->withoutOverlapping(30);
Schedule::command(PromoRaise::class)->everyFiveMinutes()->withoutOverlapping(30);

// Only the syncs that have lost their job, the queue repeats the others itself.
Schedule::command(UserSyncCrm::class, ['--stale'])->hourly()->withoutOverlapping(30);

Schedule::command(GenerateSitemap::class)->hourly()->withoutOverlapping(30);
// The file is not a part of a release, so the first run of the scheduler creates it where it is missing.
Schedule::command(GenerateSitemap::class)->everyMinute()->skip(static fn (): bool => is_file(public_path('sitemap.xml')))->withoutOverlapping(30);
