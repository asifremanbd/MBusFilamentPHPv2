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
        Schema::create('readings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_id')->constrained()->onDelete('cascade');
            $table->timestamp('ts'); // timestamp when reading was taken
            $table->decimal('voltage', 8, 2)->nullable(); // voltage reading
            $table->decimal('current', 8, 2)->nullable(); // current reading
            $table->decimal('power_kw', 10, 4)->nullable(); // power in kilowatts
            $table->decimal('energy_kwh', 12, 4)->nullable(); // energy in kilowatt-hours
            $table->bigInteger('pulse_count')->nullable(); // pulse counter value
            $table->json('raw')->nullable(); // raw data from device
            $table->timestamps();
            
            // Indexes for performance
            $table->index(['device_id', 'ts']);
            $table->index('ts');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('readings');
    }
};