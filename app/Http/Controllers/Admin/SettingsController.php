<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\GoogleAnalytics;
use App\Support\LeadNotifier;
use App\Support\Phone;
use App\Support\SiteSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class SettingsController extends Controller
{
    public function edit()
    {
        return view('admin.settings', [
            'measurementId'       => Setting::get('ga_measurement_id'),
            'envMeasurementId'    => config('services.google_analytics.id'),
            'propertyId'          => Setting::get('ga_property_id'),
            'serviceAccountEmail' => GoogleAnalytics::serviceAccountEmail(),
            'notifyEmails'        => Setting::get('notify_emails'),
            'defaultNotifyEmail'  => config('mail.admin_address'),
            'telegramHasToken'    => filled(Setting::getEncrypted('telegram_bot_token')),
            'telegramChatId'      => Setting::get('telegram_chat_id'),
            'site'                => SiteSettings::current(),
            'siteStored'          => SiteSettings::stored(),
        ]);
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'ga_measurement_id'   => ['nullable', 'string', 'regex:/^G-[A-Z0-9]{4,20}$/i'],
            'ga_property_id'      => ['nullable', 'string', 'regex:/^\d{5,15}$/'],
            'ga_credentials'      => ['nullable', 'string', 'max:20000'],
            'ga_credentials_file' => ['nullable', 'file', 'max:20'],
            'remove_credentials'  => ['nullable', 'boolean'],
            'notify_emails'       => ['nullable', 'string', 'max:1000', function ($attribute, $value, $fail) {
                $invalid = array_filter(self::emailList($value), fn ($e) => ! filter_var($e, FILTER_VALIDATE_EMAIL));
                if ($invalid) {
                    $fail('Adresse(s) invalide(s) : '.implode(', ', $invalid));
                }
            }],
            'telegram_bot_token'  => ['nullable', 'string', 'regex:/^\d{5,15}:[\w-]{30,}$/'],
            'telegram_chat_id'    => ['nullable', 'string', 'regex:/^(-?\d{3,20}|@\w{4,})$/'],
            'remove_telegram'     => ['nullable', 'boolean'],
        ], [
            'ga_measurement_id.regex'  => 'Format attendu : G-XXXXXXXXXX.',
            'ga_property_id.regex'     => 'L’ID de propriété est un nombre (ex. 123456789), différent de l’ID de mesure « G-… ».',
            'telegram_bot_token.regex' => 'Jeton invalide : copiez celui fourni par @BotFather (ex. 123456789:AAF…).',
            'telegram_chat_id.regex'   => 'Chat ID invalide : un nombre (ex. -1001234567890) ou @nom_du_canal.',
        ]);

        $emails = self::emailList($validated['notify_emails'] ?? null);

        $json = $request->hasFile('ga_credentials_file')
            ? $request->file('ga_credentials_file')->get()
            : ($validated['ga_credentials'] ?? null);

        if (filled($json)) {
            $credentials = json_decode($json, true);
            if (($credentials['type'] ?? null) !== 'service_account' || empty($credentials['client_email']) || empty($credentials['private_key'])) {
                throw ValidationException::withMessages([
                    'ga_credentials' => 'Clé invalide : collez le fichier JSON d’un compte de service Google (type « service_account »).',
                ]);
            }
            if (! openssl_pkey_get_private($credentials['private_key'])) {
                throw ValidationException::withMessages(['ga_credentials' => 'La clé privée contenue dans le JSON est illisible.']);
            }
        }

        Setting::set('ga_measurement_id', strtoupper(trim($validated['ga_measurement_id'] ?? '')));
        Setting::set('ga_property_id', trim($validated['ga_property_id'] ?? ''));
        if ($request->boolean('remove_credentials')) {
            Setting::set('ga_credentials', null);
        } elseif (filled($json)) {
            Setting::set('ga_credentials', json_encode(json_decode($json, true)), encrypt: true);
        }

        Setting::set('notify_emails', implode(', ', array_unique($emails)));
        if ($request->boolean('remove_telegram')) {
            Setting::set('telegram_bot_token', null);
            Setting::set('telegram_chat_id', null);
        } else {
            if (filled($validated['telegram_bot_token'] ?? null)) {
                Setting::set('telegram_bot_token', trim($validated['telegram_bot_token']), encrypt: true);
            }
            Setting::set('telegram_chat_id', trim($validated['telegram_chat_id'] ?? ''));
        }

        GoogleAnalytics::forget();

        return back()->with('status', 'Paramètres enregistrés.');
    }

    /** Coordonnées et identité du site (formulaire distinct du reste des paramètres). */
    public function updateSite(Request $request)
    {
        $social = ['nullable', 'url:https', 'max:255'];
        $site = $request->validate([
            'site'                => ['required', 'array'],
            'site.name'           => ['required', 'string', 'max:60'],
            'site.avocatique_url' => ['nullable', 'url:https', 'max:255'],
            'site.boutique_url'   => ['nullable', 'url:https', 'max:255'],
            'site.email'          => ['required', 'email', 'max:255'],
            'site.phone'          => ['nullable', 'string', 'max:30', 'regex:/^\+?[\d\s().-]{6,}$/'],
            'site.whatsapp'       => ['nullable', 'string', 'max:30', function ($attribute, $value, $fail) {
                if (! Phone::whatsapp($value)) {
                    $fail('Numéro WhatsApp invalide (ex. +212 6 00 00 00 00 ou 0600000000).');
                }
            }],
            'site.address'        => ['required', 'string', 'max:255'],
            'site.address_ar'     => ['nullable', 'string', 'max:255'],
            'site.city'           => ['required', 'string', 'max:80'],
            'site.since'          => ['required', 'integer', 'min:1900', 'max:'.now()->year],
            'site.linkedin'       => $social,
            'site.facebook'       => $social,
            'site.instagram'      => $social,
        ], [
            'site.*.required' => 'Ce champ est requis.',
            'site.phone.regex' => 'Téléphone invalide : chiffres, espaces et « + » uniquement.',
            'site.*.url'      => 'Adresse invalide : elle doit commencer par https://.',
        ])['site'];

        // WhatsApp enregistré au format wa.me (chiffres, indicatif pays inclus).
        $site['whatsapp'] = filled($site['whatsapp'] ?? null) ? Phone::whatsapp($site['whatsapp']) : null;
        SiteSettings::save($site);

        return redirect()->to(route('admin.settings.edit').'#coordonnees')->with('status', 'Coordonnées du site enregistrées.');
    }

    /** Destinataires saisis : séparés par virgules, points-virgules, espaces ou retours à la ligne. */
    private static function emailList(?string $value): array
    {
        return preg_split('/[\s,;]+/', (string) $value, -1, PREG_SPLIT_NO_EMPTY);
    }

    public function testAnalytics()
    {
        try {
            $users = GoogleAnalytics::testConnection();
        } catch (\Throwable $e) {
            return back()->withErrors(['ga_test' => $e->getMessage()]);
        }

        return back()->with('status', "Connexion à Google Analytics réussie : {$users} utilisateur(s) actif(s) sur 7 jours.");
    }

    public function testTelegram(Request $request)
    {
        try {
            LeadNotifier::telegram('✅ <b>'.e(config('site.name')).'</b> : les notifications du back office arrivent bien ici.');
        } catch (\Throwable $e) {
            return back()->withErrors(['telegram_test' => $e->getMessage()]);
        }

        return back()->with('status', 'Message de test envoyé sur Telegram.');
    }

    /** Récupère le chat ID de la dernière conversation avec le bot (après un message envoyé au bot). */
    public function detectTelegramChat()
    {
        $token = Setting::getEncrypted('telegram_bot_token');
        if (blank($token)) {
            return back()->withErrors(['telegram_test' => 'Enregistrez d’abord le jeton du bot.']);
        }

        try {
            $response = Http::timeout(8)->get("https://api.telegram.org/bot{$token}/getUpdates");
        } catch (\Throwable) {
            return back()->withErrors(['telegram_test' => 'Telegram injoignable, réessayez.']);
        }

        if (! $response->json('ok')) {
            return back()->withErrors(['telegram_test' => 'Telegram a refusé le jeton : '.($response->json('description') ?? 'erreur inconnue')]);
        }

        $chat = collect($response->json('result'))
            ->map(fn ($u) => $u['message']['chat'] ?? $u['channel_post']['chat'] ?? $u['my_chat_member']['chat'] ?? null)
            ->filter()
            ->last();

        if (! $chat) {
            return back()->withErrors(['telegram_test' => 'Aucune conversation trouvée : envoyez un message au bot (ou ajoutez-le au groupe et écrivez-y), puis recommencez.']);
        }

        Setting::set('telegram_chat_id', (string) $chat['id']);
        $name = $chat['title'] ?? trim(($chat['first_name'] ?? '').' '.($chat['last_name'] ?? '')) ?: $chat['id'];

        return back()->with('status', "Conversation détectée : « {$name} ». Cliquez sur « Envoyer un test » pour vérifier.");
    }
}
