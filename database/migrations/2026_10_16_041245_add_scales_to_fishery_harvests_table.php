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
        Schema::table('fishery_harvests', function (Blueprint $table) {
            $table->integer('adult_scale')->default(0);
            $table->integer('smoked_scale')->default(0);
            $table->integer('transfer_scale')->default(0);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('fishery_harvests', function (Blueprint $table) {
            $table->dropColumn([
                'adult_scale',
                'smoked_scale',
                'transfer_scale',
            ]);
        });
    }
};
