<?php
// database/migrations/2025_10_08_000001_change_orders_status_to_varchar.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Ubah tipe ke VARCHAR(20) + default 'draft'
        DB::statement("ALTER TABLE `orders` MODIFY `status` VARCHAR(20) NOT NULL DEFAULT 'draft'");

        // Normalize data lama yang kosong/null
        DB::statement("UPDATE `orders` SET `status` = 'draft' WHERE `status` IS NULL OR `status` = ''");
    }

    public function down(): void
    {
        // Kalau mau balik, silakan tentukan tipe awal kamu.
        // Contoh (jika awalnya ENUM berbeda, sesuaikan sendiri):
        // DB::statement(\"ALTER TABLE `orders` MODIFY `status` ENUM('new','in_progress','paid') NOT NULL DEFAULT 'new'\");
    }
};
