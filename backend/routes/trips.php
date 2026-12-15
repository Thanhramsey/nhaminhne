<?php

use App\Http\Controllers\TripController;
use Illuminate\Support\Facades\Route;

Route::prefix('households/{household}/trips')->name('trips.')->where(['household' => '[1-9][0-9]*', 'id' => '[1-9][0-9]*', 'item' => '[0-9a-fA-F-]{36}'])->group(function () {
    Route::get('/', TripController::class)->name('index');
    Route::post('/', TripController::class)->name('create');
    Route::put('{id}', TripController::class)->name('change');
    Route::delete('{id}', TripController::class)->name('remove');
    Route::patch('{id}/items/{item}', TripController::class)->name('check');
});
