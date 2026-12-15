<?php

use App\Http\Controllers\DebtController;
use App\Http\Controllers\FinancialLifecycleController;
use Illuminate\Support\Facades\Route;

Route::prefix('debts')->name('debts.')->where(['id' => '[1-9][0-9]*', 'payment' => '[1-9][0-9]*'])->group(function () {
    Route::get('{id}/export', FinancialLifecycleController::class)->middleware('throttle:10,1')->name('export');
    Route::put('{id}/state', FinancialLifecycleController::class)->name('state');
    Route::delete('{id}/purge', FinancialLifecycleController::class)->middleware('throttle:5,1')->name('purge');
    Route::get('/', DebtController::class)->name('index');
    Route::post('/', DebtController::class)->name('create');
    Route::put('{id}', DebtController::class)->name('change');
    Route::delete('{id}', DebtController::class)->name('remove');
    Route::get('{id}/payments', DebtController::class)->name('payments');
    Route::post('{id}/payments', DebtController::class)->name('pay');
    Route::delete('{id}/payments/{payment}', DebtController::class)->name('void');
});
