<?php

namespace MahmoudAbdelhamid\Transloquent\Tests\Fixtures;

use MahmoudAbdelhamid\Transloquent\Http\Resources\TranslatableCollection;

class ProductCollection extends TranslatableCollection
{
    public $collects = ProductResource::class;
}
