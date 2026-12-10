<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Un numéro d'ordre par liste, garanti par la base (et plus seulement par la saisie) :
     * deux enregistrements simultanés ne peuvent plus créer deux « n° 4 » sur le même bulletin.
     * council_key = council_category_id, 0 pour le bâtonnier : sinon NULL ≠ NULL et
     * l'index ne protégerait pas le bâtonnier. Colonne VIRTUELLE : MySQL refuse une colonne
     * stockée calculée sur une clé étrangère en ON DELETE SET NULL.
     */
    public function up(): void
    {
        $duplicates = DB::table('candidates')
            ->selectRaw('category, council_category_id, list, ballot_order, count(*) as n')
            ->groupBy('category', 'council_category_id', 'list', 'ballot_order')
            ->havingRaw('count(*) > 1')->get();
        if ($duplicates->isNotEmpty()) {
            throw new RuntimeException('Numéros d’ordre en double à corriger dans le back office avant la migration : '
                .$duplicates->map(fn ($d) => "{$d->category}/{$d->council_category_id}/{$d->list} n°{$d->ballot_order}")->implode(', '));
        }

        Schema::table('candidates', function (Blueprint $table) {
            $table->unsignedBigInteger('council_key')->virtualAs('coalesce(council_category_id, 0)')->after('council_category_id');
            $table->unique(['category', 'council_key', 'list', 'ballot_order'], 'candidates_ballot_unique');
        });
    }

    public function down(): void
    {
        Schema::table('candidates', function (Blueprint $table) {
            $table->dropUnique('candidates_ballot_unique');
            $table->dropColumn('council_key');
        });
    }
};
