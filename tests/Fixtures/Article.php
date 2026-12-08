<?php

namespace MahmoudAbdelhamid\Transloquent\Tests\Fixtures;

use MahmoudAbdelhamid\Transloquent\Models\TranslatableModel;

/** Model with a non-standard primary key. */
class Article extends TranslatableModel
{
    protected $table = 'articles';

    protected $primaryKey = 'article_id';

    protected array $translatable = ['title'];
}
