<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Catégories du Conseil de l'Ordre (même découpage que digiveille-vote) : le Conseil
     * est élu par catégories, chacune avec ses candidats et son nombre de sièges.
     * Le bâtonnier, élu seul, n'a pas de catégorie.
     */
    public function up(): void
    {
        Schema::create('council_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name_fr');
            $table->string('name_ar')->nullable();
            $table->unsignedSmallInteger('seats')->nullable();       // Nombre d'élus (vide = non précisé)
            $table->unsignedSmallInteger('women_seats')->nullable(); // dont sièges réservés aux femmes
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::table('candidates', function (Blueprint $table) {
            // Suppression d'une catégorie refusée tant qu'elle a des candidats (contrôleur) ;
            // nullOnDelete en filet de sécurité : un candidat n'est jamais supprimé en cascade.
            $table->foreignId('council_category_id')->nullable()->after('category')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('candidates', function (Blueprint $table) {
            $table->dropConstrainedForeignId('council_category_id');
        });
        Schema::dropIfExists('council_categories');
    }
};
