<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone', 30)->nullable();
            $table->string('email')->nullable();

            $table->date('slot_date');
            $table->time('slot_time');
            $table->unsignedSmallInteger('people')->default(2);

            $table->foreignId('table_id')->nullable()->constrained('tables')->nullOnDelete();

            $table->enum('status', ['pending','dikonfirmasi','ditempatkan','dibatalkan'])
                  ->default('pending')->index();

            $table->text('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();

            $table->timestamps();
            $table->index(['slot_date','slot_time']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservations');
    }
};
