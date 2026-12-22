<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

use Illuminate\Support\Facades\Schedule;

// Shrinks images uploaded from the admin panel. Needs the cron job described in DEPLOY.md.
Schedule::command('anujiva:optimize-images')->hourly();
