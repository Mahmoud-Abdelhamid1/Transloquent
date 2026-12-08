<?php

namespace MahmoudAbdelhamid\Transloquent\Traits;

use MahmoudAbdelhamid\Transloquent\Models\Translation;
use MahmoudAbdelhamid\Transloquent\Scopes\TranslationScope;

trait HasTranslations
{
    /**
     * Declare translatable fields in your model:
     * protected array $translatable = ['name', 'description'];
     */

    // -------------------------------------------------------------------------
    // Initialization
    // -------------------------------------------------------------------------

    public function initializeHasTranslations(): void
    {
        $this->stagedTranslations = [];
        $this->loadedTranslations = [];
    }

    // -------------------------------------------------------------------------
    // Boot
    // -------------------------------------------------------------------------

    public static function bootHasTranslations(): void
    {
        // Register global scope — auto-eager-loads translations on every query
        static::addGlobalScope(new TranslationScope());

        static::saved(function ($model) {
            $model->persistStagedTranslations();
        });

        static::deleted(function ($model) {
            Translation::query()
                ->where('translatable_type', $model->getMorphClass())
                ->where('translatable_id', $model->getKey())
                ->delete();
        });
    }

    // -------------------------------------------------------------------------
    // fill() override — extracts translatable arrays before Eloquent sees them
    // -------------------------------------------------------------------------

    /**
     * Intercept fill() to extract translatable locale-keyed arrays before
     * Eloquent's guard logic runs. Translatable fields do NOT need to be
     * in $fillable.
     */
    public function fill(array $attributes): static
    {
        foreach ($this->getTranslatableAttributes() as $field) {
            if (array_key_exists($field, $attributes) && is_array($attributes[$field])) {
                $this->stageFromLocaleArray($field, $attributes[$field]);
                unset($attributes[$field]);
            }
        }

        return parent::fill($attributes);
    }

    protected function stageFromLocaleArray(string $field, array $localeValues): void
    {
        foreach ($localeValues as $locale => $value) {
            $this->stagedTranslations[$locale][$field] = (string) $value;
        }
    }

    // -------------------------------------------------------------------------
    // toArray() — clean serialization without raw translations relation
    // -------------------------------------------------------------------------

    /**
     * Override toArray() so that:
     *   - Translatable fields return their resolved value (mode=current behaviour)
     *   - The raw 'translations' relation is stripped from output
     *
     * This means returning a model directly (without a Resource) still gives
     * a clean, consistent response identical to mode=current.
     *
     * Resources still work as before — TranslatableResource calls
     * getTranslations() directly for mode=all, bypassing this.
     */
    public function toArray(): array
    {
        $array = parent::toArray();

        // Strip the raw translations relation — consumers should never see it
        unset($array['translations']);

        // Replace each translatable key with its resolved translated value
        foreach ($this->getTranslatableAttributes() as $field) {
            $array[$field] = $this->getTranslation($field);
        }

        return $array;
    }

    // -------------------------------------------------------------------------
    // getAttribute — transparent reading
    // -------------------------------------------------------------------------

    public function getAttribute($key): mixed
    {
        if ($this->isTranslatableAttribute($key) && $this->exists) {
            return $this->getTranslation($key);
        }

        return parent::getAttribute($key);
    }

    /**
     * Get translation for a key in the active locale.
     * Fallback chain: requested locale → default locale → first available → null
     */
    public function getTranslation(string $key, ?string $locale = null): ?string
    {
        $locale        = $locale ?? app()->getLocale();
        $defaultLocale = config('transloquent.default_locale', 'en');

        // Unsaved model — nothing can be stored for it yet
        if ($this->getKey() === null) {
            return null;
        }

        // Use eager-loaded cache first (avoids extra queries).
        // The global scope only loads the active + default locales, so for any
        // other explicitly requested locale that isn't cached we must query.
        $cacheCoversLocale = isset($this->loadedTranslations[$locale][$key])
            || $locale === app()->getLocale();

        if (! empty($this->loadedTranslations) && $cacheCoversLocale) {
            return $this->loadedTranslations[$locale][$key]
                ?? $this->loadedTranslations[$defaultLocale][$key]
                ?? $this->loadedTranslations[array_key_first($this->loadedTranslations)][$key]
                ?? null;
        }

        return Translation::fetch(
            $this->getMorphClass(),
            $this->getKey(),
            $key,
            $locale
        );
    }

    /**
     * Get all translations for a key across every locale.
     * Returns: ['en' => 'Chair', 'ar' => 'كرسي']
     * Used by TranslatableResource for mode=all.
     */
    public function getTranslations(string $key): array
    {
        return Translation::query()
            ->where('translatable_type', $this->getMorphClass())
            ->where('translatable_id', $this->getKey())
            ->where('key', $key)
            ->pluck('value', 'locale')
            ->toArray();
    }

    // -------------------------------------------------------------------------
    // Search scope — whereTranslation()
    // -------------------------------------------------------------------------

    /**
     * Filter by a translated field value.
     *
     * Searches ALL locales by default — a match in any locale returns the model.
     * Optionally restrict to a specific locale.
     *
     * Usage:
     *   Product::whereTranslation('name', 'Chair')->get()
     *   Product::whereTranslation('name', 'like', '%chai%')->get()
     *   Product::whereTranslation('name', 'Chair', locale: 'ar')->get()
     *   Product::whereTranslation('name', 'like', '%chai%', locale: 'en')->get()
     *
     * Uses a WHERE EXISTS subquery — avoids duplicate rows from JOIN when
     * multiple locales match the same model.
     */
    public function scopeWhereTranslation(
        $query,
        string  $key,
        mixed   $operatorOrValue,
        mixed   $value = null,
        ?string $locale = null
    ): void {
        // Normalise operator/value — same pattern as Eloquent's where()
        if ($value === null) {
            $operator = '=';
            $value    = $operatorOrValue;
        } else {
            $operator = $operatorOrValue;
        }

        $query->whereExists(function ($sub) use ($key, $operator, $value, $locale) {
            $sub->select(\DB::raw(1))
                ->from(config('transloquent.table', 'translations'))
                ->whereColumn(
                    config('transloquent.table', 'translations') . '.translatable_id',
                    $this->getQualifiedKeyName()
                )
                ->where(
                    config('transloquent.table', 'translations') . '.translatable_type',
                    $this->getMorphClass()
                )
                ->where(config('transloquent.table', 'translations') . '.key', $key)
                ->where(config('transloquent.table', 'translations') . '.value', $operator, $value);

            // If a specific locale is requested, restrict to it
            if ($locale !== null) {
                $sub->where(
                    config('transloquent.table', 'translations') . '.locale',
                    $locale
                );
            }
        });
    }

    /**
     * Convenience scope: filter by translation in a specific locale.
     *
     * Usage:
     *   Product::whereTranslationIn('name', 'ar', 'كرسي')->get()
     */
    public function scopeWhereTranslationIn(
        $query,
        string $key,
        string $locale,
        mixed  $value
    ): void {
        $this->scopeWhereTranslation($query, $key, '=', $value, $locale);
    }

    // -------------------------------------------------------------------------
    // Manual writing API
    // -------------------------------------------------------------------------

    public function setTranslation(string $key, string $locale, string $value): static
    {
        $this->stagedTranslations[$locale][$key] = $value;
        return $this;
    }

    public function setTranslationsForLocale(string $locale, array $translations): static
    {
        foreach ($translations as $key => $value) {
            $this->stagedTranslations[$locale][$key] = $value;
        }
        return $this;
    }

    public function setTranslationsArray(array $translationsByLocale): static
    {
        foreach ($translationsByLocale as $locale => $keys) {
            $this->setTranslationsForLocale($locale, $keys);
        }
        return $this;
    }

    public function persistStagedTranslations(): void
    {
        if (empty($this->stagedTranslations)) {
            return;
        }

        foreach ($this->stagedTranslations as $locale => $keys) {
            foreach ($keys as $key => $value) {
                Translation::updateOrCreate(
                    [
                        'translatable_type' => $this->getMorphClass(),
                        'translatable_id'   => $this->getKey(),
                        'locale'            => $locale,
                        'key'               => $key,
                    ],
                    ['value' => $value]
                );

                // Keep the in-memory cache in sync so re-reads see the new value
                if (! empty($this->loadedTranslations)) {
                    $this->loadedTranslations[$locale][$key] = $value;
                }
            }
        }

        // The loaded relation is now stale; drop it so it lazy-loads fresh if accessed
        $this->unsetRelation('translations');

        $this->stagedTranslations = [];
    }

    // -------------------------------------------------------------------------
    // Eager loading — still available if you need to bypass the global scope
    // -------------------------------------------------------------------------

    /**
     * Manually eager-load translations (all locales).
     * Usually not needed since TranslationScope handles this automatically.
     * Useful when you explicitly need ALL locales loaded (e.g. for mode=all).
     *
     * Usage: Product::withAllTranslations()->get()
     */
    public function scopeWithAllTranslations($query): void
    {
        $query->with('translations');
    }

    /**
     * Disable the auto-loading global scope for this query.
     * Useful in jobs/CLI where you don't need translations at all.
     *
     * Usage: Product::withoutTranslations()->get()
     */
    public function scopeWithoutTranslations($query): void
    {
        $query->withoutGlobalScope(TranslationScope::class);
    }

    public function setRelation($relation, $value): static
    {
        parent::setRelation($relation, $value);

        if ($relation === 'translations' && $value instanceof \Illuminate\Database\Eloquent\Collection) {
            $this->loadedTranslations = [];
            foreach ($value as $translation) {
                $this->loadedTranslations[$translation->locale][$translation->key] = $translation->value;
            }
        }

        return $this;
    }

    // -------------------------------------------------------------------------
    // Relationship
    // -------------------------------------------------------------------------

    public function translations(): \Illuminate\Database\Eloquent\Relations\MorphMany
    {
        return $this->morphMany(Translation::class, 'translatable');
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    public function isTranslatableAttribute(string $key): bool
    {
        return in_array($key, $this->getTranslatableAttributes(), true);
    }

    public function getTranslatableAttributes(): array
    {
        return $this->translatable ?? [];
    }

    // -------------------------------------------------------------------------
    // Internal state
    // -------------------------------------------------------------------------

    protected array $stagedTranslations = [];
    protected array $loadedTranslations = [];
}