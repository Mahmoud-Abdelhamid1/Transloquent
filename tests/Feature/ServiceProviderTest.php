<?php

use Illuminate\Support\ServiceProvider;
use MahmoudAbdelhamid\Transloquent\TransloquentServiceProvider;

it('merges the package config', function () {
    expect(config('transloquent.default_locale'))->toBe('en')
        ->and(config('transloquent.table'))->toBe('translations')
        ->and(config('transloquent.default_mode'))->toBe('current')
        ->and(config('transloquent.mode_header'))->toBe('X-Translation-Mode')
        ->and(config('transloquent.locale_header'))->toBe('Accept-Language')
        ->and(config('transloquent.allowed_locales'))->toBe([]);
});

it('publishes the config file as transloquent.php', function () {
    $paths = ServiceProvider::pathsToPublish(TransloquentServiceProvider::class, 'transloquent-config');

    expect(array_values($paths))->toBe([config_path('transloquent.php')]);
});

it('publishes the migrations', function () {
    $paths = ServiceProvider::pathsToPublish(TransloquentServiceProvider::class, 'transloquent-migrations');

    expect(array_values($paths))->toBe([database_path('migrations')]);
});

it('runs the translations migration', function () {
    expect(\Illuminate\Support\Facades\Schema::hasTable('translations'))->toBeTrue();
});
