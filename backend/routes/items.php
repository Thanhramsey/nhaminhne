<?php

use App\Http\Controllers\ItemController;
use Illuminate\Support\Facades\Route;

Route::prefix('households/{household}/items')->name('items.')->where(['household' => '[1-9][0-9]*', 'id' => '[1-9][0-9]*'])->group(function () {
    Route::get('/', ItemController::class)->name('index');
    Route::post('/', ItemController::class)->name('create');
    Route::put('{id}', ItemController::class)->name('change');
    Route::delete('{id}', ItemController::class)->name('remove');
    Route::post('{id}/lend', ItemController::class)->name('lend');
    Route::post('{id}/return', ItemController::class)->name('return');
});
