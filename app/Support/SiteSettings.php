<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Coordonnées et identité du site, modifiables dans le back office (Paramètres).
 *
 * config/site.php (et le .env) donne les valeurs par défaut. Dès que la section
 * « Coordonnées du site » a été enregistrée une première fois, les réglages en base
 * remplacent config('site.*') : un champ vidé masque alors l'élément sur le site
 * (téléphone, WhatsApp, réseaux sociaux), comme une valeur vide dans le .env.
 * Tout le code continue de lire config('site.…') : rien d'autre ne change.
 */
class SiteSettings
{
    /** Champ => [libellé, aide]. Clé en base : « site_<champ> ». */
    public const FIELDS = [
        'name'       => 'Nom du site',
        'avocatique_url' => 'Site d’Avocatique X',
        'email'      => 'Email de contact',
        'phone'      => 'Téléphone',
        'whatsapp'   => 'WhatsApp',
        'address'    => 'Adresse',
        'address_ar' => 'Adresse en arabe',
        'city'       => 'Ville',
        'since'      => 'Année de création',
        'linkedin'   => 'LinkedIn',
        'facebook'   => 'Facebook',
        'instagram'  => 'Instagram',
    ];

    public const SOCIAL = ['linkedin', 'facebook', 'instagram'];

    private const SAVED_FLAG = 'site_settings_saved';

    /** La section a été enregistrée au moins une fois : la base fait foi. */
    public static function stored(): bool
    {
        return Setting::get(self::SAVED_FLAG) === '1';
    }

    /** Applique les réglages en base à config('site.*'). Appelé à chaque requête. */
    public static function apply(): void
    {
        if (! self::stored()) {
            return;
        }

        $get = fn (string $field) => Setting::get('site_'.$field);
        config([
            'site.name'       => $get('name') ?? config('site.name'),
            'site.avocatique_url' => $get('avocatique_url'),
            'site.email'      => $get('email') ?? config('site.email'),
            'site.phone'      => $get('phone'),
            'site.whatsapp'   => $get('whatsapp'),
            'site.address'    => $get('address') ?? '',
            'site.address_ar' => $get('address_ar'),
            'site.city'       => $get('city') ?? '',
            'site.since'      => (int) ($get('since') ?? config('site.since')),
            'site.social'     => array_filter(array_combine(self::SOCIAL, array_map($get, self::SOCIAL))),
        ]);
    }

    /** Valeurs actuelles (pour pré-remplir le formulaire). */
    public static function current(): array
    {
        return collect(self::FIELDS)->keys()->mapWithKeys(fn ($field) => [$field => match (true) {
            in_array($field, self::SOCIAL, true) => config('site.social.'.$field),
            $field === 'whatsapp'                => Phone::display(config('site.whatsapp')),
            default                              => config('site.'.$field),
        }])->all();
    }

    /** Enregistre la section entière (les champs vides effacent la valeur). */
    public static function save(array $values): void
    {
        foreach (array_keys(self::FIELDS) as $field) {
            Setting::set('site_'.$field, isset($values[$field]) ? trim((string) $values[$field]) : null);
        }
        Setting::set(self::SAVED_FLAG, '1');
        self::apply();
    }

    /** Domaine du site d'Avocatique X, pour le citer dans un texte (« avocatiquex.com »). */
    public static function avocatiqueHost(): ?string
    {
        $host = parse_url((string) config('site.avocatique_url'), PHP_URL_HOST);

        return $host ? preg_replace('/^www\./', '', $host) : null;
    }

    /** Adresse dans la langue de la page (repli : traduction de l'adresse française). */
    public static function address(): string
    {
        if (app()->getLocale() === 'ar' && filled(config('site.address_ar'))) {
            return config('site.address_ar');
        }

        return __((string) config('site.address'));
    }
}
