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
        Schema::table('devices', function (Blueprint $table) {
            $table->enum('status', ['unknown', 'online', 'offline'])->default('unknown')->after('type');
            $table->timestamp('last_seen_at')->nullable()->after('status');
            $table->text('error_message')->nullable()->after('last_seen_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            $table->dropColumn(['status', 'last_seen_at', 'error_message']);
        });
    }
};
