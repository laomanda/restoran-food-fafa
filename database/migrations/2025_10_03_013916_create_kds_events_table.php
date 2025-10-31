<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('kds_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_item_id')->constrained('order_items')->cascadeOnDelete();
            $table->unsignedBigInteger('kitchen_station_id')->nullable();
            $table->enum('status', ['queued', 'cooking', 'ready', 'served'])->default('queued')->index();
            $table->timestamps();
            $table->index(['order_item_id', 'status']);
        });

        Schema::table('kds_events', function (Blueprint $t) {
            $t->foreign('kitchen_station_id')
                ->references('id')->on('kitchen_stations')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kds_events');
    }
};
