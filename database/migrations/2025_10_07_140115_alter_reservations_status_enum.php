// database/migrations/2025_10_07_000001_alter_reservations_status_enum.php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("
            ALTER TABLE reservations
            MODIFY COLUMN status ENUM(
                'pending','confirmed','seated','completed','cancelled','no_show'
            ) NOT NULL DEFAULT 'pending'
        ");
    }

    public function down(): void
    {
        // Kembalikan ke VARCHAR jika perlu rollback
        DB::statement("
            ALTER TABLE reservations
            MODIFY COLUMN status VARCHAR(32) NOT NULL DEFAULT 'pending'
        ");
    }
};
