<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Le fuseau de l'application passe de UTC à Africa/Casablanca : les dates déjà
 * enregistrées (écrites en heure UTC) sont converties en heure du Maroc, en tenant
 * compte du décalage réel à chaque date (GMT+1, GMT pendant le Ramadan).
 *
 * Les tables techniques (sessions, cache, jobs) utilisent des timestamps Unix : non concernées.
 */
return new class extends Migration
{
    private const COLUMNS = [
        'demo_requests'    => ['created_at', 'updated_at', 'contacted_at'],
        'contact_messages' => ['created_at', 'updated_at', 'read_at', 'archived_at'],
        'users'            => ['created_at', 'updated_at', 'email_verified_at', 'last_login_at'],
        'settings'         => ['created_at', 'updated_at'],
    ];

    private const ZONE = 'Africa/Casablanca';

    public function up(): void
    {
        $this->convert('UTC', self::ZONE);
    }

    public function down(): void
    {
        $this->convert(self::ZONE, 'UTC');
    }

    private function convert(string $from, string $to): void
    {
        foreach (self::COLUMNS as $table => $columns) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            $columns = array_values(array_filter($columns, fn ($c) => Schema::hasColumn($table, $c)));
            $key = $table === 'settings' ? 'key' : 'id';

            DB::table($table)->orderBy($key)->select([$key, ...$columns])->chunk(500, function ($rows) use ($table, $key, $columns, $from, $to) {
                foreach ($rows as $row) {
                    $changes = [];
                    foreach ($columns as $column) {
                        if ($row->$column !== null) {
                            $changes[$column] = Carbon::parse($row->$column, $from)->setTimezone($to)->format('Y-m-d H:i:s');
                        }
                    }
                    if ($changes) {
                        DB::table($table)->where($key, $row->$key)->update($changes);
                    }
                }
            });
        }
    }
};
