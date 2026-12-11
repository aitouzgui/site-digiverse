<?php

namespace App\Providers;

use App\Models\Setting;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Réglages du back office : lus une fois par requête (ou par tâche de file d'attente).
        $this->app->scoped(Setting::MEMO, fn () => Setting::loadAll());
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Coordonnées saisies dans le back office, appliquées dès le démarrage : pages d'erreur
        // (404 d'une adresse inconnue, qui ne passe par aucun middleware de route), commandes
        // et emails compris. Le middleware ApplySiteSettings les réapplique à chaque requête
        // (utile quand l'application sert plusieurs requêtes, comme dans les tests).
        rescue(fn () => \App\Support\SiteSettings::apply(), report: false);

        // Formulaires publics (démo, contact) : 5 envois par minute et 20 par jour pour une même IP.
        \Illuminate\Support\Facades\RateLimiter::for('public-forms', fn (\Illuminate\Http\Request $request) => [
            \Illuminate\Cache\RateLimiting\Limit::perMinute(5)->by('minute:'.$request->ip()),
            \Illuminate\Cache\RateLimiting\Limit::perDay(20)->by('day:'.$request->ip()),
        ]);

        // <script @nonce> : nonce CSP de la requête (voir SecurityHeaders), sans lequel le
        // navigateur refuse d'exécuter un script inline.
        \Illuminate\Support\Facades\Blade::directive('nonce', fn () => '<?php if ($__cspNonce = \Illuminate\Support\Facades\Vite::cspNonce()) echo \'nonce="\'.e($__cspNonce).\'"\'; ?>');

        // Résultats du scrutin : saisie, import, publication et attribution de ce droit
        // réservés aux administrateurs désignés ; les autres les consultent en lecture seule.
        // La double authentification est exigée : un mot de passe seul ne suffit pas pour
        // modifier ou publier les résultats d'une élection.
        \Illuminate\Support\Facades\Gate::define('manage-results', fn (\App\Models\User $user) => $user->is_admin && $user->can_manage_results && $user->hasTwoFactor());

        // Comptes du back office : seuls les administrateurs désignés créent, suppriment et
        // désignent les autres ; les autres voient la liste en lecture seule.
        \Illuminate\Support\Facades\Gate::define('manage-users', fn (\App\Models\User $user) => $user->is_admin && $user->can_manage_users);
    }
}
