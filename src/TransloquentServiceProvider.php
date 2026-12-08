<?php

namespace MahmoudAbdelhamid\Transloquent;

use Illuminate\Support\ServiceProvider;
use Illuminate\Routing\Router;
use MahmoudAbdelhamid\Transloquent\Http\Middleware\SetLocaleMiddleware;
use MahmoudAbdelhamid\Transloquent\Http\Middleware\TranslationModeMiddleware;

class TransloquentServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__ . '/../config/transloquent.php',
            'transloquent'
        );
    }

    public function boot(): void
    {
        // Publish config
        $this->publishes([
            __DIR__ . '/../config/transloquent.php' => config_path('transloquent.php'),
        ], 'transloquent-config');

        // Publish migrations
        $this->publishes([
            __DIR__ . '/../database/migrations/' => database_path('migrations'),
        ], 'transloquent-migrations');

        // Load migrations directly (so users don't have to publish)
        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');

        // Register middleware aliases
        /** @var Router $router */
        $router = $this->app['router'];
        $router->aliasMiddleware('set.locale', SetLocaleMiddleware::class);
        $router->aliasMiddleware('translation.mode', TranslationModeMiddleware::class);
    }
}
