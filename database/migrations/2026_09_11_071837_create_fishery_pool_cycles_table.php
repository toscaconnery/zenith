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
        Schema::create('fishery_pool_cycles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pool_id')->constrained('fishery_pools');
            $table->foreignId('user_id')->constrained('users');
            $table->string('label', 100)->nullable()->comment('mis. "Periode II"');
            $table->date('seed_date')->nullable()->comment('tgl masuk bibit');
            $table->unsignedInteger('seed_count')->nullable()->comment('jumlah bibit (ekor)');
            $table->decimal('seed_price', 12, 2)->nullable();
            $table->enum('status', ['ongoing', 'partial_harvest', 'finished'])->default('ongoing');
            $table->date('end_date')->nullable();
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
        Schema::dropIfExists('fishery_pool_cycles');
    }
};
