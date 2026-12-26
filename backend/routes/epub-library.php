<?php

use App\Http\Controllers\EpubLibraryController;
use Illuminate\Support\Facades\Route;

Route::prefix('reader/books')->controller(EpubLibraryController::class)
    ->where([
        'slug' => '[a-z0-9-]{1,80}',
        'chapter' => '[1-9][0-9]{0,2}',
        'image' => '[0-9]{6}\.(jpg|png|gif|webp)',
    ])->group(function () {
        Route::get('/', 'index')->middleware('throttle:30,1');
        Route::get('{slug}/chapters/{chapter}', 'chapter')->middleware('throttle:120,1');
        Route::get('{slug}/images/{image}', 'image')->middleware('throttle:1200,1');
    });
