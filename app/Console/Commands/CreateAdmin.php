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
 */
class CreateAdmin extends Command
{
    protected $signature = 'admin:create {--name=} {--email=} {--reset-password : Réinitialise le mot de passe d’un compte existant}';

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

        User::create(['name' => $name, 'email' => $email, 'password' => $password, 'is_admin' => true]);
        $this->info("Administrateur {$email} créé. Connexion : ".route('admin.login'));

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

        $reset = $this->option('reset-password')
            || $this->confirm("Réinitialiser le mot de passe de {$user->email} ?", ! $user->wasChanged('is_admin'));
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
