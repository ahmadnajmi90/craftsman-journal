<?php

use App\Http\Controllers\Api\PostController;
use App\Http\Controllers\Api\TokenController;
use Illuminate\Support\Facades\Route;

Route::post('/tokens', [TokenController::class, 'store'])->middleware('throttle:login');
Route::middleware(['auth:sanctum', 'throttle:60,1'])->group(function () {
    Route::delete('/tokens/current', [TokenController::class, 'destroy']);
    Route::get('/posts', [PostController::class, 'index'])->middleware('abilities:posts:read');
    Route::get('/posts/{post}', [PostController::class, 'show'])->middleware('abilities:posts:read');
    Route::post('/posts', [PostController::class, 'store'])->middleware('abilities:posts:write');
    Route::match(['put', 'patch'], '/posts/{post}', [PostController::class, 'update'])->middleware('abilities:posts:write');
    Route::delete('/posts/{post}', [PostController::class, 'destroy'])->middleware('abilities:posts:write');
});
