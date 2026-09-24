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
        Schema::create('fishery_harvests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pool_cycle_id')->constrained('fishery_pool_cycles');
            $table->integer('adult_price')->default(0);
            $table->integer('smoked_price')->default(0);
            $table->integer('transfer_price')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fishery_harvests');
    }
};
