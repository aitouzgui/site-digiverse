<?php

namespace App\Http\Middleware;

use App\Support\Locales;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Fixe la langue de la requête : d'après le préfixe d'URL (/fr/...) pour les pages,
 * d'après le champ caché « locale » pour les formulaires (POST /contact, /demo-request).
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = Locales::fromUrl();

        // Formulaires publics : langue du champ caché. Pas dans le back office, où « locale »
        // est la langue d'un article et où les messages restent en français.
        if (! $request->isMethod('GET') && $request->segment(1) !== 'admin' && Locales::isSupported($request->input('locale'))) {
            $locale = $request->input('locale');
        }

        app()->setLocale($locale);

        return $next($request);
    }
}
