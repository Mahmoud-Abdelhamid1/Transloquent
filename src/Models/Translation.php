<?php

namespace MahmoudAbdelhamid\Transloquent\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Translation extends Model
{
    protected $fillable = [
        'translatable_id',
        'translatable_type',
        'locale',
        'key',
        'value',
    ];

    public function getTable(): string
    {
        return config('transloquent.table', 'translations');
    }

    public function translatable(): MorphTo
    {
        return $this->morphTo();
    }

    // -------------------------------------------------------------------------
    // Static helpers used by HasTranslations trait
    // -------------------------------------------------------------------------

    /**
     * Fetch a single translated value with fallback chain.
     * Chain: requested locale → default locale → first available → null
     */
    public static function fetch(
        string $type,
        int|string $id,
        string $key,
        string $locale
    ): string|null {
        $defaultLocale = config('transloquent.default_locale', 'en');

        // Load all translations for this model + key in one query (max ~few rows)
        $rows = static::query()
            ->where('translatable_type', $type)
            ->where('translatable_id', $id)
            ->where('key', $key)
            ->get(['locale', 'value'])
            ->keyBy('locale');

        if ($rows->isEmpty()) {
            return null;
        }

        // 1. Requested locale
        if ($rows->has($locale)) {
            return $rows[$locale]->value;
        }

        // 2. Default locale
        if ($rows->has($defaultLocale)) {
            return $rows[$defaultLocale]->value;
        }

        // 3. First available
        return $rows->first()->value;
    }

    /**
     * Fetch all keys for a model in a given locale (used for eager loading).
     * Returns a keyed collection: ['name' => 'value', ...]
     */
    public static function fetchAll(
        string $type,
        int|string $id,
        string $locale
    ): \Illuminate\Support\Collection {
        $defaultLocale = config('transloquent.default_locale', 'en');

        $rows = static::query()
            ->where('translatable_type', $type)
            ->where('translatable_id', $id)
            ->get(['locale', 'key', 'value']);

        if ($rows->isEmpty()) {
            return collect();
        }

        // Group by key, then resolve each key using the fallback chain
        return $rows->groupBy('key')->map(function ($group) use ($locale, $defaultLocale) {
            $byLocale = $group->keyBy('locale');

            return $byLocale[$locale]->value
                ?? $byLocale[$defaultLocale]->value
                ?? $group->first()->value;
        });
    }
}
