<?php

namespace App\Providers;

use App\Services\FrontendRevalidator;
use App\Support\FrontendTags;
use App\Support\MediaLookup;
use Illuminate\Support\ServiceProvider;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(
            ImageManager::class,
            fn () => new ImageManager(new Driver),
        );
        $this->app->scoped(MediaLookup::class);
        $this->app->singleton(FrontendRevalidator::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        foreach (FrontendTags::MODELS as $model => $tags) {
            $queueRevalidation = fn () => app(FrontendRevalidator::class)->queue(...$tags);

            $model::saved($queueRevalidation);
            $model::deleted($queueRevalidation);
        }
    }
}
