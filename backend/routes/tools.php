<?php

use App\Http\Controllers\ToolController;
use Illuminate\Support\Facades\Route;

Route::prefix('tools/{scope}/{space}/{module}')->name('tools.')->where(['space' => '[1-9][0-9]*', 'id' => '[1-9][0-9]*', 'file' => '[1-9][0-9]*', 'scope' => 'personal|household|family_group', 'module' => 'people|assets|vehicles|bills'])->group(function () {
    Route::get('/', ToolController::class)->name('index');
    Route::post('/', ToolController::class)->name('create');
    Route::post('relationships', ToolController::class)->name('link');
    Route::delete('relationships/{id}', ToolController::class)->name('unlink');
    Route::get('{id}', ToolController::class)->name('show');
    Route::put('{id}/account', ToolController::class)->name('account');
    Route::delete('{id}', ToolController::class)->name('remove');
    Route::match(['put', 'delete'], '{id}/logs/{file}', ToolController::class)->name('log-change');
    Route::put('{id}', ToolController::class)->name('change');
    Route::post('{id}/logs', ToolController::class)->name('log');
    Route::post('{id}/attachments', ToolController::class)->middleware('throttle:10,1')->name('upload');
    Route::get('{id}/attachments/{file}', ToolController::class)->name('download');
});
