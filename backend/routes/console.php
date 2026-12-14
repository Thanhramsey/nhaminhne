<?php

use App\Reminders\Batch;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('reminders:run', function (Batch $batch) {
    $batch->run();
})->purpose('Process one batch of calendar reminders');
Schedule::command('reminders:run')->everyFiveMinutes()->when(fn () => config('reminders.automation'))->withoutOverlapping(10);
