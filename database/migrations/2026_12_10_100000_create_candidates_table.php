<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Candidats présentés sur l'accueil (élections du Barreau des avocats de Casablanca).
     * Saisis dans le back office : rien n'est importé d'une autre base.
     */
    public function up(): void
    {
        Schema::create('candidates', function (Blueprint $table) {
            $table->id();
            $table->string('category', 32);              // Candidate::CATEGORIES
            $table->string('list', 16)->default('general'); // Candidate::LISTS (liste des femmes)
            $table->unsignedSmallInteger('ballot_order')->default(0);
            $table->string('name_fr');
            $table->string('name_ar')->nullable();
            $table->string('photo_path')->nullable();
            $table->unsignedSmallInteger('bar_since')->nullable(); // année d'inscription au barreau
            $table->string('slogan_fr', 160)->nullable();
            $table->string('slogan_ar', 160)->nullable();
            $table->boolean('is_published')->default(false);
            $table->timestamps();

            $table->index(['is_published', 'category', 'list', 'ballot_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('candidates');
    }
};
