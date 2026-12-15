<?php

use App\Http\Controllers\CountdownController;
use Illuminate\Support\Facades\Route;

Route::prefix('households/{household}/countdowns')->name('countdowns.')->where(['household' => '[1-9][0-9]*', 'id' => '[1-9][0-9]*'])->group(function () {
    Route::get('/', CountdownController::class)->name('index');
    Route::post('/', CountdownController::class)->name('create');
    Route::put('{id}', CountdownController::class)->name('change');
    Route::delete('{id}', CountdownController::class)->name('remove');
});
