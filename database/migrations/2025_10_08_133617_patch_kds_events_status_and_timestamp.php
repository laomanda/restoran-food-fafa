<?php

// database/migrations/2025_10_08_000000_patch_kds_events_status_and_timestamp.php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        // 1) Tambah kolom status_changed_at bila belum ada
        if (! Schema::hasColumn('kds_events','status_changed_at')) {
            Schema::table('kds_events', function (Blueprint $t) {
                $t->timestamp('status_changed_at')->nullable()->after('status')->index();
            });

            // backfill = created_at
            DB::table('kds_events')->update([
                'status_changed_at' => DB::raw('COALESCE(updated_at, created_at, NOW())')
            ]);
        }

        // 2) Selaraskan enum status → queued|in_progress|done
        //   - mapping: cooking → in_progress, ready/served → done
        // NB: MySQL ENUM alter:
        DB::statement("UPDATE kds_events SET status='in_progress' WHERE status='cooking'");
        DB::statement("UPDATE kds_events SET status='done' WHERE status IN ('ready','served')");

        // Ubah definisi kolom enum jika kolommu sebelumnya memakai ENUM
        // Aman untuk MySQL:
        Schema::table('kds_events', function (Blueprint $t) {
            $t->enum('status', ['queued','in_progress','done'])->default('queued')->change();
        });
    }

    public function down(): void
    {
        // Optional rollback (tidak mengembalikan enum lama)
        // Biarkan kosong / minimal:
    }
};
