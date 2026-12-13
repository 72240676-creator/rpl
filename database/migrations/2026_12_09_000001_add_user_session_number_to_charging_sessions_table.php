<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('charging_sessions', 'user_session_number')) {
            Schema::table('charging_sessions', function (Blueprint $table) {
                $table->unsignedInteger('user_session_number')->nullable()->after('id');
                $table->index(['user_id', 'user_session_number'], 'charging_sessions_user_seq_idx');
            });
        }

        // Backfill nomor urut sesi terpisah per akun (1, 2, 3, ...) berdasarkan urutan waktu/id
        $counters = [];
        DB::table('charging_sessions')
            ->select('id', 'user_id')
            ->orderBy('id')
            ->chunkById(500, function ($rows) use (&$counters) {
                foreach ($rows as $row) {
                    $uid = (int) $row->user_id;
                    $counters[$uid] = ($counters[$uid] ?? 0) + 1;

                    DB::table('charging_sessions')
                        ->where('id', $row->id)
                        ->update(['user_session_number' => $counters[$uid]]);
                }
            }, 'id');
    }

    public function down(): void
    {
        if (Schema::hasColumn('charging_sessions', 'user_session_number')) {
            Schema::table('charging_sessions', function (Blueprint $table) {
                $table->dropIndex('charging_sessions_user_seq_idx');
                $table->dropColumn('user_session_number');
            });
        }
    }
};
