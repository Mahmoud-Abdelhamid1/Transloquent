<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use MahmoudAbdelhamid\Transloquent\Http\Middleware\SetLocaleMiddleware;
use MahmoudAbdelhamid\Transloquent\Http\Middleware\TranslationModeMiddleware;

beforeEach(function () {
    Route::get('/locale', fn () => response()->json(['locale' => app()->getLocale()]))
        ->middleware('set.locale');

    Route::get('/mode', fn (Request $request) => response()->json([
        'mode'   => $request->attributes->get('translation_mode'),
        'static' => TranslationModeMiddleware::modeFromRequest($request),
    ]))->middleware('translation.mode');
});

it('registers middleware aliases', function () {
    $aliases = app('router')->getMiddleware();

    expect($aliases['set.locale'])->toBe(SetLocaleMiddleware::class)
        ->and($aliases['translation.mode'])->toBe(TranslationModeMiddleware::class);
});

it('uses the default locale when no header is sent', function () {
    $this->getJson('/locale')
        ->assertJson(['locale' => 'en'])
        ->assertHeader('Content-Language', 'en');
});

it('sets the locale from the header', function (string $header, string $expected) {
    $this->getJson('/locale', ['Accept-Language' => $header])
        ->assertJson(['locale' => $expected])
        ->assertHeader('Content-Language', $expected);
})->with([
    'simple'         => ['ar', 'ar'],
    'with region'    => ['ar-EG', 'ar'],
    'uppercase'      => ['FR-fr', 'fr'],
    'quality list'   => ['en-US,en;q=0.9,ar;q=0.8', 'en'],
    'reordered list' => ['en;q=0.5,ar;q=0.9', 'ar'],
]);

it('falls back to the default locale for non whitelisted locales', function () {
    config()->set('transloquent.allowed_locales', ['en', 'ar']);

    $this->getJson('/locale', ['Accept-Language' => 'de'])->assertJson(['locale' => 'en']);
    $this->getJson('/locale', ['Accept-Language' => 'ar-SA'])->assertJson(['locale' => 'ar']);
});

it('supports a custom locale header', function () {
    config()->set('transloquent.locale_header', 'X-Locale');

    $this->getJson('/locale', ['X-Locale' => 'ar', 'Accept-Language' => 'fr'])->assertJson(['locale' => 'ar']);
});

it('resolves the translation mode', function (array $headers, string $expected) {
    $this->getJson('/mode', $headers)->assertJson(['mode' => $expected, 'static' => $expected]);
})->with([
    'no header'      => [[], 'current'],
    'all'            => [['X-Translation-Mode' => 'all'], 'all'],
    'current'        => [['X-Translation-Mode' => 'current'], 'current'],
    'case-insensitive' => [['X-Translation-Mode' => 'ALL'], 'all'],
    'invalid'        => [['X-Translation-Mode' => 'bogus'], 'current'],
]);

it('uses the configured default mode', function () {
    config()->set('transloquent.default_mode', 'all');
    $this->getJson('/mode')->assertJson(['mode' => 'all']);

    config()->set('transloquent.default_mode', 'nonsense');
    $this->getJson('/mode')->assertJson(['mode' => 'current']);
});

it('supports a custom mode header', function () {
    config()->set('transloquent.mode_header', 'X-Mode');

    $this->getJson('/mode', ['X-Mode' => 'all'])->assertJson(['mode' => 'all']);
});

it('defaults to current mode when the middleware did not run', function () {
    expect(TranslationModeMiddleware::modeFromRequest(Request::create('/')))->toBe('current');
});
