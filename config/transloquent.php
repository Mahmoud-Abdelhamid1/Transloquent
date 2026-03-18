<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Locale
    |--------------------------------------------------------------------------
    | Used as the first fallback when the requested locale has no translation.
    */
    'default_locale' => 'en',

    /*
    |--------------------------------------------------------------------------
    | Allowed Locales
    |--------------------------------------------------------------------------
    | Whitelist of accepted locales. Requests with unlisted locales will fall
    | back to default_locale. Empty array = allow all.
    */
    'allowed_locales' => [],

    /*
    |--------------------------------------------------------------------------
    | Locale Detection Header
    |--------------------------------------------------------------------------
    | The HTTP header used to detect the desired locale.
    */
    'locale_header' => 'Accept-Language',

    /*
    |--------------------------------------------------------------------------
    | Translations Table
    |--------------------------------------------------------------------------
    */
    'table' => 'translations',

    /*
    |--------------------------------------------------------------------------
    | Default Translation Mode
    |--------------------------------------------------------------------------
    | Controls what is returned for translatable fields when the
    | X-Translation-Mode header is absent.
    |
    | 'current' → returns the value for the active locale (e.g. "Chair")
    | 'all'     → returns all locales as an object (e.g. {"en":"Chair","ar":"كرسي"})
    */
    'default_mode' => 'current',

    /*
    |--------------------------------------------------------------------------
    | Translation Mode Header
    |--------------------------------------------------------------------------
    | The HTTP header used to request a specific translation mode per-request.
    */
    'mode_header' => 'X-Translation-Mode',

];
