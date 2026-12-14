<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::get('v1/health', function () {
    DB::select('SELECT 1');

    return ['status' => 'ok'];
});
