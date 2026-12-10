<?php

namespace App\Http\Middleware;

use App\Support\SiteSettings;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Coordonnées du site saisies dans le back office → config('site.*'), avant le rendu des pages. */
class ApplySiteSettings
{
    public function handle(Request $request, Closure $next): Response
    {
        rescue(fn () => SiteSettings::apply(), report: false);

        return $next($request);
    }
}
