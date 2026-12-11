<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * En-têtes de sécurité pour toutes les pages web.
 *
 * Content-Security-Policy : chaque réponse reçoit un nonce aléatoire. Seuls les scripts
 * inline qui le portent (directive Blade @nonce, ajoutée aussi par @vite) s'exécutent : un
 * script injecté dans une page (faille XSS) ou un attribut onclick="…" est bloqué par le
 * navigateur. 'unsafe-inline' reste pour les styles (attributs style="…" des vues).
 * Seules les origines listées peuvent charger du code ou recevoir des données, pas de plugins,
 * pas de <base> détourné, formulaires vers le site seulement, pas d'intégration dans un cadre
 * tiers. Google Analytics n'est appelé qu'après consentement.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        // Pas de CSP avec le serveur Vite de développement (autre origine, rechargement à chaud).
        $csp = ! Vite::isRunningHot();
        if ($csp) {
            Vite::useCspNonce();
        }

        $response = $next($request);

        $headers = [
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options'        => 'SAMEORIGIN',
            'Referrer-Policy'        => 'strict-origin-when-cross-origin',
            'Permissions-Policy'     => 'camera=(), microphone=(), geolocation=(), payment=()',
        ];

        // HSTS uniquement en HTTPS (sinon le navigateur l'ignore, et en local on n'en veut pas).
        if ($request->isSecure()) {
            $headers['Strict-Transport-Security'] = 'max-age=31536000; includeSubDomains';
        }

        if ($csp) {
            $headers['Content-Security-Policy'] = self::contentSecurityPolicy($request->isSecure(), Vite::cspNonce());
        }

        foreach ($headers as $name => $value) {
            if (! $response->headers->has($name)) {
                $response->headers->set($name, $value);
            }
        }

        return $response;
    }

    public static function contentSecurityPolicy(bool $secure = false, ?string $nonce = null): string
    {
        $nonce = $nonce ? " 'nonce-{$nonce}'" : '';

        $google = 'https://www.googletagmanager.com https://*.google-analytics.com https://*.analytics.google.com';

        return collect([
            "default-src 'self'",
            "script-src 'self'{$nonce} https://www.googletagmanager.com",
            "script-src-attr 'none'",
            "style-src 'self' 'unsafe-inline'",
            "img-src 'self' data: blob: {$google}",
            "font-src 'self' data:",
            "connect-src 'self' {$google}",
            "worker-src 'self' blob:",
            "frame-src 'none'",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'self'",
            $secure ? 'upgrade-insecure-requests' : null,
        ])->filter()->implode('; ');
    }
}
