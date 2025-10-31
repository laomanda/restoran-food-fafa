<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('payments')) return;

        // 1) Tambah kolom baru transaction_id bila belum ada
        Schema::table('payments', function (Blueprint $table) {
            if (!Schema::hasColumn('payments', 'transaction_id')) {
                $table->unsignedBigInteger('transaction_id')->nullable()->after('id');
            }
        });

        // 2) Salin nilai dari kolom lama (jika ada)
        if (Schema::hasColumn('payments', 'transactions_id') && Schema::hasColumn('payments', 'transaction_id')) {
            DB::statement('UPDATE payments SET transaction_id = transactions_id WHERE transaction_id IS NULL');
        }

        // 3) Drop FK lama ke kolom lama (jika ada), lalu drop kolom lamanya
        if (Schema::hasColumn('payments', 'transactions_id')) {
            $this->dropForeignByColumn('payments', 'transactions_id');
            Schema::table('payments', function (Blueprint $table) {
                $table->dropColumn('transactions_id');
            });
        }

        // 4) Pastikan tidak ada FK “nyangkut” di transaction_id, lalu pasang FK baru
        $this->dropForeignByColumn('payments', 'transaction_id');
        Schema::table('payments', function (Blueprint $table) {
            // jika sudah ada FK dengan nama berbeda, langkah di atas sudah menghapusnya
            $table->foreign('transaction_id')
                ->references('id')->on('transactions')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('payments')) return;

        // Rollback minimal: lepas FK baru dan hapus kolom transaction_id (tanpa menghidupkan kembali kolom lama)
        $this->dropForeignByColumn('payments', 'transaction_id');
        Schema::table('payments', function (Blueprint $table) {
            if (Schema::hasColumn('payments', 'transaction_id')) {
                $table->dropColumn('transaction_id');
            }
        });
    }

    private function dropForeignByColumn(string $table, string $column): void
    {
        // Cari semua constraint yang mengikat kolom ini lalu drop satu-satu
        $sql = "
            SELECT CONSTRAINT_NAME
            FROM information_schema.KEY_COLUMN_USAGE
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = ?
              AND COLUMN_NAME = ?
              AND REFERENCED_TABLE_NAME IS NOT NULL
        ";
        $rows = DB::select($sql, [$table, $column]);
        foreach ($rows as $r) {
            $name = $r->CONSTRAINT_NAME;
            DB::statement("ALTER TABLE `{$table}` DROP FOREIGN KEY `{$name}`");
        }
    }
};
