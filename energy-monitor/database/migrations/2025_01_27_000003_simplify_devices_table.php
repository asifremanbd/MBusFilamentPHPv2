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
        // Drop existing devices table and recreate with MVP fields
        Schema::dropIfExists('devices');
        
        Schema::create('devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gateway_id')->constrained()->onDelete('cascade');
            $table->string('name');
            $table->enum('type', ['power', 'water', 'ac', 'heat']);
            $table->integer('server_id');
            $table->json('register_map');
            $table->timestamps();
            
            $table->index(['gateway_id', 'type']);
            $table->index('server_id');
            $table->unique(['gateway_id', 'server_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('devices');
        
        // Recreate original devices table structure
        Schema::create('devices', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->integer('slave_id');
            $table->string('location_tag')->nullable();
            $table->foreignId('gateway_id')->constrained()->onDelete('cascade');
            $table->timestamps();
        });
    }
};