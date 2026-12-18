<?php

use App\Http\Controllers\ChildController;
use Illuminate\Support\Facades\Route;

Route::prefix('children')->name('children.')->where(['id' => '[1-9][0-9]*', 'record' => '[1-9][0-9]*'])->group(function () {
    Route::get('/', ChildController::class)->name('index');
    Route::get('memories', ChildController::class)->name('memories');
    Route::post('/', ChildController::class)->name('create');
    Route::put('{id}', ChildController::class)->name('change');
    Route::delete('{id}', ChildController::class)->name('remove');
    Route::get('{id}/avatar', [ChildController::class, 'avatar'])->name('avatar');
    Route::get('{id}/records', ChildController::class)->name('records');
    Route::get('{id}/export', ChildController::class)->middleware('throttle:6,1')->name('export');
    Route::get('{id}/records/{record}/photos/{photo}', ChildController::class)->where('photo', '[1-9][0-9]*')->name('photo');
    Route::post('{id}/records', ChildController::class)->name('record-create');
    Route::post('{id}/records/{record}/media', ChildController::class)->middleware('throttle:120,1')->name('record-media');
    Route::put('{id}/records/{record}', ChildController::class)->name('record-change');
    Route::delete('{id}/records/{record}', ChildController::class)->name('record-remove');
});
