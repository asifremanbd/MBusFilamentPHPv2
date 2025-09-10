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
        // Drop existing gateways table and recreate with MVP fields
        Schema::dropIfExists('gateways');
        
        Schema::create('gateways', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->onDelete('cascade');
            $table->string('name');
            $table->string('ip_host');
            $table->integer('port')->default(502);
            $table->enum('status', ['online', 'offline'])->default('offline');
            $table->timestamps();
            
            $table->index(['site_id', 'status']);
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('gateways');
        
        // Recreate original gateways table structure
        Schema::create('gateways', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('fixed_ip');
            $table->string('sim_number')->nullable();
            $table->integer('gsm_signal')->nullable();
            $table->string('gnss_location')->nullable();
            $table->timestamps();
        });
    }
};