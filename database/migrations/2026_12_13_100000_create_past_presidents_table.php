<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Anciens Bâtonniers : la galerie historique du Barreau (« Mémoire du Barreau »),
 * reprise de digiveille-vote.
 *
 * Un enregistrement = un mandat. Un Bâtonnier réélu après une interruption reçoit
 * une seconde fiche : la galerie suit la chronologie des mandats.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('past_presidents', function (Blueprint $table) {
            $table->id();
            $table->string('name_fr');
            $table->string('name_ar')->nullable();
            $table->unsignedSmallInteger('term_start');
            // Nul : mandat dont la fin n'est pas connue (archives lacunaires).
            $table->unsignedSmallInteger('term_end')->nullable();
            $table->text('biography_fr')->nullable();
            $table->text('biography_ar')->nullable();
            $table->string('photo')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('past_presidents');
    }
};
