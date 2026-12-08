<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use MahmoudAbdelhamid\Transloquent\Tests\Fixtures\PlainModel;
use MahmoudAbdelhamid\Transloquent\Tests\Fixtures\Product;
use MahmoudAbdelhamid\Transloquent\Tests\Fixtures\ProductCollection;
use MahmoudAbdelhamid\Transloquent\Tests\Fixtures\ProductResource;

beforeEach(function () {
    $this->product = Product::create(['name' => ['en' => 'Chair', 'ar' => 'كرسي']]);

    Route::middleware(['set.locale', 'translation.mode'])->group(function () {
        Route::get('/products/{id}', fn ($id) => new ProductResource(Product::findOrFail($id)));
        Route::get('/products', fn () => new ProductCollection(Product::paginate(10)));
        Route::get('/plain', fn () => new ProductResource(PlainModel::create(['slug' => 'x'])));
    });
});

it('returns current locale values', function () {
    $this->getJson("/products/{$this->product->id}", ['Accept-Language' => 'ar'])
        ->assertExactJson(['data' => ['id' => $this->product->id, 'name' => 'كرسي', 'description' => null]]);
});

it('returns all locales in mode=all', function () {
    $response = $this->getJson("/products/{$this->product->id}", ['X-Translation-Mode' => 'all']);

    expect($response->json('data.name'))->toEqual(['en' => 'Chair', 'ar' => 'كرسي']);

    // Empty translations must serialize as an object, not an array
    expect($response->getContent())->toContain('"description":{}');
});

it('returns no translation fields for models without the trait', function () {
    $this->getJson('/plain')->assertExactJson(['data' => ['id' => 1]]);
});

it('works when resolved directly without middleware', function () {
    $array = (new ProductResource($this->product))->toArray(Request::create('/'));

    expect($array)->toBe(['id' => $this->product->id, 'name' => 'Chair', 'description' => null]);
});

it('adds translation_mode to paginated collection meta', function () {
    Product::create(['name' => ['en' => 'Table']]);

    $this->getJson('/products', ['X-Translation-Mode' => 'all'])
        ->assertJsonPath('meta.translation_mode', 'all')
        ->assertJsonPath('meta.total', 2)
        ->assertJsonPath('data.0.name.ar', 'كرسي')
        ->assertJsonPath('data.0.name.en', 'Chair')
        ->assertJsonPath('data.1.name', ['en' => 'Table']);

    $this->getJson('/products')
        ->assertJsonPath('meta.translation_mode', 'current')
        ->assertJsonPath('data.0.name', 'Chair');
});
