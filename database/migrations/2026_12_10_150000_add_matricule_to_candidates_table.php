<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Matricule de l'avocat candidat (numéro d'inscription au Barreau). Texte, pas nombre :
 * « 02007 » doit rester « 02007 ». Unique par catégorie (Bâtonnier / Conseil).
 * Nullable en base pour les candidats déjà saisis ; la fiche l'exige.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('candidates', function (Blueprint $table) {
            $table->string('matricule', 20)->nullable()->after('council_category_id');
            $table->unique(['category', 'matricule'], 'candidates_matricule_unique');
        });
    }

    public function down(): void
    {
        Schema::table('candidates', function (Blueprint $table) {
            $table->dropUnique('candidates_matricule_unique');
            $table->dropColumn('matricule');
        });
    }
};
