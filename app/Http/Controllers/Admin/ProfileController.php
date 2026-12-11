<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    public function edit()
    {
        return view('admin.profile');
    }

    public function update(Request $request)
    {
        $user = $request->user();
        // L'email est l'identifiant de connexion : le changer exige le mot de passe actuel,
        // comme le changement de mot de passe (session laissée ouverte ou volée).
        $emailChanged = Str::lower(trim((string) $request->input('email'))) !== Str::lower($user->email);

        $validated = $request->validate([
            'name'             => 'required|string|max:255',
            'email'            => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'current_password' => ['nullable', Rule::requiredIf($emailChanged), 'required_with:password', 'current_password'],
            'password'         => ['nullable', 'confirmed', Password::min(10)],
        ], [
            'current_password.required'     => 'Saisissez votre mot de passe actuel pour changer d’email ou de mot de passe.',
            'current_password.required_with' => 'Saisissez votre mot de passe actuel pour changer d’email ou de mot de passe.',
            'current_password.current_password' => 'Mot de passe actuel incorrect.',
        ]);

        $user->fill(['name' => $validated['name'], 'email' => $validated['email']]);
        $passwordChanged = filled($validated['password'] ?? null);
        if ($passwordChanged) {
            $user->password = $validated['password'];
            // Invalide les cookies « Rester connecté » ; les autres sessions sont fermées par
            // le middleware auth.session (empreinte du mot de passe), la session courante est conservée.
            $user->setRememberToken(Str::random(60));
        }
        $user->save();

        return back()->with('status', $passwordChanged
            ? 'Mot de passe modifié. Vos autres sessions ouvertes ont été déconnectées.'
            : 'Profil mis à jour.');
    }
}
