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
        // Remove the single-owner user_id from fishery_pools
        Schema::table('fishery_pools', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropColumn('user_id');
        });

        // Many-to-many pool-user association
        Schema::create('fishery_pool_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pool_id')->constrained('fishery_pools')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['pool_id', 'user_id']);
        });

        Schema::table('fishery_pool_cycles', function (Blueprint $table) {
            // Drop first if a FK constraint exists on user_id (standard Laravel naming)
            $table->dropForeign(['user_id']);
            $table->dropColumn('user_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fishery_pool_user');

        Schema::table('fishery_pools', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
        });

        Schema::table('fishery_pool_cycles', function (Blueprint $table) {
            $table->foreignId('user_id')->after('pool_id')->constrained();
        });
    }
};
