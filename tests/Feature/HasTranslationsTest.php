<?php

use Illuminate\Support\Facades\Schema;
use MahmoudAbdelhamid\Transloquent\Models\Translation;
use MahmoudAbdelhamid\Transloquent\Tests\Fixtures\Category;
use MahmoudAbdelhamid\Transloquent\Tests\Fixtures\Product;

function makeProduct(array $name = ['en' => 'Chair', 'ar' => 'كرسي'], array $extra = []): Product
{
    return Product::create(array_merge(['price' => 10, 'name' => $name], $extra));
}

it('stores translations on create without touching model columns', function () {
    $product = makeProduct();

    expect(Translation::count())->toBe(2)
        ->and(Schema::hasColumn('products', 'name'))->toBeFalse()
        ->and($product->getAttributes())->not->toHaveKey('name');

    $this->assertDatabaseHas('translations', [
        'translatable_type' => Product::class,
        'translatable_id'   => $product->id,
        'locale'            => 'ar',
        'key'               => 'name',
        'value'             => 'كرسي',
    ]);
});

it('does not require translatable fields to be fillable', function () {
    $product = makeProduct(extra: ['description' => ['en' => 'Wooden']]);

    expect($product->fresh()->description)->toBe('Wooden');
});

it('reads the value for the active locale', function () {
    $product = makeProduct();

    app()->setLocale('ar');
    expect(Product::find($product->id)->name)->toBe('كرسي');

    app()->setLocale('en');
    expect(Product::find($product->id)->name)->toBe('Chair');
});

it('falls back to the default locale', function () {
    $product = makeProduct();

    app()->setLocale('fr');

    expect(Product::find($product->id)->name)->toBe('Chair');
});

it('falls back to the first available locale when default is missing', function () {
    $product = makeProduct(['ar' => 'كرسي']);

    app()->setLocale('fr');

    expect($product->fresh()->getTranslation('name'))->toBe('كرسي')
        ->and(Product::withoutTranslations()->find($product->id)->name)->toBe('كرسي');
});

it('returns null when no translation exists', function () {
    $product = makeProduct();

    expect(Product::find($product->id)->description)->toBeNull();
});

it('returns the translation for an explicit locale', function () {
    $product = makeProduct(['en' => 'Chair', 'ar' => 'كرسي', 'fr' => 'Chaise']);

    // Active locale is "en" → global scope only loaded en; "fr" must still resolve.
    $loaded = Product::find($product->id);

    expect($loaded->getTranslation('name', 'ar'))->toBe('كرسي')
        ->and($loaded->getTranslation('name', 'fr'))->toBe('Chaise');
});

it('returns all translations for a key', function () {
    $product = makeProduct();

    expect($product->getTranslations('name'))->toEqual(['en' => 'Chair', 'ar' => 'كرسي'])
        ->and($product->getTranslations('description'))->toBe([]);
});

it('updates existing translations without creating duplicates', function () {
    $product = makeProduct();

    $product->update(['name' => ['en' => 'Table', 'de' => 'Tisch']]);

    expect(Translation::count())->toBe(3)
        ->and($product->getTranslations('name'))->toEqual(['en' => 'Table', 'ar' => 'كرسي', 'de' => 'Tisch']);
});

it('reflects updated values on an already loaded model', function () {
    $product = makeProduct();

    $loaded = Product::find($product->id);
    expect($loaded->name)->toBe('Chair');

    $loaded->update(['name' => ['en' => 'Table']]);

    expect($loaded->name)->toBe('Table')
        ->and($loaded->toArray()['name'])->toBe('Table');
});

it('persists translations via fill and save', function () {
    $product = new Product();
    $product->fill(['price' => 5, 'name' => ['en' => 'Lamp']]);
    $product->save();

    expect($product->fresh()->name)->toBe('Lamp');
});

it('persists translations set through the manual API', function () {
    $product = makeProduct();

    $product->setTranslation('name', 'fr', 'Chaise')
        ->setTranslationsForLocale('de', ['name' => 'Stuhl', 'description' => 'Holz'])
        ->setTranslationsArray(['es' => ['name' => 'Silla']])
        ->save();

    expect($product->getTranslations('name'))->toEqual([
        'en' => 'Chair', 'ar' => 'كرسي', 'fr' => 'Chaise', 'de' => 'Stuhl', 'es' => 'Silla',
    ])->and($product->getTranslation('description', 'de'))->toBe('Holz');
});

it('saves staged translations even when no model attribute changed', function () {
    $product = makeProduct();

    $product->setTranslation('name', 'fr', 'Chaise')->save();

    expect($product->getTranslation('name', 'fr'))->toBe('Chaise');
});

it('deletes translations when the model is deleted', function () {
    $product = makeProduct();
    $other   = makeProduct(['en' => 'Desk']);

    $product->delete();

    expect(Translation::count())->toBe(1)
        ->and(Translation::first()->translatable_id)->toBe($other->id);
});

it('serializes to array without the raw translations relation', function () {
    $product = makeProduct();

    $array = Product::find($product->id)->toArray();

    expect($array)->not->toHaveKey('translations')
        ->and($array['name'])->toBe('Chair')
        ->and($array['description'])->toBeNull()
        ->and(json_decode(Product::find($product->id)->toJson(), true)['name'])->toBe('Chair');
});

it('can serialize an unsaved model', function () {
    $product = new Product(['price' => 1, 'name' => ['en' => 'Chair']]);

    expect($product->toArray())->toMatchArray(['name' => null, 'description' => null]);
});

it('returns null for translatable attributes on unsaved models', function () {
    $product = new Product(['name' => ['en' => 'Chair']]);

    expect($product->name)->toBeNull();
});

it('keeps translations isolated between morph types', function () {
    $product  = makeProduct();
    $category = Category::create(['slug' => 'c', 'name' => ['en' => 'Furniture']]);

    expect($product->id)->toBe($category->id)
        ->and(Category::find($category->id)->name)->toBe('Furniture')
        ->and(Product::find($product->id)->name)->toBe('Chair');
});

it('works with the trait on a plain Eloquent model', function () {
    $category = Category::create(['slug' => 'furniture', 'name' => ['en' => 'Furniture', 'ar' => 'أثاث']]);

    app()->setLocale('ar');

    expect(Category::first()->name)->toBe('أثاث')
        ->and(Category::first()->slug)->toBe('furniture');
});

it('reports which attributes are translatable', function () {
    $product = new Product();

    expect($product->getTranslatableAttributes())->toBe(['name', 'description'])
        ->and($product->isTranslatableAttribute('name'))->toBeTrue()
        ->and($product->isTranslatableAttribute('price'))->toBeFalse();
});
