<?php

namespace MahmoudAbdelhamid\Transloquent\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;
use MahmoudAbdelhamid\Transloquent\Traits\HasTranslations;

class Category extends Model
{
    use HasTranslations;

    protected $table = 'categories';

    protected $fillable = ['slug'];

    protected array $translatable = ['name'];
}
