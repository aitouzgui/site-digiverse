<?php

namespace App\Support;

use App\Models\PastPresident;
use App\Models\Setting;
use Illuminate\Support\Facades\Storage;

/**
 * Réglages de la présentation des anciens Bâtonniers (« Mémoire du Barreau »),
 * repris de digiveille-vote : textes d'ouverture et de clôture, durée de chaque
 * portrait, mise en scène, numéro d'ordre, bande-son facultative.
 *
 * Les textes sont bilingues ; un texte vide retombe sur le texte par défaut,
 * traduit (version arabe dans lang/ar.json).
 */
final class HeritageShow
{
    public const INTRO_TITLE_FR = 'heritage.intro_title_fr';
    public const INTRO_TITLE_AR = 'heritage.intro_title_ar';
    public const INTRO_TEXT_FR = 'heritage.intro_text_fr';
    public const INTRO_TEXT_AR = 'heritage.intro_text_ar';
    public const OUTRO_TEXT_FR = 'heritage.outro_text_fr';
    public const OUTRO_TEXT_AR = 'heritage.outro_text_ar';
    public const SECONDS = 'heritage.seconds';
    public const STYLE = 'heritage.style';
    public const SHOW_NUMBER = 'heritage.show_number';
    public const SOUNDTRACK = 'heritage.soundtrack';

    public const SOUNDTRACK_DIRECTORY = 'heritage/sound';

    public const SECONDS_DEFAULT = 10;
    public const SECONDS_MIN = 5;
    public const SECONDS_MAX = 60;

    /** Mise en scène de chaque portrait. */
    public const STYLES = [
        'frame'     => 'Cadre doré en volume',
        'doors'     => 'Double porte qui s’ouvre sur le portrait',
        'alternate' => 'L’un puis l’autre, en alternance',
    ];

    /** Textes par défaut, clés de traduction (lang/ar.json). */
    public const DEFAULTS = [
        'intro_title' => 'Mémoire du Barreau',
        'intro_text'  => 'Des générations d\'avocats au service de la justice, du droit et des libertés.',
        'outro_text'  => 'Une même robe, une même mission : l\'héritage se transmet de Bâtonnier en Bâtonnier.',
    ];

    /** Texte par défaut dans la langue demandée. */
    public static function defaultText(string $which, string $locale): string
    {
        return __(self::DEFAULTS[$which], [], $locale);
    }

    public static function introTitle(string $locale): string
    {
        return self::text($locale, self::INTRO_TITLE_FR, self::INTRO_TITLE_AR, 'intro_title');
    }

    public static function introText(string $locale): string
    {
        return self::text($locale, self::INTRO_TEXT_FR, self::INTRO_TEXT_AR, 'intro_text');
    }

    public static function outroText(string $locale): string
    {
        return self::text($locale, self::OUTRO_TEXT_FR, self::OUTRO_TEXT_AR, 'outro_text');
    }

    public static function seconds(): int
    {
        return self::clampSeconds((int) Setting::get(self::SECONDS, self::SECONDS_DEFAULT));
    }

    public static function clampSeconds(int $seconds): int
    {
        return max(self::SECONDS_MIN, min(self::SECONDS_MAX, $seconds ?: self::SECONDS_DEFAULT));
    }

    public static function style(): string
    {
        $style = (string) Setting::get(self::STYLE, 'frame');

        return array_key_exists($style, self::STYLES) ? $style : 'frame';
    }

    /** Ce portrait (rang 0…n dans la présentation) s'ouvre-t-il par la double porte ? */
    public static function opensWithDoors(string $style, int $index): bool
    {
        return $style === 'doors' || ($style === 'alternate' && $index % 2 === 1);
    }

    public static function showNumber(): bool
    {
        return (bool) Setting::get(self::SHOW_NUMBER, false);
    }

    public static function soundtrackPath(): ?string
    {
        $path = trim((string) Setting::get(self::SOUNDTRACK));

        return ($path !== '' && Storage::disk('public')->exists($path)) ? $path : null;
    }

    public static function soundtrackUrl(): ?string
    {
        $path = self::soundtrackPath();

        return $path === null ? null : asset('storage/'.$path);
    }

    /**
     * Fiches publiées (dans la présentation), dans l'ordre de la galerie.
     *
     * @return \Illuminate\Support\Collection<int, PastPresident>
     */
    public static function presidents(): \Illuminate\Support\Collection
    {
        return PastPresident::where('is_active', true)->ordered()->get();
    }

    /** La page publique « Mémoire du Barreau » a-t-elle quelque chose à montrer ? */
    public static function isPublic(): bool
    {
        // rescue : comme le lien du blog, une base indisponible ne doit pas casser le menu.
        return once(fn () => rescue(fn () => PastPresident::where('is_active', true)->exists(), false, false));
    }

    private static function text(string $locale, string $frenchKey, string $arabicKey, string $default): string
    {
        $own = trim((string) Setting::get($locale === 'ar' ? $arabicKey : $frenchKey));

        return $own !== '' ? $own : self::defaultText($default, $locale);
    }
}
