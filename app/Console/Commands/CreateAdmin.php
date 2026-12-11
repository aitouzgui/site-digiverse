<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/**
 * Crée un compte administrateur du back office, ou, pour un compte existant,
 * lui donne l'accès et/ou réinitialise son mot de passe (mot de passe oublié).
 *
 * Usage : php artisan admin:create
 *         php artisan admin:create --email=moi@exemple.ma --reset-password
 *         php artisan admin:create --email=moi@exemple.ma --results   (droit sur les résultats du scrutin)
 *         php artisan admin:create --email=moi@exemple.ma --users     (droit de gérer les administrateurs)
 *         php artisan admin:create --email=moi@exemple.ma --disable-2fa
 */
class CreateAdmin extends Command
{
    protected $signature = 'admin:create {--name=} {--email=} {--reset-password : Réinitialise le mot de passe d’un compte existant} {--results : Donne le droit de saisir et publier les résultats du scrutin} {--users : Donne le droit de créer et supprimer des administrateurs} {--disable-2fa : Désactive la double authentification (téléphone et codes de secours perdus)}';

    protected $description = 'Crée un administrateur du back office ou réinitialise son mot de passe';

    public function handle(): int
    {
        $email = $this->option('email') ?: $this->ask('Email');

        if ($existing = User::where('email', $email)->first()) {
            return $this->updateExisting($existing);
        }

        if ($this->option('reset-password')) {
            $this->error("Aucun compte avec l’email {$email}.");

            return self::FAILURE;
        }

        $name = $this->option('name') ?: $this->ask('Nom');
        $validator = Validator::make(['name' => $name, 'email' => $email], [
            'name'  => 'required|string|max:255',
            'email' => 'required|email|max:255',
        ]);
        if ($validator->fails()) {
            return $this->fail_($validator->errors()->all());
        }

        if (! $password = $this->askPassword()) {
            return self::FAILURE;
        }

        User::create([
            'name' => $name, 'email' => $email, 'password' => $password, 'is_admin' => true,
            'can_manage_results' => (bool) $this->option('results'), 'can_manage_users' => (bool) $this->option('users'),
        ]);
        $rights = array_filter([$this->option('results') ? 'les résultats' : null, $this->option('users') ? 'les administrateurs' : null]);
        $this->info("Administrateur {$email} créé".($rights ? ', avec le droit sur '.implode(' et ', $rights) : '').'. Connexion : '.route('admin.login'));

        return self::SUCCESS;
    }

    private function updateExisting(User $user): int
    {
        if (! $user->is_admin) {
            if (! $this->confirm("Le compte {$user->email} existe déjà. Lui donner l’accès au back office ?", true)) {
                return self::SUCCESS;
            }
            $user->forceFill(['is_admin' => true])->save();
            $this->info('Accès administrateur accordé.');
        }
        if ($this->option('disable-2fa') && filled($user->two_factor_secret)) {
            $user->disableTwoFactor();
            $this->info('Double authentification désactivée : connexion par mot de passe seul, à réactiver depuis « Mon profil ».');
        }
        // Dernier recours si plus personne ne peut gérer les résultats depuis le back office.
        if ($this->option('results') && ! $user->can_manage_results) {
            $user->forceFill(['can_manage_results' => true])->save();
            $this->info('Droit sur les résultats du scrutin accordé.');
        }
        // Idem si plus personne ne peut gérer les administrateurs.
        if ($this->option('users') && ! $user->can_manage_users) {
            $user->forceFill(['can_manage_users' => true])->save();
            $this->info('Droit de gérer les administrateurs accordé.');
        }

        $reset = $this->option('reset-password')
            || $this->confirm("Réinitialiser le mot de passe de {$user->email} ?", ! $user->wasChanged(['is_admin', 'can_manage_results', 'can_manage_users']));
        if (! $reset) {
            return self::SUCCESS;
        }

        if (! $password = $this->askPassword()) {
            return self::FAILURE;
        }

        // Nouveau mot de passe : les sessions « Rester connecté » existantes sont invalidées.
        $user->forceFill(['password' => $password, 'remember_token' => null])->save();
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }

        $this->info("Mot de passe de {$user->email} réinitialisé ; ses sessions ouvertes ont été fermées.");

        return self::SUCCESS;
    }

    /** Demande et valide un mot de passe (saisie masquée + confirmation). */
    private function askPassword(): ?string
    {
        $password = (string) $this->secret('Mot de passe (10 caractères min.)');
        $validator = Validator::make(['password' => $password], ['password' => ['required', Password::min(10)]]);
        if ($validator->fails()) {
            $this->fail_($validator->errors()->all());

            return null;
        }

        if ($password !== $this->secret('Confirmation')) {
            $this->error('Les mots de passe ne correspondent pas.');

            return null;
        }

        return $password;
    }

    private function fail_(array $errors): int
    {
        foreach ($errors as $error) {
            $this->error($error);
        }

        return self::FAILURE;
    }
}
