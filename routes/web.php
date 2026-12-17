<?php

use App\Http\Controllers\IdempotencyDemoController;
use App\Http\Controllers\QueryDemoController;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\Route;

Route::get('/', [QueryDemoController::class, 'index']);
// Local educational endpoint only; do not deploy without authentication/authorization.
Route::post('/demo/orders', [IdempotencyDemoController::class, 'store'])
    ->withoutMiddleware(ValidateCsrfToken::class);
Route::get('/demo/{mode}', [QueryDemoController::class, 'show'])->whereIn('mode', ['lazy', 'eager']);
