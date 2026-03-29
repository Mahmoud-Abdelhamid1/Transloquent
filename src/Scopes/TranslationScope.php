<?php

namespace MahmoudAbdelhamid\Transloquent\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class TranslationScope implements Scope
{
    /**
     * Automatically eager-load translations on every query for this model.
     *
     * Loads only:
     *   - The active locale (set by SetLocaleMiddleware via App::setLocale())
     *   - The default fallback locale (config transloquent.default_locale)
     *
     * This keeps queries light — we never load unnecessary locales for
     * mode=current (the common case). When mode=all is needed, the Resource
     * calls getTranslations() which fetches all locales directly.
     */
    public function apply(Builder $builder, Model $model): void
    {
        $builder->with(['translations' => function ($query) {
            $activeLocale  = app()->getLocale();
            $defaultLocale = config('transloquent.default_locale', 'en');

            $locales = array_unique([$activeLocale, $defaultLocale]);

            $query->whereIn('locale', $locales);
        }]);
    }
}