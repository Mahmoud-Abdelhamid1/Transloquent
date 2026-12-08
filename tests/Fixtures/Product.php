<?php

namespace MahmoudAbdelhamid\Transloquent\Tests\Fixtures;

use MahmoudAbdelhamid\Transloquent\Models\TranslatableModel;

class Product extends TranslatableModel
{
    protected $table = 'products';

    protected $fillable = ['price', 'sku'];

    protected array $translatable = ['name', 'description'];
}
