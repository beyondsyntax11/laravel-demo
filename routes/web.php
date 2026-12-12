<?php

use App\Http\Controllers\QueryDemoController;
use Illuminate\Support\Facades\Route;

Route::get('/', [QueryDemoController::class, 'index']);
Route::get('/demo/{mode}', [QueryDemoController::class, 'show'])->whereIn('mode', ['lazy', 'eager']);
