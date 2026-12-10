<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Relances (prochaine action datée) et journal d'activité des demandes de démo.
 * Les « notes internes » (un seul champ texte) deviennent des notes datées du journal.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('demo_requests', function (Blueprint $table) {
            $table->timestamp('next_action_at')->nullable()->after('contacted_at')->index();
            $table->string('next_action', 255)->nullable()->after('next_action_at');
        });

        Schema::create('demo_request_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('demo_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 30);
            $table->json('data')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['demo_request_id', 'created_at']);
        });

        // Historique initial : réception de chaque demande + reprise des notes existantes.
        foreach (DB::table('demo_requests')->orderBy('id')->get(['id', 'notes', 'created_at', 'updated_at']) as $demo) {
            DB::table('demo_request_activities')->insert([
                'demo_request_id' => $demo->id,
                'type'            => 'created',
                'created_at'      => $demo->created_at,
            ]);
            if (filled($demo->notes)) {
                DB::table('demo_request_activities')->insert([
                    'demo_request_id' => $demo->id,
                    'type'            => 'note',
                    'data'            => json_encode(['text' => $demo->notes], JSON_UNESCAPED_UNICODE),
                    'created_at'      => $demo->updated_at,
                ]);
            }
        }

        Schema::table('demo_requests', function (Blueprint $table) {
            $table->dropColumn('notes');
        });
    }

    public function down(): void
    {
        Schema::table('demo_requests', function (Blueprint $table) {
            $table->text('notes')->nullable()->after('status');
        });

        // Les notes du journal sont regroupées dans l'ancien champ texte.
        DB::table('demo_request_activities')->where('type', 'note')->orderBy('created_at')->get()
            ->groupBy('demo_request_id')
            ->each(fn ($notes, $id) => DB::table('demo_requests')->where('id', $id)->update([
                'notes' => $notes->map(fn ($n) => json_decode($n->data, true)['text'] ?? '')->implode("\n\n"),
            ]));

        Schema::dropIfExists('demo_request_activities');
        Schema::table('demo_requests', function (Blueprint $table) {
            $table->dropColumn(['next_action_at', 'next_action']);
        });
    }
};
