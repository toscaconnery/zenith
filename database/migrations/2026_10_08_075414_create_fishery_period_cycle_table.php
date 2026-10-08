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
        Schema::create('fishery_period_cycle', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pool_cycle_id')->constrained('fishery_pool_cycles');
            $table->foreignId('period_id')->constrained('fishery_periods');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fishery_period_cycle');
    }
};
