<?php

use App\Http\Controllers\SavingsController;
use Illuminate\Support\Facades\Route;

Route::prefix('savings/{scope}/{space}')->name('savings.')->where(['scope' => 'personal|household', 'space' => '[1-9][0-9]*', 'id' => '[1-9][0-9]*'])->group(function () {
    Route::get('/', SavingsController::class)->name('index');
    Route::post('/', SavingsController::class)->name('create');
    Route::put('{id}', SavingsController::class)->name('change');
    Route::delete('{id}', SavingsController::class)->name('remove');
    Route::get('{id}/entries', SavingsController::class)->name('entries');
    Route::post('{id}/entries', SavingsController::class)->name('entry');
});
