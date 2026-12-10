<?php

namespace Database\Seeders;

use App\Models\Candidate;
use App\Models\CouncilCategory;
use Illuminate\Database\Seeder;

/**
 * Candidats FICTIFS pour prévisualiser la rubrique en local :
 *   php artisan db:seed --class=CandidatesDemoSeeder
 * Noms explicitement « exemple » : à supprimer (back office ▸ Candidats) avant de saisir
 * les vrais candidats. Refuse de tourner en production.
 */
class CandidatesDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->error('Jeu d’exemple refusé en production.');

            return;
        }

        // Catégories du Conseil, sur le modèle du jeu de démonstration de digiveille-vote.
        $categories = collect([
            ['Catégorie 1', 'الفئة 1', 9, 3],
            ['Catégorie 2', 'الفئة 2', 9, 3],
            ['Catégorie 3', 'الفئة 3', 2, 1],
        ])->map(fn ($c, $i) => CouncilCategory::updateOrCreate(
            ['name_fr' => $c[0]],
            ['name_ar' => $c[1], 'seats' => $c[2], 'women_seats' => $c[3], 'position' => $i + 1],
        ));

        // [catégorie, catégorie du Conseil, liste, nombre]
        $rows = [
            ['batonnier', null, 'general', 3],
            ['conseil', $categories[0], 'general', 4],
            ['conseil', $categories[0], 'women', 2],
            ['conseil', $categories[1], 'general', 4],
            ['conseil', $categories[1], 'women', 2],
            ['conseil', $categories[2], 'general', 2],
            ['conseil', $categories[2], 'women', 1],
        ];
        $n = 0;
        foreach ($rows as [$category, $councilCategory, $list, $count]) {
            for ($i = 1; $i <= $count; $i++) {
                $n++;
                Candidate::updateOrCreate(
                    ['category' => $category, 'council_category_id' => $councilCategory?->id, 'list' => $list, 'ballot_order' => $i],
                    [
                        'matricule'    => sprintf('EX%03d', $n), // valeur d'exemple
                        'name_fr'      => sprintf('Candidat exemple %02d', $n),
                        'name_ar'      => sprintf('مرشح تجريبي %02d', $n),
                        // Date d'exemple (inscription au Barreau).
                        'registered_at' => sprintf('%d-%02d-%02d', 1990 + ($n * 7) % 30, $n % 12 + 1, ($n * 5) % 28 + 1),
                        'bar_since'    => 1990 + ($n * 7) % 30,
                        'slogan_fr'    => 'Texte d’exemple : la devise ou l’engagement du candidat.',
                        'slogan_ar'    => 'نص تجريبي: شعار المرشح أو التزامه.',
                        'is_published' => true,
                    ],
                );
            }
        }
    }
}
