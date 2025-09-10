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
        // Update the device type enum to match the application requirements
        Schema::table('devices', function (Blueprint $table) {
            $table->dropColumn('type');
        });
        
        Schema::table('devices', function (Blueprint $table) {
            $table->enum('type', ['energy_meter', 'pulse_counter', 'sensor', 'other'])->after('name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Revert to the old enum values
        Schema::table('devices', function (Blueprint $table) {
            $table->dropColumn('type');
        });
        
        Schema::table('devices', function (Blueprint $table) {
            $table->enum('type', ['power', 'water', 'ac', 'heat'])->after('name');
        });
    }
};
