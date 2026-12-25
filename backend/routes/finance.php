<?php

use App\Http\Controllers\FinanceController;
use Illuminate\Support\Facades\Route;

Route::prefix('finance/{scope}/{space}')->name('finance.')->where(['scope' => 'personal|household', 'space' => '[1-9][0-9]*', 'id' => '[1-9][0-9]*'])->group(function () {
    Route::get('/', FinanceController::class)->name('show');
    Route::get('home-summary', FinanceController::class)->middleware('throttle:60,1')->name('home-summary');
    Route::post('media-uploads/{upload}', FinanceController::class)->whereUuid('upload')->middleware('throttle:120,1')->name('media-upload');
    Route::get('link-options', FinanceController::class)->name('link-options');
    Route::put('settings', FinanceController::class)->name('toggle');
    Route::post('sync', FinanceController::class)->name('sync');
    Route::post('wallets', FinanceController::class)->name('wallet');
    Route::put('wallets/{id}', FinanceController::class)->name('wallet.change');
    Route::delete('wallets/{id}', FinanceController::class)->name('wallet.delete');
    Route::post('wallets/{id}/restore', FinanceController::class)->name('wallet.restore');
    Route::post('category-presets', FinanceController::class)->name('presets');
    Route::post('categories', FinanceController::class)->name('category');
    Route::put('categories/{id}', FinanceController::class)->name('category.change');
    Route::delete('categories/{id}', FinanceController::class)->name('category.delete');
    Route::post('categories/{id}/restore', FinanceController::class)->name('category.restore');
    Route::put('budgets', FinanceController::class)->name('budget');
    Route::delete('recurring/{id}', FinanceController::class)->name('stop');
    Route::post('transactions', FinanceController::class)->middleware('throttle:60,1')->name('create');
    Route::match(['put', 'delete'], 'transactions/{id}', FinanceController::class)->middleware('throttle:60,1')->name('change');
    Route::get('transactions/{id}/photos/{photo}', FinanceController::class)->whereNumber('photo')->middleware('throttle:120,1')->name('photo');
    Route::get('export/{format}', FinanceController::class)->whereIn('format', ['csv', 'xlsx'])->middleware('throttle:10,1')->name('export');
});
