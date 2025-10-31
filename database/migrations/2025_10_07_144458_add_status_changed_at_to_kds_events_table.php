<?php

// database/migrations/2025_10_07_000001_add_status_changed_at_to_kds_events_table.php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('kds_events', function (Blueprint $table) {
            if (!Schema::hasColumn('kds_events', 'status_changed_at')) {
                $table->dateTime('status_changed_at')->nullable()->index()->after('status');
            }
        });

        // backfill: set status_changed_at = created_at jika null
        DB::statement("UPDATE kds_events SET status_changed_at = created_at WHERE status_changed_at IS NULL");
    }

    public function down(): void
    {
        Schema::table('kds_events', function (Blueprint $table) {
            if (Schema::hasColumn('kds_events', 'status_changed_at')) {
                $table->dropColumn('status_changed_at');
            }
        });
    }
};
