<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocaleMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        // Check for locale in header (X-Locale or Accept-Language)
        $locale = $request->header('X-Locale');
        
        if (!$locale) {
            // Try to extract from Accept-Language header
            $acceptLanguage = $request->header('Accept-Language');
            if ($acceptLanguage) {
                // Parse Accept-Language header (e.g., "ar-SA,ar;q=0.9,en;q=0.8")
                $locales = explode(',', $acceptLanguage);
                $primaryLocale = trim(explode(';', $locales[0])[0]);
                
                // Map language codes to our supported locales
                if (str_starts_with($primaryLocale, 'ar')) {
                    $locale = 'ar';
                } elseif (str_starts_with($primaryLocale, 'en')) {
                    $locale = 'en';
                }
            }
        }

        // Default to English if no valid locale found
        $locale = $locale && in_array($locale, ['en', 'ar']) ? $locale : 'en';
        
        app()->setLocale($locale);

        return $next($request);
    }
}



