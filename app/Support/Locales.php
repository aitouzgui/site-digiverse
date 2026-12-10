<?php

namespace App\Support;

use Illuminate\Routing\Exceptions\UrlGenerationException;
use Illuminate\Support\Facades\Route;

/**
 * Langues du site. Le français est servi à la racine (/), l'arabe sous /ar.
 * Les routes arabes portent le même nom que les françaises, préfixé par « ar. ».
 */
class Locales
{
    public const DEFAULT = 'fr';

    /** code => [préfixe d'URL, libellé natif, direction, locale Open Graph] */
    public const SUPPORTED = [
        'fr' => ['prefix' => '',   'label' => 'Français', 'dir' => 'ltr', 'og' => 'fr_FR'],
        'ar' => ['prefix' => 'ar', 'label' => 'العربية',  'dir' => 'rtl', 'og' => 'ar_MA'],
    ];

    /** Langue déduite du préfixe d'URL (/ar/…) : pour les pages rendues hors route, comme les erreurs. */
    public static function fromUrl(): string
    {
        foreach (self::SUPPORTED as $code => $data) {
            if ($data['prefix'] !== '' && request()->segment(1) === $data['prefix']) {
                return $code;
            }
        }

        return self::DEFAULT;
    }

    public static function isSupported(?string $locale): bool
    {
        return $locale !== null && isset(self::SUPPORTED[$locale]);
    }

    public static function current(): string
    {
        return app()->getLocale();
    }

    public static function dir(?string $locale = null): string
    {
        return self::SUPPORTED[$locale ?? self::current()]['dir'] ?? 'ltr';
    }

    public static function isRtl(): bool
    {
        return self::dir() === 'rtl';
    }

    /** Nom de route dans la langue donnée (ex. « home » → « ar.home »). */
    public static function routeName(string $name, ?string $locale = null): string
    {
        $prefix = self::SUPPORTED[$locale ?? self::current()]['prefix'] ?? '';

        return $prefix === '' ? $name : "{$prefix}.{$name}";
    }

    /** route() dans la langue courante (ou celle demandée). */
    public static function route(string $name, array $parameters = [], ?string $locale = null): string
    {
        return route(self::routeName($name, $locale), $parameters);
    }

    /** URL de la page courante dans une autre langue (accueil à défaut). */
    public static function switchUrl(string $locale): string
    {
        $current = Route::currentRouteName() ?? 'home';
        foreach (self::SUPPORTED as $data) {
            if ($data['prefix'] !== '' && str_starts_with($current, $data['prefix'].'.')) {
                $current = substr($current, strlen($data['prefix']) + 1);
            }
        }
        $target = self::routeName($current, $locale);
        if (! Route::has($target)) {
            return self::route('home', [], $locale);
        }

        // Mêmes paramètres que la page courante ; à défaut (paramètre manquant), l'accueil.
        try {
            return route($target, Route::current()?->parameters() ?? []);
        } catch (UrlGenerationException) {
            return self::route('home', [], $locale);
        }
    }

    /** Vue localisée si elle existe (ex. legal.cgu → legal.ar.cgu). */
    public static function view(string $view): string
    {
        $locale = self::current();
        if ($locale === self::DEFAULT) {
            return $view;
        }
        $pos = strrpos($view, '.');
        $localized = $pos === false ? "{$locale}.{$view}" : substr($view, 0, $pos).".{$locale}".substr($view, $pos);

        return view()->exists($localized) ? $localized : $view;
    }
}
