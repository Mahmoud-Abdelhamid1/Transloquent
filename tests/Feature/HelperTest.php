<?php

use MahmoudAbdelhamid\Transloquent\Tests\Fixtures\Product;

it('returns a translation through the helper', function () {
    $product = Product::create(['name' => ['en' => 'Chair', 'ar' => 'كرسي']]);

    expect(translatable($product, 'name'))->toBe('Chair')
        ->and(translatable($product, 'name', 'ar'))->toBe('كرسي')
        ->and(translatable($product, 'name', 'fr'))->toBe('Chair')
        ->and(translatable($product, 'description'))->toBeNull();

    app()->setLocale('ar');
    expect(translatable($product, 'name'))->toBe('كرسي');
});
