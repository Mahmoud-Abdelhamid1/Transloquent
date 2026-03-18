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
    // Boot
    // -------------------------------------------------------------------------

    public static function bootHasTranslations(): void
    {
        // Intercept fill() on creating/updating to extract translatable arrays
        static::creating(function ($model) {
            $model->extractTranslatableFromAttributes();
        });

        static::updating(function ($model) {
            $model->extractTranslatableFromAttributes();
        });

        // After the model is saved (has a PK), persist staged translations
        static::saved(function ($model) {
            $model->persistStagedTranslations();
        });

        // Clean up all translations when the model is deleted
        static::deleted(function ($model) {
            Translation::query()
                ->where('translatable_type', $model->getMorphClass())
                ->where('translatable_id', $model->getKey())
                ->delete();
        });
    }

    // -------------------------------------------------------------------------
    // Auto-extraction — called on creating/updating
    // -------------------------------------------------------------------------

    /**
     * Scan $this->attributes for any translatable key whose value is an array.
     * Strip it from attributes (so it doesn't hit the DB column) and stage it.
     *
     * Supports two input shapes:
     *
     * Shape A — locale-keyed array (standard translatable input):
     *   ['name' => ['en' => 'Chair', 'ar' => 'كرسي']]
     *
     * Shape B — plain string (non-translated assignment):
     *   ['name' => 'Chair'] → stripped from attributes if no real DB column exists
     */
    protected function extractTranslatableFromAttributes(): void
    {
        foreach ($this->getTranslatableAttributes() as $field) {
            if (! array_key_exists($field, $this->attributes)) {
                continue;
            }

            $value = $this->attributes[$field];

            if (is_array($value)) {
                // Locale-keyed array — stage and remove from DB attributes
                $this->stageFromLocaleArray($field, $value);
                unset($this->attributes[$field]);
            } else {
                // Plain string — remove from attributes only if no real DB column
                if (! $this->isRealColumn($field)) {
                    unset($this->attributes[$field]);
                }
            }
        }
    }

    /**
     * Stage translations from a locale-keyed array.
     * ['en' => 'Chair', 'ar' => 'كرسي'] → staged per locale per key
     */
    protected function stageFromLocaleArray(string $field, array $localeValues): void
    {
        foreach ($localeValues as $locale => $value) {
            $this->stagedTranslations[$locale][$field] = (string) $value;
        }
    }

    /**
     * Determine if a key is a real DB column (not purely a translatable field).
     * Override for strict schema-based checking if needed.
     */
    protected function isRealColumn(string $key): bool
    {
        return in_array($key, $this->getFillable(), true)
            && ! in_array($key, $this->getTranslatableAttributes(), true);
    }

    // -------------------------------------------------------------------------
    // Attribute interception — reading
    // -------------------------------------------------------------------------

    /**
     * Intercept getAttribute to transparently return translated value.
     */
    public function getAttribute($key): mixed
    {
        if ($this->isTranslatableAttribute($key) && $this->exists) {
            return $this->getTranslation($key);
        }

        return parent::getAttribute($key);
    }

    /**
     * Get translation for a key in the active locale, with fallback chain.
     * Chain: requested locale → default locale → first available → null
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
    // Manual writing API (still available when needed)
    // -------------------------------------------------------------------------

    /** Stage a single translation. */
    public function setTranslation(string $key, string $locale, string $value): static
    {
        $this->stagedTranslations[$locale][$key] = $value;
        return $this;
    }

    /** Stage multiple keys for one locale. */
    public function setTranslationsForLocale(string $locale, array $translations): static
    {
        foreach ($translations as $key => $value) {
            $this->stagedTranslations[$locale][$key] = $value;
        }
        return $this;
    }

    /** Stage translations for multiple locales at once. */
    public function setTranslationsArray(array $translationsByLocale): static
    {
        foreach ($translationsByLocale as $locale => $keys) {
            $this->setTranslationsForLocale($locale, $keys);
        }
        return $this;
    }

    /**
     * Persist all staged translations. Called automatically after every save().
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

    /**
     * Scope: eager load translations to avoid N+1.
     * Product::withTranslations()->get()      // all locales
     * Product::withTranslations('ar')->get()  // ar + fallback locale only
     */
    public function scopeWithTranslations($query, ?string $locale = null): void
    {
        $query->with(['translations' => function ($q) use ($locale) {
            if ($locale) {
                $defaultLocale = config('transloquent.default_locale', 'en');
                $q->whereIn('locale', array_unique([$locale, $defaultLocale]));
            }
        }]);
    }

    /**
     * Cache eager-loaded translations on the model after relation hydration.
     */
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
