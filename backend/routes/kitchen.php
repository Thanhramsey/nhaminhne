<?php

use App\Http\Controllers\KitchenController;
use App\Http\Controllers\PantryController;
use App\Http\Controllers\PriceController;
use Illuminate\Support\Facades\Route;

Route::prefix('households/{household}/kitchen')->name('kitchen.')->where(['household' => '[1-9][0-9]*', 'id' => '[1-9][0-9]*'])->group(function () {
    Route::get('/', KitchenController::class)->name('index');
    Route::post('presets', KitchenController::class)->name('presets');
    Route::post('recipes', KitchenController::class)->name('recipe');
    Route::match(['put', 'delete'], 'recipes/{id}', KitchenController::class)->name('recipe-change');
    Route::put('meals', KitchenController::class)->name('meal');
    Route::delete('meals/{id}', KitchenController::class)->name('meal-remove');
    Route::post('shopping/generate', KitchenController::class)->name('generate');
    Route::post('shopping', KitchenController::class)->name('shopping');
    Route::match(['put', 'delete'], 'shopping/{id}', KitchenController::class)->name('check');
});

Route::prefix('households/{household}/kitchen/pantry')->name('pantry.')->where(['household' => '[1-9][0-9]*', 'id' => '[1-9][0-9]*'])->group(function () {
    Route::get('/', PantryController::class)->name('index');
    Route::post('/', PantryController::class)->name('create');
    Route::match(['put', 'delete'], '{id}', PantryController::class)->name('change');
    Route::post('{id}/consume', PantryController::class)->name('consume');
});

Route::prefix('households/{household}/kitchen/prices')->where(['household' => '[1-9][0-9]*', 'id' => '[1-9][0-9]*'])->group(function () {
    Route::get('/', PriceController::class);
    Route::post('/', PriceController::class)->middleware('throttle:12,1');
    Route::delete('{id}', PriceController::class);
    Route::post('{id}/finance', PriceController::class)->middleware('throttle:12,1');
});
