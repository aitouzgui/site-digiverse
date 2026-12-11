<?php

namespace Tests;

use App\Support\Locales;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Mot de passe déjà confirmé (middleware password.confirm) : pour les tests qui visent
     * les écrans Administrateurs et Paramètres, pas l'écran de confirmation lui-même.
     */
    protected function withConfirmedPassword(): static
    {
        return $this->withSession(['auth.password_confirmed_at' => time()]);
    }

    /** Jeton anti-spam d'un formulaire public affiché il y a une minute (voir App\Support\FormGuard). */
    protected function formToken(): array
    {
        return [\App\Support\FormGuard::FIELD => \App\Support\FormGuard::token(time() - 60)];
    }

    /** Langues actives du site (voir App\Support\Locales). */
    protected function locales(): array
    {
        return array_keys(Locales::SUPPORTED);
    }

    /** Les tests propres à la version arabe ne tournent que si elle est activée. */
    protected function requiresArabic(): void
    {
        if (! Locales::isSupported('ar')) {
            $this->markTestSkipped('Version arabe désactivée (App\Support\Locales::SUPPORTED).');
        }
    }
}
