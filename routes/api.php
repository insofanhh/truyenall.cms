<?php

use App\Http\Controllers\APIControllers\V1Controllers\AuthController;
use App\Http\Controllers\APIControllers\V1Controllers\CategoryController;
use App\Http\Controllers\APIControllers\V1Controllers\ChapterController;
use App\Http\Controllers\APIControllers\V1Controllers\StoryController;
use App\Http\Controllers\APIControllers\V1Controllers\UserController;
use App\Http\Controllers\APIControllers\V1Controllers\ReadingHistoryController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::prefix('auth')->group(function () {
        Route::post('login', [AuthController::class, 'login']);
        Route::post('register', [AuthController::class, 'register']);
//        Route::get('find', [AuthController::class, 'find']);
//        Route::middleware(['auth:sanctum', 'abilities:validate_email'])->group(function () {
//            Route::post('verify', [AuthController::class, 'verify']);
//        });
//        Route::middleware(['auth:sanctum', 'abilities:forgot_password'])->group(function () {
//            Route::post('forgot', [AuthController::class, 'forgot']);
//        });
        Route::middleware('auth:sanctum')->group(function () {
            Route::post('logout', [AuthController::class, 'logout']);
        });
    });
    Route::middleware(['auth:sanctum', 'abilities:auth_token'])->group(function () {
        Route::prefix('user')->group(function () {
            Route::get('me', [UserController::class, 'index']);
            Route::get('/reading-history',[ReadingHistoryController::class, 'index']);
        });
    });
    Route::prefix('home')->group(function () {
        Route::prefix('category')->group(function () {
            Route::get('/', [CategoryController::class, 'index']);
        });
        Route::prefix('story')->group(function () {
            Route::get('/', [StoryController::class, 'index']);
            Route::get('/completed', [StoryController::class, 'getCompletedStories']);
            Route::get('/filter-by-chapters', [StoryController::class, 'filterByChapterCount']);
            Route::get('/{categorySlug}', [StoryController::class, 'showWithCategorySlug']);
        });
        Route::prefix('chapter')->group(function () {
            Route::get('/{slug}', [ChapterController::class, 'index']);
            Route::get('/{storySlug}/{chapterSlug}', [ChapterController::class, 'show'])
                ->middleware('auth:sanctum')->withoutMiddleware('auth:sanctum');
        });
    });
});
