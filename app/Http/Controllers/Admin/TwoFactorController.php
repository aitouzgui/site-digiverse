<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Totp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Double authentification (facultative) : activation depuis « Mon profil », puis code de
 * l'application demandé à chaque connexion, après le mot de passe.
 */
class TwoFactorController extends Controller
{
    /** Délai pour saisir le code après le mot de passe. */
    private const CHALLENGE_TTL = 300;

    /** Échecs (sur une heure) avant blocage d'une heure. */
    private const LONG_LOCK_ATTEMPTS = 10;

    // ── Profil ──────────────────────────────────────────────────────────

    /** Étape 1 : nouveau secret, en attente de confirmation (QR code affiché sur le profil). */
    public function enable(Request $request)
    {
        $request->validateWithBag('twoFactor', ['current_password' => 'required|current_password']);
        $user = $request->user();
        abort_if($user->hasTwoFactor(), 409);

        // Ferme les sessions et les « Rester connecté » des autres appareils : un appareil perdu
        // ou un tiers déjà connecté ne garde pas l'accès sans code. (Le middleware auth.session
        // les déconnecte au prochain passage, l'empreinte du mot de passe ayant changé.)
        Auth::logoutOtherDevices($request->input('current_password'));

        $user->forceFill([
            'two_factor_secret' => Totp::generateSecret(),
            'two_factor_confirmed_at' => null, 'two_factor_last_step' => null, 'two_factor_recovery_codes' => null,
        ])->save();

        return redirect()->route('admin.profile.edit', ['_fragment' => 'double-authentification']);
    }

    /** Étape 2 : un premier code prouve que l'application est bien configurée. */
    public function confirm(Request $request)
    {
        $request->validateWithBag('twoFactor', ['code' => 'required|string']);
        $user = $request->user();
        abort_unless(filled($user->two_factor_secret) && ! $user->hasTwoFactor(), 409);

        if (! $user->verifyTwoFactorCode($request->input('code'))) {
            throw ValidationException::withMessages(['code' => 'Code incorrect. Vérifiez l’heure du téléphone et saisissez le code affiché maintenant.'])
                ->errorBag('twoFactor');
        }

        $user->forceFill(['two_factor_confirmed_at' => now()])->save();

        return redirect()->route('admin.profile.edit', ['_fragment' => 'double-authentification'])
            ->with('status', 'Double authentification activée.')
            ->with('recoveryCodes', $user->regenerateRecoveryCodes());
    }

    /** Abandon d'une activation non confirmée. */
    public function cancel(Request $request)
    {
        abort_if($request->user()->hasTwoFactor(), 409);
        $request->user()->disableTwoFactor();

        return redirect()->route('admin.profile.edit', ['_fragment' => 'double-authentification']);
    }

    /**
     * Désactivation : mot de passe et code de l'application (ou code de secours). Le mot de
     * passe seul ne suffit pas, sinon il permettrait de retirer la protection qu'il complète.
     */
    public function disable(Request $request)
    {
        $request->validateWithBag('twoFactor', [
            'current_password' => 'required|current_password',
            'code'             => 'required|string|max:32',
        ], ['code.required' => 'Saisissez le code de votre application ou un code de secours.']);
        $user = $request->user();
        abort_unless($user->hasTwoFactor(), 409);

        $code = trim($request->input('code'));
        $ok = preg_match('/^[\d\s]+$/', $code) ? $user->verifyTwoFactorCode($code) : $user->useRecoveryCode($code);
        if (! $ok) {
            throw ValidationException::withMessages(['code' => 'Code incorrect : la double authentification reste activée.'])
                ->errorBag('twoFactor');
        }

        $user->disableTwoFactor();

        return redirect()->route('admin.profile.edit', ['_fragment' => 'double-authentification'])
            ->with('status', 'Double authentification désactivée.');
    }

    public function recoveryCodes(Request $request)
    {
        $request->validateWithBag('twoFactor', ['current_password' => 'required|current_password']);
        abort_unless($request->user()->hasTwoFactor(), 409);

        return redirect()->route('admin.profile.edit', ['_fragment' => 'double-authentification'])
            ->with('status', 'Nouveaux codes de secours générés : les anciens ne fonctionnent plus.')
            ->with('recoveryCodes', $request->user()->regenerateRecoveryCodes());
    }

    // ── Connexion ───────────────────────────────────────────────────────

    public function challenge(Request $request)
    {
        if (! $this->pendingUser($request)) {
            return redirect()->route('admin.login');
        }

        return view('admin.auth.two-factor');
    }

    public function verify(Request $request)
    {
        $request->validate(['code' => 'nullable|string|max:32', 'recovery_code' => 'nullable|string|max:32']);
        $user = $this->pendingUser($request);
        if (! $user) {
            return redirect()->route('admin.login')->withErrors(['email' => 'Délai dépassé : reconnectez-vous.']);
        }

        // 5 essais par minute pour ce compte : 6 chiffres ne résistent pas à un essai en masse.
        // Au-delà de 10 échecs, blocage d'une heure (le mot de passe est sans doute connu d'un tiers).
        $key = '2fa|'.$user->id;
        $longKey = '2fa-long|'.$user->id;
        if (RateLimiter::tooManyAttempts($longKey, self::LONG_LOCK_ATTEMPTS)) {
            throw ValidationException::withMessages(['code' => 'Trop de codes incorrects : compte bloqué pendant '.ceil(RateLimiter::availableIn($longKey) / 60).' minutes. Si ce n’était pas vous, changez votre mot de passe.']);
        }
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['code' => 'Trop de tentatives. Réessayez dans '.RateLimiter::availableIn($key).' secondes.']);
        }

        $ok = filled($request->input('recovery_code'))
            ? $user->useRecoveryCode($request->input('recovery_code'))
            : $user->verifyTwoFactorCode((string) $request->input('code'));
        if (! $ok) {
            RateLimiter::hit($key);
            RateLimiter::hit($longKey, 3600);
            if (RateLimiter::attempts($longKey) === self::LONG_LOCK_ATTEMPTS) {
                Log::warning('Double authentification : compte bloqué une heure après trop de codes incorrects.', ['user_id' => $user->id, 'ip' => $request->ip()]);
            }

            throw ValidationException::withMessages([filled($request->input('recovery_code')) ? 'recovery_code' : 'code' => 'Code incorrect.']);
        }

        RateLimiter::clear($key);
        RateLimiter::clear($longKey);
        $remember = (bool) $request->session()->pull('admin.2fa.remember', false);
        $request->session()->forget(['admin.2fa.id', 'admin.2fa.at']);
        Auth::login($user, $remember);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();

        $left = count($user->two_factor_recovery_codes ?? []);

        return redirect()->intended(route('admin.dashboard'))->with('status', filled($request->input('recovery_code'))
            ? "Connecté avec un code de secours : il vous en reste {$left}. Régénérez-les depuis « Mon profil » si besoin."
            : null);
    }

    /** Administrateur dont le mot de passe vient d'être vérifié, s'il est encore dans le délai. */
    private function pendingUser(Request $request): ?User
    {
        $id = $request->session()->get('admin.2fa.id');
        $at = (int) $request->session()->get('admin.2fa.at');
        if (! $id || now()->timestamp - $at > self::CHALLENGE_TTL) {
            return null;
        }
        $user = User::where('is_admin', true)->find($id);

        return $user?->hasTwoFactor() ? $user : null;
    }
}
