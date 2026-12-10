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
    }
}
