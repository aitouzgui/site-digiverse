<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Droit de saisir, importer et publier les résultats du scrutin, réservé à certains
 * administrateurs. Les administrateurs déjà en place le reçoivent, pour que personne ne
 * perde l'accès à la mise à jour : on le retire ensuite à ceux qui ne doivent pas l'avoir.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('can_manage_results')->default(false)->after('is_admin');
        });

        DB::table('users')->where('is_admin', true)->update(['can_manage_results' => true]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('can_manage_results');
        });
    }
};
