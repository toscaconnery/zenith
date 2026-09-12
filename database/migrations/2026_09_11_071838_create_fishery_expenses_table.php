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
        Schema::create('fishery_expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pool_cycle_id')->constrained('fishery_pool_cycles');
            $table->enum('category', ['bibit', 'pakan', 'umum']);
            $table->foreignId('feed_id')->nullable()->constrained('fishery_feeds');
            $table->string('description', 255)->comment('Uraian');
            $table->date('expense_date')->nullable();
            $table->decimal('volume', 12, 1)->default(0);
            $table->string('unit', 20)->nullable()->comment('OH, Ekor, Bks, Kg, Sak, Bulan, Trip');
            $table->decimal('unit_price', 12, 0)->default(0);
            $table->decimal('amount', 14, 1)->default(0)->comment('Jumlah');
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
        Schema::dropIfExists('fishery_expenses');
    }
};
