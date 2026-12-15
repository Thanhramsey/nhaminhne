<?php

use App\Http\Controllers\FinancialLifecycleController;
use App\Http\Controllers\SavingsController;
use Illuminate\Support\Facades\Route;

Route::prefix('savings/{scope}/{space}')->name('savings.')->where(['scope' => 'personal|household', 'space' => '[1-9][0-9]*', 'id' => '[1-9][0-9]*'])->group(function () {
    Route::get('{id}/export', FinancialLifecycleController::class)->middleware('throttle:10,1')->name('export');
    Route::put('{id}/state', FinancialLifecycleController::class)->name('state');
    Route::delete('{id}/purge', FinancialLifecycleController::class)->middleware('throttle:5,1')->name('purge');
    Route::get('/', SavingsController::class)->name('index');
    Route::post('/', SavingsController::class)->name('create');
    Route::put('{id}', SavingsController::class)->name('change');
    Route::delete('{id}', SavingsController::class)->name('remove');
    Route::get('{id}/entries', SavingsController::class)->name('entries');
    Route::post('{id}/entries', SavingsController::class)->name('entry');
});
