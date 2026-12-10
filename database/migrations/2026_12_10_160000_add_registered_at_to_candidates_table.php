<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Date d'enregistrement (inscription au Barreau) du candidat, comme `voters.registered_at`
 * dans digiveille-vote : elle départage deux candidats à égalité de voix (la plus ancienne
 * passe devant, puis le plus petit matricule). Aucune date n'est déduite de l'ancienne
 * année `bar_since` : un 1er janvier inventé fausserait le départage.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('candidates', function (Blueprint $table) {
            $table->date('registered_at')->nullable()->after('matricule');
        });
    }

    public function down(): void
    {
        Schema::table('candidates', function (Blueprint $table) {
            $table->dropColumn('registered_at');
        });
    }
};
