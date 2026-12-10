<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Journal des résultats du scrutin : qui a saisi, publié ou retiré quoi, et quand.
 * Il n'est jamais modifié ni purgé par l'application (pièce utile en cas de contestation).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('candidate_result_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('user_email')->nullable(); // conservé même si le compte est supprimé
            $table->string('action', 20);             // save | publish | unpublish | publish_refused
            $table->string('category', 20);
            $table->json('changes')->nullable();      // [{candidate, votes: [avant, après], elected: [avant, après]}]
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('candidate_result_logs');
    }
};
