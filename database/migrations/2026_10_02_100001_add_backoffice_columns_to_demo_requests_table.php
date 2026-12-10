<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('demo_requests', function (Blueprint $table) {
            $table->string('status', 20)->default('new')->after('message')->index();
            $table->text('notes')->nullable()->after('status');
            $table->timestamp('contacted_at')->nullable()->after('notes');
        });
    }

    public function down(): void
    {
        Schema::table('demo_requests', function (Blueprint $table) {
            $table->dropColumn(['status', 'notes', 'contacted_at']);
        });
    }
};
