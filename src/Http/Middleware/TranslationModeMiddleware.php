<?php

namespace MahmoudAbdelhamid\Transloquent\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TranslationModeMiddleware
{
    const MODE_CURRENT = 'current';
    const MODE_ALL     = 'all';
    const VALID_MODES  = [self::MODE_CURRENT, self::MODE_ALL];

    public function handle(Request $request, Closure $next): Response
    {
        $mode = $this->resolveMode($request);

        // Store on request so Resources can read it without a facade or singleton
        $request->attributes->set('translation_mode', $mode);

        return $next($request);
    }

    private function resolveMode(Request $request): string
    {
        $headerName   = config('transloquent.mode_header', 'X-Translation-Mode');
        $defaultMode  = config('transloquent.default_mode', self::MODE_CURRENT);
        $headerValue  = strtolower((string) $request->header($headerName, ''));

        if (in_array($headerValue, self::VALID_MODES, true)) {
            return $headerValue;
        }

        // Fall back to config default, guarding against bad config values
        return in_array($defaultMode, self::VALID_MODES, true)
            ? $defaultMode
            : self::MODE_CURRENT;
    }

    /**
     * Convenience static accessor for use inside API Resources.
     */
    public static function modeFromRequest(?Request $request = null): string
    {
        $request ??= app('request');
        return $request->attributes->get('translation_mode', self::MODE_CURRENT);
    }
}
