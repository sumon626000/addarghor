<?php

use Illuminate\Support\Facades\Route;

Route::get('/v1/health', fn () => response()->json([
    'success' => true,
    'data' => ['status' => 'ok'],
    'error' => null,
]))->middleware('throttle:60,1');
