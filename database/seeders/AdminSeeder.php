<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use RuntimeException;

/**
 * Compte administrateur du back office.
 *
 *   php artisan db:seed --class=AdminSeeder
 *
 * Identifiants lus dans le .env : ADMIN_EMAIL, ADMIN_NAME, ADMIN_PASSWORD.
 * - Compte absent : il est créé. Sans ADMIN_PASSWORD, un mot de passe aléatoire est généré
 *   et affiché UNE seule fois dans la console (il n'est écrit nulle part ailleurs).
 * - Compte existant : il reçoit l'accès au back office, mais son mot de passe n'est JAMAIS
 *   modifié — relancer le seeder (ou db:seed) ne doit pas réinitialiser un accès en service.
 *   Pour changer le mot de passe : php artisan admin:create --email=… --reset-password
 */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        ['name' => $name, 'email' => $email, 'password' => $password] = config('site.admin');

        $validator = Validator::make(
            ['email' => $email, 'password' => $password],
            ['email' => 'required|email|max:255', 'password' => ['nullable', Password::min(10)]],
        );
        if ($validator->fails()) {
            throw new RuntimeException('AdminSeeder : '.implode(' ', $validator->errors()->all()).' (ADMIN_EMAIL / ADMIN_PASSWORD dans le .env)');
        }

        if ($user = User::where('email', $email)->first()) {
            if (! $user->is_admin) {
                $user->forceFill(['is_admin' => true])->save();
                $this->info("Accès au back office accordé à {$email} (mot de passe inchangé).");
            } else {
                $this->info("L’administrateur {$email} existe déjà : rien à faire (mot de passe inchangé).");
            }

            return;
        }

        $generated = blank($password);
        $password = $generated ? Str::password(16, symbols: false) : $password;

        // Premier compte : il gère aussi les administrateurs et les résultats du scrutin (et accorde ces droits).
        User::create(['name' => $name, 'email' => $email, 'password' => $password, 'is_admin' => true, 'can_manage_results' => true, 'can_manage_users' => true]);

        $this->info("Administrateur {$email} créé. Connexion : ".route('admin.login'));
        if ($generated) {
            $this->info("Mot de passe généré (affiché une seule fois, notez-le) : {$password}");
            $this->info('Pour le changer : php artisan admin:create --email='.$email.' --reset-password');
        }
    }

    private function info(string $message): void
    {
        $this->command?->getOutput()->writeln("  <info>{$message}</info>");
    }
}
