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
            // Drop the unique composite index first
            $table->dropUnique(['gateway_id', 'server_id']);
            // Drop the server_id index
            $table->dropIndex(['server_id']);
            // Drop the server_id column
            $table->dropColumn('server_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('devices', function (Blueprint $table) {
            // Re-add the server_id column
            $table->integer('server_id')->after('type');
            // Re-add the server_id index
            $table->index('server_id');
            // Re-add the unique composite index
            $table->unique(['gateway_id', 'server_id']);
        });
    }
};
