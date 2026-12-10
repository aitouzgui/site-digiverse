<?php

namespace App\Http\Middleware;

use App\Support\Locales;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Fixe la langue de la requête : d'après le préfixe d'URL (/ar/...) pour les pages,
 * d'après le champ caché « locale » pour les formulaires (POST /contact, /demo-request).
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = Locales::fromUrl();

        if (! $request->isMethod('GET') && Locales::isSupported($request->input('locale'))) {
            $locale = $request->input('locale');
        }

        app()->setLocale($locale);

        return $next($request);
    }
}
