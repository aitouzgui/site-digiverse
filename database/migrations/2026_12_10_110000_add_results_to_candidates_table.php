<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Résultats du scrutin : voix obtenues (NULL = pas encore saisies, jamais 0 par défaut) et élu(e). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('candidates', function (Blueprint $table) {
            $table->unsignedInteger('votes')->nullable()->after('slogan_ar');
            $table->boolean('is_elected')->default(false)->after('votes');
        });
    }

    public function down(): void
    {
        Schema::table('candidates', function (Blueprint $table) {
            $table->dropColumn(['votes', 'is_elected']);
        });
    }
};
