<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * `php artisan db:seed` : uniquement le compte administrateur.
     * (L'ancien utilisateur de test « test@example.com / password » n'est plus créé :
     * un db:seed lancé par erreur en production aurait ouvert un compte au mot de passe connu.)
     * Les candidats d'exemple restent à part : php artisan db:seed --class=CandidatesDemoSeeder
     */
    public function run(): void
    {
        $this->call(AdminSeeder::class);
    }
}
