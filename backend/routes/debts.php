<?php

use App\Http\Controllers\DebtController;
use Illuminate\Support\Facades\Route;

Route::prefix('debts')->name('debts.')->where(['id' => '[1-9][0-9]*', 'payment' => '[1-9][0-9]*'])->group(function () {
    Route::get('/', DebtController::class)->name('index');
    Route::post('/', DebtController::class)->name('create');
    Route::put('{id}', DebtController::class)->name('change');
    Route::delete('{id}', DebtController::class)->name('remove');
    Route::get('{id}/payments', DebtController::class)->name('payments');
    Route::post('{id}/payments', DebtController::class)->name('pay');
    Route::delete('{id}/payments/{payment}', DebtController::class)->name('void');
});
