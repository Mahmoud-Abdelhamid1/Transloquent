<?php

namespace MahmoudAbdelhamid\Transloquent\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocaleMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $this->resolveLocale($request);
        app()->setLocale($locale);

        $response = $next($request);

        // Reflect the resolved locale back in response header
        $response->headers->set('Content-Language', $locale);

        return $response;
    }

    private function resolveLocale(Request $request): string
    {
        $allowedLocales = config('transloquent.allowed_locales', []);
        $defaultLocale  = config('transloquent.default_locale', 'en');
        $headerName     = config('transloquent.locale_header', 'Accept-Language');

        $raw = $request->header($headerName);

        if (empty($raw)) {
            return $defaultLocale;
        }

        // Accept-Language can be: "ar", "ar-EG", "en-US,en;q=0.9,ar;q=0.8"
        $locale = $this->parseAcceptLanguage($raw);

        // Validate against whitelist (if configured)
        if (!empty($allowedLocales) && !in_array($locale, $allowedLocales, true)) {
            return $defaultLocale;
        }

        return $locale;
    }

    /**
     * Parse Accept-Language header and return the highest-priority language tag.
     * Strips region: "en-US" → "en", "ar-EG" → "ar"
     */
    private function parseAcceptLanguage(string $header): string
    {
        // Split by comma, each part may have a quality value: "en-US;q=0.9"
        $parts = array_map('trim', explode(',', $header));

        $parsed = [];
        foreach ($parts as $part) {
            [$lang, $q] = array_pad(explode(';q=', $part), 2, '1');
            $parsed[trim($lang)] = (float) $q;
        }

        // Sort by quality descending
        arsort($parsed);

        // Take the highest-priority locale and normalize to base language
        $top = array_key_first($parsed);

        // "en-US" → "en", "ar-EG" → "ar", "ar" → "ar"
        return strtolower(explode('-', $top)[0]);
    }
}
