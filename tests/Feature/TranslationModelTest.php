<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use MahmoudAbdelhamid\Transloquent\Models\Translation;
use MahmoudAbdelhamid\Transloquent\Tests\Fixtures\Product;

function seedRows(array $rows): void
{
    foreach ($rows as [$locale, $key, $value]) {
        Translation::create([
            'translatable_type' => 'product',
            'translatable_id'   => 1,
            'locale'            => $locale,
            'key'               => $key,
            'value'             => $value,
        ]);
    }
}

it('fetches with the fallback chain', function () {
    seedRows([['en', 'name', 'Chair'], ['ar', 'name', 'كرسي'], ['fr', 'title', 'Titre']]);

    expect(Translation::fetch('product', 1, 'name', 'ar'))->toBe('كرسي')
        ->and(Translation::fetch('product', 1, 'name', 'de'))->toBe('Chair')
        ->and(Translation::fetch('product', 1, 'title', 'de'))->toBe('Titre')
        ->and(Translation::fetch('product', 1, 'missing', 'en'))->toBeNull()
        ->and(Translation::fetch('product', 2, 'name', 'en'))->toBeNull();
});

it('fetches all keys for a locale', function () {
    seedRows([['en', 'name', 'Chair'], ['ar', 'name', 'كرسي'], ['fr', 'title', 'Titre']]);

    expect(Translation::fetchAll('product', 1, 'ar')->all())->toBe(['name' => 'كرسي', 'title' => 'Titre'])
        ->and(Translation::fetchAll('product', 1, 'de')->all())->toBe(['name' => 'Chair', 'title' => 'Titre'])
        ->and(Translation::fetchAll('product', 99, 'en')->all())->toBe([]);
});

it('exposes the morphTo relation', function () {
    $product = Product::create(['name' => ['en' => 'Chair']]);

    expect(Translation::first()->translatable)->toBeInstanceOf(Product::class)
        ->and(Translation::first()->translatable->is($product))->toBeTrue();
});

it('respects the configured table name', function () {
    config()->set('transloquent.table', 'custom_translations');

    Schema::create('custom_translations', function (Blueprint $table) {
        $table->id();
        $table->morphs('translatable');
        $table->string('locale', 10);
        $table->string('key');
        $table->text('value')->nullable();
        $table->timestamps();
    });

    $product = Product::create(['name' => ['en' => 'Chair']]);

    expect((new Translation())->getTable())->toBe('custom_translations')
        ->and(Translation::count())->toBe(1)
        ->and(Product::whereTranslation('name', 'Chair')->first()?->id)->toBe($product->id);

    $this->assertDatabaseCount('translations', 0);
});
