<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 20 caractères ne suffisaient plus (« results_access_granted » en fait 22) : MySQL refusait
 * l'écriture au journal. 40 laisse de la marge ; un test vérifie les noms d'action.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('candidate_result_logs', function (Blueprint $table) {
            $table->string('action', 40)->change();
        });
    }

    public function down(): void
    {
        Schema::table('candidate_result_logs', function (Blueprint $table) {
            $table->string('action', 20)->change();
        });
    }
};
