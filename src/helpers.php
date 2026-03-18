<?php

use MahmoudAbdelhamid\Transloquent\Models\Translation;

if (! function_exists('translatable')) {
    /**
     * Get a translation for a model.
     *
     * Usage: translatable($product, 'name')
     *        translatable($product, 'name', 'ar')
     */
    function translatable(
        \Illuminate\Database\Eloquent\Model $model,
        string $key,
        ?string $locale = null
    ): string|null {
        return Translation::fetch(
            $model->getMorphClass(),
            $model->getKey(),
            $key,
            $locale ?? app()->getLocale()
        );
    }
}
