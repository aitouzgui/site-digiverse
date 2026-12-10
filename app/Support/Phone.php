<?php

namespace App\Support;

/**
 * Normalisation des numéros saisis par les prospects (souvent au format marocain local).
 */
class Phone
{
    /** Numéro international sans « + » pour wa.me (ex. « 06 60 75 26 03 » → « 212660752603 »). */
    public static function whatsapp(?string $phone): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $phone);

        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);                    // 00212… → 212…
        } elseif (preg_match('/^0[5-7]\d{8}$/', $digits)) {
            $digits = '212'.substr($digits, 1);              // 06… / 07… / 05… (Maroc)
        }

        return strlen($digits) >= 8 ? $digits : null;
    }

    /** Numéro wa.me lisible (« 212661223344 » → « +212 6 61 22 33 44 »), pour réaffichage. */
    public static function display(?string $digits): ?string
    {
        if (blank($digits)) {
            return null;
        }
        if (preg_match('/^212(\d)(\d{2})(\d{2})(\d{2})(\d{2})$/', $digits, $m)) {
            return '+212 '.implode(' ', array_slice($m, 1));
        }

        // Autres pays : indicatif (1 à 3 chiffres, plan de numérotation UIT), puis le numéro
        // par paires, un chiffre isolé en tête s'il est impair (« 33612345678 » → « +33 6 12 34 56 78 »).
        $code = substr($digits, 0, self::countryCodeLength($digits));
        $rest = substr($digits, strlen($code));
        $groups = str_split(strrev($rest), 2);
        $groups = array_reverse(array_map('strrev', $groups));

        return trim('+'.$code.' '.implode(' ', $groups));
    }

    /** Longueur de l'indicatif international (E.164) d'un numéro sans « + ». */
    private static function countryCodeLength(string $digits): int
    {
        return match (true) {
            preg_match('/^[17]/', $digits) === 1                                    => 1,
            preg_match('/^(2[07]|3[0-469]|4[013-9]|5[1-8]|6[0-6]|8[1246]|9[0-58])/', $digits) === 1 => 2,
            default                                                                 => 3,
        };
    }

    /** Valeur pour un lien tel: (chiffres et « + » initial uniquement). */
    public static function tel(?string $phone): string
    {
        return preg_replace('/(?!^\+)[^\d]/', '', trim((string) $phone));
    }
}
