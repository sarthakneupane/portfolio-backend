<?php

use App\Http\Controllers\Api\V1\ArticleController;
use App\Http\Controllers\Api\V1\MessageController;
use App\Http\Controllers\Api\V1\ProjectController;
use App\Http\Controllers\Api\V1\SiteController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware('cache.headers:public;max_age=60;etag')->group(function () {
    Route::get('site', SiteController::class);
    Route::get('projects', ProjectController::class);

    Route::get('travel', [ArticleController::class, 'index'])->defaults('type', 'travel');
    Route::get('travel/{slug}', [ArticleController::class, 'show'])->defaults('type', 'travel');
    Route::get('notes', [ArticleController::class, 'index'])->defaults('type', 'note');
    Route::get('notes/{slug}', [ArticleController::class, 'show'])->defaults('type', 'note');
});

Route::post('v1/messages', MessageController::class)->middleware('throttle:5,1');
