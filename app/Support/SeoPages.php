<?php

namespace App\Support;

/**
 * Pages produit / solution (une par produit Digiverse, pensées pour le référencement).
 * Le contenu est dans lang/{locale}/pages.php (même structure dans chaque langue),
 * rendu par resources/views/pages/show.blade.php. L'accueil (section « Produits »)
 * et le pied de page lisent la même liste : ajouter un produit ici suffit à le publier partout.
 */
class SeoPages
{
    /**
     * clé => slug d'URL (identique dans toutes les langues), icône (partials.icon),
     * secteur (clé de la section « Secteurs » de l'accueil), mis en avant sur l'accueil.
     */
    public const PAGES = [
        'avocatique-x' => ['slug' => 'avocatique-x-logiciel-cabinet-avocat', 'icon' => 'scale',    'sector' => 'legal',        'featured' => true],
        'vote'         => ['slug' => 'vote-electronique',                   'icon' => 'vote',     'sector' => 'institutions', 'featured' => true],
        'hotel-os'     => ['slug' => 'hotel-os-logiciel-hotelier',          'icon' => 'hotel',    'sector' => 'hotel',        'featured' => true],
        'ia'           => ['slug' => 'intelligence-artificielle',           'icon' => 'cpu',      'sector' => 'business',     'featured' => true],
        'sur-mesure'   => ['slug' => 'applications-sur-mesure',             'icon' => 'layers',   'sector' => 'business',     'featured' => true],
        'avocatique-web' => ['slug' => 'avocatique-web-site-avocat',        'icon' => 'globe',    'sector' => 'legal',        'featured' => false],
        'digiveille'   => ['slug' => 'digiveille-veille-judiciaire',        'icon' => 'radar',    'sector' => 'legal',        'featured' => false],
        'rad'          => ['slug' => 'solutions-rad-audiences-delais',      'icon' => 'calendar', 'sector' => 'legal',        'featured' => false],
        'boutique'     => ['slug' => 'boutique-papeterie-avocats',          'icon' => 'bag',      'sector' => 'legal',        'featured' => false],
    ];

    public static function exists(string $key): bool
    {
        return isset(self::PAGES[$key]);
    }

    /** Contenu traduit de la page (tableau lang/{locale}/pages.php). */
    public static function content(string $key, ?string $locale = null): array
    {
        $content = trans("pages.{$key}", [], $locale);

        return is_array($content) ? $content : [];
    }

    /** URL de la page dans la langue courante (ou demandée). */
    public static function url(string $key, ?string $locale = null): string
    {
        return Locales::route("pages.{$key}", [], $locale);
    }

    /** Clés des produits mis en avant sur l'accueil (ou des autres). */
    public static function featured(bool $featured = true): array
    {
        return array_keys(array_filter(self::PAGES, fn ($p) => $p['featured'] === $featured));
    }

    /** Produits d'un secteur, pour la section « Secteurs ». */
    public static function forSector(string $sector): array
    {
        return array_keys(array_filter(self::PAGES, fn ($p) => $p['sector'] === $sector));
    }

    /** Autres pages, pour le maillage interne (« À découvrir aussi ») : même secteur d'abord. */
    public static function related(string $key, int $limit = 3): array
    {
        $keys = array_keys(self::PAGES);
        $index = array_search($key, $keys, true);
        $rotation = [...array_slice($keys, $index + 1), ...array_slice($keys, 0, $index)];
        $sector = self::PAGES[$key]['sector'];
        usort($rotation, fn ($a, $b) => (self::PAGES[$b]['sector'] === $sector) <=> (self::PAGES[$a]['sector'] === $sector));

        return array_slice($rotation, 0, $limit);
    }
}
