<?php

use App\Http\Controllers\FinanceController;
use Illuminate\Support\Facades\Route;

Route::prefix('finance/{scope}/{space}')->name('finance.')->where(['scope' => 'personal|household', 'space' => '[1-9][0-9]*', 'id' => '[1-9][0-9]*'])->group(function () {
    Route::get('/', FinanceController::class)->name('show');
    Route::put('settings', FinanceController::class)->name('toggle');
    Route::post('sync', FinanceController::class)->name('sync');
    Route::post('wallets', FinanceController::class)->name('wallet');
    Route::post('category-presets', FinanceController::class)->name('presets');
    Route::post('categories', FinanceController::class)->name('category');
    Route::put('budgets', FinanceController::class)->name('budget');
    Route::delete('recurring/{id}', FinanceController::class)->name('stop');
    Route::post('transactions', FinanceController::class)->name('create');
    Route::match(['put', 'delete'], 'transactions/{id}', FinanceController::class)->name('change');
    Route::get('export/{format}', FinanceController::class)->whereIn('format', ['csv', 'xlsx'])->middleware('throttle:10,1')->name('export');
});
