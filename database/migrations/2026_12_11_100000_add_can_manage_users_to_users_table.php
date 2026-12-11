<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Droit de créer et supprimer des administrateurs, réservé à certains d'entre eux. Comme pour
 * les résultats du scrutin, les administrateurs déjà en place le reçoivent (personne ne perd
 * l'accès à la mise à jour) : on le retire ensuite à ceux qui ne doivent pas l'avoir.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('can_manage_users')->default(false)->after('can_manage_results');
        });

        DB::table('users')->where('is_admin', true)->update(['can_manage_users' => true]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('can_manage_users');
        });
    }
};
