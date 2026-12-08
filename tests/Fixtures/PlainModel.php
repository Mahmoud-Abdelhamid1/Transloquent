<?php

namespace MahmoudAbdelhamid\Transloquent\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;

class PlainModel extends Model
{
    protected $table = 'categories';

    protected $guarded = [];
}
