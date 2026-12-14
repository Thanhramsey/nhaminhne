<?php

use App\Http\Controllers\ActivityController;
use Illuminate\Support\Facades\Route;

Route::prefix('families/{family}')->where(array_fill_keys(['family', 'group', 'plan', 'item'], '[1-9][0-9]*'))->name('activities.')->group(function () {
    Route::get('activities', ActivityController::class)->name('index');
    Route::put('delegate', ActivityController::class)->name('delegate');
    Route::post('expense-groups', ActivityController::class)->name('new-group');
    Route::get('expense-groups/{group}', ActivityController::class)->name('group');
    Route::post('expense-groups/{group}/expenses', ActivityController::class)->name('expense');
    Route::delete('expense-groups/{group}/expenses/{item}', ActivityController::class)->name('void');
    Route::post('expense-groups/{group}/settlements', ActivityController::class)->name('pay');
    Route::put('expense-groups/{group}/settlements/{item}', ActivityController::class)->name('confirm');
    Route::post('plans', ActivityController::class)->name('new-plan');
    Route::get('plans/{plan}', ActivityController::class)->name('plan');
    Route::post('plans/{plan}/options', ActivityController::class)->name('option');
    Route::put('plans/{plan}/vote', ActivityController::class)->name('vote');
    Route::put('plans/{plan}/choose', ActivityController::class)->name('choose');
    Route::put('plans/{plan}/attendance', ActivityController::class)->name('attendance');
    Route::post('plans/{plan}/tasks', ActivityController::class)->name('task');
    Route::put('plans/{plan}/tasks/{item}', ActivityController::class)->name('check');
});
