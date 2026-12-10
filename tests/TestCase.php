<?php

namespace Tests;

use App\Support\Locales;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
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
