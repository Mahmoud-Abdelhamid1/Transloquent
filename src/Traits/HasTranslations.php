<?php

namespace MahmoudAbdelhamid\Transloquent\Traits;

use MahmoudAbdelhamid\Transloquent\Models\Translation;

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
    // fill() override — the single reliable entry point
    // -------------------------------------------------------------------------

    /**
     * Override fill() to extract translatable fields BEFORE Eloquent
     * processes the attributes array. This sidesteps every issue with
     * $fillable guards, setAttribute timing, and property initialization:
     *
     * 1. Pull out any key that is in $translatable and whose value is an array
     * 2. Stage those translations
     * 3. Pass the remaining attributes to parent::fill() as normal
     *
     * This means translatable fields do NOT need to be in $fillable.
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

    /**
     * Stage a locale-keyed array for one field.
     * ['en' => 'Chair', 'ar' => 'كرسي'] → stagedTranslations['en']['name'] = 'Chair'
     */
    protected function stageFromLocaleArray(string $field, array $localeValues): void
    {
        foreach ($localeValues as $locale => $value) {
            $this->stagedTranslations[$locale][$field] = (string) $value;
        }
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
        $locale = $locale ?? app()->getLocale();

        if (! empty($this->loadedTranslations)) {
            $defaultLocale = config('transloquent.default_locale', 'en');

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

    /**
     * Flush staged translations to the DB.
     * Called automatically by the saved event.
     */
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
            }
        }

        $this->stagedTranslations = [];
    }

    // -------------------------------------------------------------------------
    // Eager loading
    // -------------------------------------------------------------------------

    public function scopeWithTranslations($query, ?string $locale = null): void
    {
        $query->with(['translations' => function ($q) use ($locale) {
            if ($locale) {
                $defaultLocale = config('transloquent.default_locale', 'en');
                $q->whereIn('locale', array_unique([$locale, $defaultLocale]));
            }
        }]);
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