<?php

namespace App\Support;

use App\Mail\ContactReceived;
use App\Mail\DemoRequestReceived;
use App\Models\ContactMessage;
use App\Models\DemoRequest;
use App\Models\Setting;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use RuntimeException;

/**
 * Prévient l'équipe à chaque nouveau lead : email (destinataires réglables dans le
 * back office) et Telegram (bot). Un canal en échec est journalisé sans bloquer
 * le visiteur ni les autres canaux.
 */
class LeadNotifier
{
    /**
     * Au-delà de ce nombre de leads par heure (tous visiteurs confondus), plus de notification :
     * une vague de spam ne noie pas les boîtes mail ni Telegram. Les leads restent en base,
     * consultables dans le back office ; le dépassement est journalisé une fois.
     */
    public const MAX_PER_HOUR = 30;

    /** Notification autorisée ? (Compte le lead dans la limite horaire.) */
    private static function withinHourlyLimit(array $context): bool
    {
        $key = 'lead-notifications';
        if (RateLimiter::tooManyAttempts($key, self::MAX_PER_HOUR)) {
            if (RateLimiter::attempts($key) === self::MAX_PER_HOUR) {
                Log::warning('Notifications de leads suspendues pour l’heure : trop de demandes reçues (spam probable).', $context);
            }
            RateLimiter::hit($key, 3600);

            return false;
        }
        RateLimiter::hit($key, 3600);

        return true;
    }

    /** Destinataires email : réglage du back office, sinon MAIL_ADMIN_ADDRESS. */
    public static function emailRecipients(): array
    {
        $configured = Setting::get('notify_emails');
        $list = $configured !== null ? preg_split('/[\s,;]+/', $configured, -1, PREG_SPLIT_NO_EMPTY) : [config('mail.admin_address')];

        return array_values(array_filter($list, fn ($email) => filter_var($email, FILTER_VALIDATE_EMAIL)));
    }

    public static function telegramConfigured(): bool
    {
        return filled(Setting::getEncrypted('telegram_bot_token')) && filled(Setting::get('telegram_chat_id'));
    }

    public static function demoRequest(DemoRequest $demo): void
    {
        if (! self::withinHourlyLimit(['demo_request_id' => $demo->id])) {
            return;
        }
        self::email(new DemoRequestReceived($demo), ['demo_request_id' => $demo->id]);

        self::telegramSafely(implode("\n", array_filter([
            '🚀 <b>Nouvelle demande de démo</b>',
            '<b>'.e($demo->company).'</b> — '.e($demo->name),
            '✉️ '.e($demo->email),
            $demo->phone ? '📞 '.e($demo->phone) : null,
            $demo->product ? '🧩 Produit : '.e($demo->productLabel()) : null,
            $demo->message ? "\n<i>".e(mb_strimwidth($demo->message, 0, 300, '…')).'</i>' : null,
            "\n".'<a href="'.e(route('admin.demo-requests.show', $demo)).'">Ouvrir dans le back office</a>',
        ])), ['demo_request_id' => $demo->id]);
    }

    public static function contactMessage(ContactMessage $message): void
    {
        if (! self::withinHourlyLimit(['contact_message_id' => $message->id])) {
            return;
        }
        self::email(new ContactReceived(
            senderName: $message->name,
            senderEmail: $message->email,
            senderPhone: $message->phone,
            messageSubject: $message->subject,
            messageBody: $message->message,
        ), ['contact_message_id' => $message->id]);

        self::telegramSafely(implode("\n", array_filter([
            '✉️ <b>Nouveau message de contact</b>',
            '<b>'.e($message->subject).'</b>',
            e($message->name).' — '.e($message->email),
            $message->phone ? '📞 '.e($message->phone) : null,
            "\n<i>".e(mb_strimwidth($message->message, 0, 300, '…')).'</i>',
            "\n".'<a href="'.e(route('admin.contact-messages.show', $message)).'">Ouvrir dans le back office</a>',
        ])), ['contact_message_id' => $message->id]);
    }

    /** Envoie un message Telegram ; lève une RuntimeException explicite en cas d'échec. */
    public static function telegram(string $html, ?string $token = null, ?string $chatId = null): void
    {
        $token ??= Setting::getEncrypted('telegram_bot_token');
        $chatId ??= Setting::get('telegram_chat_id');
        if (blank($token) || blank($chatId)) {
            throw new RuntimeException('Telegram n’est pas configuré.');
        }

        try {
            $response = Http::asForm()->timeout(8)->post("https://api.telegram.org/bot{$token}/sendMessage", [
                'chat_id'                  => $chatId,
                'text'                     => $html,
                'parse_mode'               => 'HTML',
                'disable_web_page_preview' => 'true',
            ]);
        } catch (\Throwable $e) {
            // Le message d'erreur réseau contient l'URL, donc le jeton du bot : on le masque.
            throw new RuntimeException('Telegram injoignable : '.str_replace($token, '***', $e->getMessage()));
        }

        if ($response->failed() || ! $response->json('ok')) {
            $description = $response->json('description') ?? 'réponse inattendue ('.$response->status().')';

            throw new RuntimeException('Telegram a refusé le message : '.$description);
        }
    }

    private static function email(Mailable $mail, array $context): void
    {
        $recipients = self::emailRecipients();
        if (! $recipients) {
            return;
        }

        try {
            Mail::to($recipients)->send($mail);
        } catch (\Throwable $e) {
            Log::error('Échec de la notification email de lead', [...$context, 'error' => $e->getMessage()]);
        }
    }

    private static function telegramSafely(string $html, array $context): void
    {
        if (! self::telegramConfigured()) {
            return;
        }

        try {
            self::telegram($html);
        } catch (\Throwable $e) {
            Log::error('Échec de la notification Telegram de lead', [...$context, 'error' => $e->getMessage()]);
        }
    }
}
