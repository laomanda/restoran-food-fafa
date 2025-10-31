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
        Schema::create('kitchen_stations', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        Schema::create('menu_station', function (Blueprint $t) { // pivot
            $t->id();
            $t->foreignId('menu_id')->constrained('menus')->cascadeOnDelete();
            $t->foreignId('kitchen_station_id')->constrained('kitchen_stations')->cascadeOnDelete();
            $t->unique(['menu_id', 'kitchen_station_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('menu_station');
        Schema::dropIfExists('kitchen_stations');
    }
};
