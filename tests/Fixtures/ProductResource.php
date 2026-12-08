<?php

namespace MahmoudAbdelhamid\Transloquent\Tests\Fixtures;

use Illuminate\Http\Request;
use MahmoudAbdelhamid\Transloquent\Http\Resources\TranslatableResource;

class ProductResource extends TranslatableResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            ...$this->translationFields($request),
        ];
    }
}
