<?php

namespace App\Support;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;

/**
 * Anti-spam des formulaires publics (démo, contact), sans service externe ni captcha :
 *
 *  - champ piège « website » : invisible pour un humain, rempli par les robots ;
 *  - jeton « _started » : heure d'affichage du formulaire, chiffrée. Un envoi sans jeton
 *    valide (robot qui poste directement) ou moins de MIN_SECONDS après l'affichage est écarté ;
 *  - doublon : le même email avec le même message dans les DUPLICATE_TTL secondes n'est
 *    enregistré qu'une fois (double clic, robot qui rejoue l'envoi).
 *
 * Un envoi écarté reçoit la même réponse qu'un envoi accepté : le robot n'apprend rien.
 * Les limites par IP (par minute et par jour) sont dans le limiteur « public-forms ».
 */
final class FormGuard
{
    public const FIELD = '_started';

    /** Un humain met plus de 3 secondes à remplir nom, email et message. */
    public const MIN_SECONDS = 3;

    public const DUPLICATE_TTL = 600;

    /** Jeton à placer dans le formulaire (champ caché FIELD). */
    public static function token(?int $at = null): string
    {
        return Crypt::encryptString((string) ($at ?? time()));
    }

    /** Envoi à écarter sans le dire : piège rempli, jeton absent ou invalide, envoi trop rapide. */
    public static function isSpam(Request $request): bool
    {
        if ($request->filled('website')) {
            return true;
        }

        try {
            $started = (int) Crypt::decryptString((string) $request->input(self::FIELD));
        } catch (DecryptException) {
            return true;
        }

        return time() - $started < self::MIN_SECONDS;
    }

    /** Même email et même message déjà reçus récemment ? (Marque l'envoi comme reçu sinon.) */
    public static function isDuplicate(string $form, string $email, string $message): bool
    {
        $key = 'form-dup:'.$form.':'.hash('sha256', mb_strtolower(trim($email))."\n".trim($message));

        return ! Cache::add($key, true, self::DUPLICATE_TTL);
    }
}
