<?php

namespace MahmoudAbdelhamid\Transloquent\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Validates translatable field input.
 *
 * Expects the field value to be an associative array keyed by locale:
 *   ['en' => 'Chair', 'ar' => 'كرسي']
 *
 * Enforces:
 *  - Value must be an array (not a plain string)
 *  - At least one locale must be provided
 *  - The default locale (en by default) must always be present
 *  - Each locale value must be a non-empty string
 *  - If allowed_locales is configured, rejects unknown locales
 *
 * Usage:
 *   'name'        => ['required', new TranslatableRule()],
 *   'description' => ['required', new TranslatableRule(nullable: true)],
 */
class TranslatableRule implements ValidationRule
{
    public function __construct(
        protected bool   $nullable        = false,
        protected ?string $requiredLocale = null,   // defaults to config default_locale
        protected ?int   $min             = null,
        protected ?int   $max             = null,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        // Allow null only if explicitly opted in
        if (is_null($value)) {
            if ($this->nullable) {
                return;
            }
            $fail("The :attribute field is required.")->translate();
            return;
        }

        // Must be an array, not a raw string
        if (! is_array($value)) {
            $fail("The :attribute must be an object with locale keys (e.g. {\"en\": \"...\"})")->translate();
            return;
        }

        // At least one locale must be present
        if (empty($value)) {
            $fail("The :attribute must contain at least one locale.")->translate();
            return;
        }

        $allowedLocales  = config('transloquent.allowed_locales', []);
        $requiredLocale  = $this->requiredLocale ?? config('transloquent.default_locale', 'en');

        // Default locale must always be present
        if (! array_key_exists($requiredLocale, $value)) {
            $fail("The :attribute must include the \"{$requiredLocale}\" locale.")->translate();
            return;
        }

        foreach ($value as $locale => $text) {
            $localeLabel = "{$attribute}.{$locale}";

            // Reject unknown locales if whitelist is configured
            if (! empty($allowedLocales) && ! in_array($locale, $allowedLocales, true)) {
                $fail("The locale \"{$locale}\" is not supported in :attribute.")->translate();
                return;
            }

            // Each translation must be a string
            if (! is_string($text)) {
                $fail("The value for locale \"{$locale}\" in :attribute must be a string.")->translate();
                return;
            }

            // Non-nullable locales must have a non-empty value
            if (! $this->nullable && trim($text) === '') {
                $fail("The value for locale \"{$locale}\" in :attribute cannot be empty.")->translate();
                return;
            }

            // Min length check
            if ($this->min !== null && mb_strlen($text) < $this->min) {
                $fail("The value for locale \"{$locale}\" in :attribute must be at least {$this->min} characters.")->translate();
                return;
            }

            // Max length check
            if ($this->max !== null && mb_strlen($text) > $this->max) {
                $fail("The value for locale \"{$locale}\" in :attribute must not exceed {$this->max} characters.")->translate();
                return;
            }
        }
    }
}
