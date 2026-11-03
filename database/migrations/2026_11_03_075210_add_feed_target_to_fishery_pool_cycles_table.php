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
        Schema::table('fishery_pool_cycles', function (Blueprint $table) {
            $table->decimal('feed_target', 12, 2)->nullable()->after('seed_price')->comment('target konsumsi pakan (kg)');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('fishery_pool_cycles', function (Blueprint $table) {
            //
        });
    }
};
