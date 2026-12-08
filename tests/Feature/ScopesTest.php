<?php

use Illuminate\Support\Facades\DB;
use MahmoudAbdelhamid\Transloquent\Tests\Fixtures\Article;
use MahmoudAbdelhamid\Transloquent\Tests\Fixtures\Category;
use MahmoudAbdelhamid\Transloquent\Tests\Fixtures\Product;

beforeEach(function () {
    $this->chair = Product::create(['name' => ['en' => 'Chair', 'ar' => 'كرسي', 'fr' => 'Chaise']]);
    $this->table = Product::create(['name' => ['en' => 'Table', 'ar' => 'طاولة']]);
});

it('eager loads only the active and default locales', function () {
    app()->setLocale('ar');

    $product = Product::find($this->chair->id);

    expect($product->relationLoaded('translations'))->toBeTrue()
        ->and($product->translations->pluck('locale')->unique()->sort()->values()->all())->toBe(['ar', 'en']);
});

it('avoids N+1 queries when reading translations', function () {
    Product::create(['name' => ['en' => 'Lamp']]);

    DB::enableQueryLog();
    $names = Product::all()->map->name->all();
    $queries = count(DB::getQueryLog());

    expect($names)->toBe(['Chair', 'Table', 'Lamp'])
        ->and($queries)->toBe(2);
});

it('can disable the global scope', function () {
    $product = Product::withoutTranslations()->find($this->chair->id);

    expect($product->relationLoaded('translations'))->toBeFalse()
        ->and($product->name)->toBe('Chair');
});

it('can load all locales', function () {
    $product = Product::withoutTranslations()->withAllTranslations()->find($this->chair->id);

    expect($product->translations)->toHaveCount(3);
});

it('filters by translated value in any locale', function () {
    expect(Product::whereTranslation('name', 'Chair')->pluck('id')->all())->toBe([$this->chair->id])
        ->and(Product::whereTranslation('name', 'طاولة')->pluck('id')->all())->toBe([$this->table->id])
        ->and(Product::whereTranslation('name', 'Nothing')->count())->toBe(0);
});

it('filters with an operator', function () {
    expect(Product::whereTranslation('name', 'like', '%ab%')->pluck('id')->all())->toBe([$this->table->id]);
});

it('filters restricted to a locale', function () {
    expect(Product::whereTranslation('name', 'Chair', locale: 'ar')->count())->toBe(0)
        ->and(Product::whereTranslation('name', 'كرسي', locale: 'ar')->count())->toBe(1)
        ->and(Product::whereTranslation('name', 'like', 'Ch%', locale: 'fr')->count())->toBe(1);
});

it('filters with whereTranslationIn', function () {
    expect(Product::whereTranslationIn('name', 'ar', 'كرسي')->first()->id)->toBe($this->chair->id)
        ->and(Product::whereTranslationIn('name', 'en', 'كرسي')->count())->toBe(0);
});

it('does not return duplicates when several locales match', function () {
    expect(Product::whereTranslation('name', 'like', '%')->count())->toBe(2);
});

it('does not match translations of another morph type', function () {
    Category::create(['name' => ['en' => 'Sofa']]);

    expect(Product::whereTranslation('name', 'Sofa')->count())->toBe(0)
        ->and(Category::whereTranslation('name', 'Sofa')->count())->toBe(1);
});

it('filters models that use a custom primary key', function () {
    $article = Article::create(['title' => ['en' => 'Hello']]);

    expect(Article::whereTranslation('title', 'Hello')->first()?->article_id)->toBe($article->article_id);
});
