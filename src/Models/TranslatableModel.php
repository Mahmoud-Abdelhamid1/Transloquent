<?php

namespace MahmoudAbdelhamid\Transloquent\Models;

use Illuminate\Database\Eloquent\Model;
use MahmoudAbdelhamid\Transloquent\Traits\HasTranslations;

/**
 * Base model for any translatable Eloquent model.
 *
 * Extend this instead of Model and declare $translatable:
 *
 *   class Product extends TranslatableModel
 *   {
 *       protected $fillable = ['price', 'sku'];
 *       protected array $translatable = ['name', 'description'];
 *   }
 *
 * That's it. create(), update(), fill() all handle translations automatically.
 */
abstract class TranslatableModel extends Model
{
    use HasTranslations;

    /**
     * Fields that are translated (no DB column needed for these).
     * Override in child models.
     */
    protected array $translatable = [];
}
