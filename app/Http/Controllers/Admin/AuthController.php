<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function create()
    {
        return view('admin.auth.login');
    }

    public function store(Request $request)
    {
        $credentials = $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string',
        ]);

        // 5 tentatives par minute et par couple email/IP.
        $throttleKey = Str::lower($credentials['email']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            throw ValidationException::withMessages([
                'email' => 'Trop de tentatives. Réessayez dans '.RateLimiter::availableIn($throttleKey).' secondes.',
            ]);
        }

        if (! Auth::validate([...$credentials, 'is_admin' => true])) {
            RateLimiter::hit($throttleKey);

            throw ValidationException::withMessages([
                'email' => 'Identifiants incorrects.',
            ]);
        }

        RateLimiter::clear($throttleKey);
        $user = Auth::getLastAttempted();

        // Double authentification activée : pas de session ouverte avant le code de l'application.
        if ($user->hasTwoFactor()) {
            $request->session()->regenerate();
            $request->session()->put([
                'admin.2fa.id' => $user->id, 'admin.2fa.at' => now()->timestamp, 'admin.2fa.remember' => $request->boolean('remember'),
            ]);

            return redirect()->route('admin.two-factor');
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        $request->user()->forceFill(['last_login_at' => now()])->save();

        return redirect()->intended(route('admin.dashboard'));
    }

    /** Écran « Confirmez votre mot de passe » avant une page sensible (middleware password.confirm). */
    public function confirmPassword()
    {
        return view('admin.auth.confirm-password');
    }

    public function storeConfirmedPassword(Request $request)
    {
        $request->validate(['password' => 'required|current_password'], ['password.current_password' => 'Mot de passe incorrect.']);
        $request->session()->passwordConfirmed();

        return redirect()->intended(route('admin.dashboard'));
    }

    public function destroy(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
