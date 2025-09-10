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
        Schema::create('alert_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('alert_rule_id')->constrained()->onDelete('cascade');
            $table->foreignId('device_id')->nullable()->constrained()->onDelete('cascade');
            $table->string('severity'); // 'low', 'medium', 'high', 'critical'
            $table->string('message'); // Alert message
            $table->json('data')->nullable(); // Additional alert data
            $table->timestamp('triggered_at');
            $table->timestamp('resolved_at')->nullable();
            $table->boolean('is_resolved')->default(false);
            $table->timestamps();
            
            $table->index(['alert_rule_id', 'triggered_at']);
            $table->index(['device_id', 'triggered_at']);
            $table->index(['is_resolved', 'triggered_at']);
            $table->index('severity');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('alert_events');
    }
};