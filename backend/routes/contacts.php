<?php

use App\Http\Controllers\ContactController;
use Illuminate\Support\Facades\Route;

Route::prefix('households/{household}/contacts')->name('contacts.')->where(['household' => '[1-9][0-9]*', 'id' => '[1-9][0-9]*'])->group(function () {
    Route::get('/', ContactController::class)->name('index');
    Route::post('/', ContactController::class)->name('create');
    Route::put('{id}', ContactController::class)->name('change');
    Route::delete('{id}', ContactController::class)->name('remove');
});
