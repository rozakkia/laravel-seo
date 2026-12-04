<?php

namespace Rozakkia\Seo;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Rozakkia\Seo\Http\RobotsController;
use Rozakkia\Seo\Http\SitemapController;
use Rozakkia\Seo\Sitemap\SitemapManager;

/**
 * Registers the meta state, the meta component, its config, and publishables.
 */
class SeoServiceProvider extends ServiceProvider
{
    /**
     * Merge config and register the per-request meta state and the sitemap.
     */
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/seo.php', 'seo');

        // Scoped: reset between requests and jobs, so meta never leaks under Octane.
        $this->app->scoped('seo', fn () => new SeoManager);
        $this->app->alias('seo', SeoManager::class);

        $this->app->singleton('sitemap', fn () => new SitemapManager);
        $this->app->alias('sitemap', SitemapManager::class);
    }

    /**
     * Register the views, the seo:: component namespace, the sitemap and robots.txt routes, and publishables.
     */
    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'seo');
        Blade::componentNamespace('Rozakkia\\Seo\\View\\Components', 'seo');

        if (config('seo.sitemap.enabled')) {
            Route::get('sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');
            Route::get('sitemap-{page}.xml', [SitemapController::class, 'page'])->whereNumber('page')->name('sitemap.page');
        }

        if (config('seo.robots_txt.enabled')) {
            Route::get('robots.txt', RobotsController::class)->name('robots');
        }

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/seo.php' => config_path('seo.php'),
            ], 'seo-config');
        }
    }
}
