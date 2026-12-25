<?php

use App\Http\Controllers\ComicController;
use Illuminate\Support\Facades\Route;

Route::prefix('comics')->controller(ComicController::class)
    ->where(['series' => '[a-z0-9-]{1,80}', 'volume' => '[a-z0-9-]{1,80}', 'page' => '[1-9][0-9]{0,4}'])->group(function () {
        Route::get('/', 'index')->middleware('throttle:60,1,comics');
        Route::get('{series}/{volume}', 'show')->middleware('throttle:60,1,comics');
        Route::put('{series}/{volume}/progress', 'progress')->middleware('throttle:120,1,comic-progress');
        Route::get('{series}/{volume}/pages/{page}', 'page')->middleware('throttle:900,1,comic-pages')->name('comics.page');
    });
