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
            $table->enum('category', ['besar', 'salai', 'langsir']);
            $table->date('harvest_date');
            $table->string('name', 100);
            $table->integer('scale_count')->default(0)->comment('Jumlah Timbang (1 timbang = x kg)');
            $table->integer('extra_kg')->default(0)->comment('penggenap di luar timbangan');
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrentOnUpdate();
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
