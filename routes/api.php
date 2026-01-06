<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\PostController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::post('/auth/token', [AuthController::class, 'store'])->name('tokens.store');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/posts', [PostController::class, 'index'])
            ->middleware('abilities:posts:read')
            ->name('posts.index');

        Route::get('/posts/{post}', [PostController::class, 'show'])
            ->middleware('abilities:posts:read')
            ->name('posts.show');

        Route::post('/posts', [PostController::class, 'store'])
            ->middleware('abilities:posts:write')
            ->name('posts.store');

        Route::post('/posts/bulk', [PostController::class, 'bulkStore'])
            ->middleware('abilities:posts:write')
            ->name('posts.bulk-store');

        Route::match(['put', 'patch'], '/posts/{post}', [PostController::class, 'update'])
            ->middleware('abilities:posts:write')
            ->name('posts.update');

        Route::delete('/posts/{post}', [PostController::class, 'destroy'])
            ->middleware('abilities:posts:write')
            ->name('posts.destroy');
    });
});
