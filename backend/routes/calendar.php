<?php

use App\Http\Controllers\CalendarController;
use Illuminate\Support\Facades\Route;

Route::prefix('calendar/{scope}/{space}')->where(['space' => '[1-9][0-9]*', 'event' => '[1-9][0-9]*'])->controller(CalendarController::class)->group(function () {
    Route::get('events', 'index');
    Route::post('events', 'save');
    Route::match(['put', 'delete'], 'events/{event}', 'save');
    Route::put('events/{event}/reminder', 'reminder');
});
