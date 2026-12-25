<?php

use App\Http\Controllers\FamilyPostController;
use Illuminate\Support\Facades\Route;

Route::prefix('families/{family}/posts')->where(['family' => '[1-9][0-9]*', 'post' => '[1-9][0-9]*', 'reply' => '[1-9][0-9]*'])
    ->middleware('throttle:40,1')->name('posts.')->group(function () {
        Route::get('', FamilyPostController::class)->name('index');
        Route::post('media-uploads/{upload}', FamilyPostController::class)->whereUuid('upload')->withoutMiddleware('throttle:40,1')->middleware('throttle:120,1')->name('media-upload');
        Route::post('', FamilyPostController::class)->name('create');
        Route::put('{post}', FamilyPostController::class)->name('update');
        Route::delete('{post}', FamilyPostController::class)->name('delete');
        Route::get('{post}/media/{media}', FamilyPostController::class)->whereNumber('media')->withoutMiddleware('throttle:40,1')->middleware('throttle:120,1')->name('media');
        Route::get('{post}/replies', FamilyPostController::class)->name('replies');
        Route::post('{post}/replies', FamilyPostController::class)->name('reply');
        Route::delete('{post}/replies/{reply}', FamilyPostController::class)->name('delete-reply');
    });
