<?php

use App\Admin\AdminResources;
use App\Enums\ArticleType;
use App\Http\Controllers\Admin\Api\MediaController as MediaApiController;
use App\Http\Controllers\Admin\Api\ReorderController;
use App\Http\Controllers\Admin\ArticleController;
use App\Http\Controllers\Admin\Auth\LoginController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\MediaLibraryController;
use App\Http\Controllers\Admin\MessageController;
use App\Http\Controllers\Admin\PageContentController;
use App\Http\Controllers\Admin\ResourceController;
use App\Http\Controllers\Admin\SiteSettingsController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::redirect('/', '/admin');

// Fallback for /storage/... when the web server has no `public/storage` link (it serves real files itself otherwise).
Route::get('storage/{path}', function (string $path) {
    $disk = Storage::disk((string) config('portfolio.media.disk'));

    abort_if(str_contains($path, '..') || ! $disk->exists($path), 404);

    return $disk->response($path, null, ['Cache-Control' => 'public, max-age=31536000, immutable']);
})->where('path', '.*')->name('storage.fallback');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('login', [LoginController::class, 'show'])->name('login');
        Route::post('login', [LoginController::class, 'store'])->name('login.store');
    });

    Route::middleware('auth')->group(function () {
        Route::post('logout', [LoginController::class, 'destroy'])->name('logout');
        Route::get('/', DashboardController::class)->name('dashboard');

        Route::controller(MediaLibraryController::class)->prefix('media')->name('media.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::get('picker', 'picker')->name('picker');
            Route::patch('{media}', 'update')->name('update')->whereNumber('media');
            Route::delete('{media}', 'destroy')->name('destroy')->whereNumber('media');
        });

        Route::prefix('api')->name('api.')->group(function () {
            Route::get('media', [MediaApiController::class, 'index'])->name('media.index');
            Route::post('media', [MediaApiController::class, 'store'])->name('media.store');
            Route::patch('media/{media}', [MediaApiController::class, 'update'])->name('media.update');
            Route::delete('media/{media}', [MediaApiController::class, 'destroy'])->name('media.destroy');
            Route::get('media/{media}/usages', [MediaApiController::class, 'usages'])->name('media.usages');
            Route::post('reorder', ReorderController::class)->name('reorder');
        });

        foreach (ArticleType::cases() as $articleType) {
            $segment = $articleType->segment();

            Route::controller(ArticleController::class)->prefix($segment)->name("{$segment}.")
                ->group(function () use ($articleType) {
                    Route::get('/', 'index')->name('index')->defaults('type', $articleType->value);
                    Route::get('create', 'create')->name('create')->defaults('type', $articleType->value);
                    Route::post('/', 'store')->name('store')->defaults('type', $articleType->value);
                    Route::get('{article}/edit', 'edit')->name('edit')->defaults('type', $articleType->value);
                    Route::put('{article}', 'update')->name('update')->defaults('type', $articleType->value);
                    Route::delete('{article}', 'destroy')->name('destroy')->defaults('type', $articleType->value);
                });
        }

        Route::get('messages', [MessageController::class, 'index'])->name('messages.index');
        Route::get('messages/{message}', [MessageController::class, 'show'])->name('messages.show')->whereNumber('message');
        Route::patch('messages/{message}/read', [MessageController::class, 'toggleRead'])->name('messages.read')->whereNumber('message');
        Route::delete('messages/{message}', [MessageController::class, 'destroy'])->name('messages.destroy')->whereNumber('message');

        Route::get('settings', [SiteSettingsController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [SiteSettingsController::class, 'update'])->name('settings.update');

        Route::get('page-content', [PageContentController::class, 'edit'])->name('page-content.edit');
        Route::put('page-content', [PageContentController::class, 'update'])->name('page-content.update');

        $resourceKeys = AdminResources::keys();

        Route::controller(ResourceController::class)->prefix('{resource}')->name('resources.')
            ->group(function () use ($resourceKeys) {
                Route::get('/', 'index')->name('index')->whereIn('resource', $resourceKeys);
                Route::get('create', 'create')->name('create')->whereIn('resource', $resourceKeys);
                Route::post('/', 'store')->name('store')->whereIn('resource', $resourceKeys);
                Route::get('{id}/edit', 'edit')->name('edit')->whereIn('resource', $resourceKeys)->whereNumber('id');
                Route::put('{id}', 'update')->name('update')->whereIn('resource', $resourceKeys)->whereNumber('id');
                Route::delete('{id}', 'destroy')->name('destroy')->whereIn('resource', $resourceKeys)->whereNumber('id');
            });
    });
});
