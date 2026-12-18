<?php

use App\Http\Controllers\FinancialLifecycleController;
use App\Http\Controllers\InstallmentBatchController;
use App\Http\Controllers\InstallmentController;
use Illuminate\Support\Facades\Route;

Route::prefix('installments/{scope}/{space}')->name('installments.')->where(['scope' => 'personal|household', 'space' => '[1-9][0-9]*', 'id' => '[1-9][0-9]*', 'period' => '[1-9][0-9]*'])->group(function () {
    Route::get('/', InstallmentController::class)->name('index');
    Route::post('/', InstallmentController::class)->name('create');
    Route::post('payments/batch', InstallmentBatchController::class)->name('batch');
    Route::post('{id}/payments/{payment}/finance', InstallmentController::class)->name('finance-link');
    Route::get('{id}', InstallmentController::class)->name('show');
    Route::put('{id}', InstallmentController::class)->name('change');
    Route::delete('{id}', InstallmentController::class)->name('remove');
    Route::patch('{id}/periods/{period}', InstallmentController::class)->name('check');
    Route::get('{id}/export', FinancialLifecycleController::class)->middleware('throttle:10,1')->name('export');
    Route::put('{id}/state', FinancialLifecycleController::class)->name('state');
    Route::delete('{id}/purge', FinancialLifecycleController::class)->middleware('throttle:5,1')->name('purge');
});
