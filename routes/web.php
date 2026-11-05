<?php

use App\Http\Controllers\Admin\Api\MediaController as MediaApiController;
use App\Http\Controllers\Admin\Api\ReorderController;
use App\Http\Controllers\Admin\Auth\LoginController;
use App\Http\Controllers\Admin\DashboardController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('login', [LoginController::class, 'show'])->name('login');
        Route::post('login', [LoginController::class, 'store'])->name('login.store');
    });

    Route::middleware('auth')->group(function () {
        Route::post('logout', [LoginController::class, 'destroy'])->name('logout');
        Route::get('/', DashboardController::class)->name('dashboard');
        Route::view('media', 'admin.media')->name('media');

        Route::prefix('api')->name('api.')->group(function () {
            Route::get('media', [MediaApiController::class, 'index'])->name('media.index');
            Route::post('media', [MediaApiController::class, 'store'])->name('media.store');
            Route::patch('media/{media}', [MediaApiController::class, 'update'])->name('media.update');
            Route::delete('media/{media}', [MediaApiController::class, 'destroy'])->name('media.destroy');
            Route::get('media/{media}/usages', [MediaApiController::class, 'usages'])->name('media.usages');
            Route::post('reorder', ReorderController::class)->name('reorder');
        });
    });
});
