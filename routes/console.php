<?php

declare(strict_types=1);

use App\Console\Commands\PromoRaise;
use App\Console\Commands\PromoRestart;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function (): void {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Both may be late or run twice, see the actions. The server has to call "php artisan schedule:run" every minute.
Schedule::command(PromoRestart::class)->everyFiveMinutes()->withoutOverlapping(30);
Schedule::command(PromoRaise::class)->everyFiveMinutes()->withoutOverlapping(30);
