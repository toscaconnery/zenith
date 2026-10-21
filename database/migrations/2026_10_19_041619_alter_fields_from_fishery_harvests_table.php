
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $oldColumns = [
            'adult_price',
            'smoked_price',
            'transfer_price',
            'adult_scale',
            'smoked_scale',
            'transfer_scale',
        ];

        $columnsToDrop = array_filter(
            $oldColumns,
            fn ($column) => Schema::hasColumn('fishery_harvests', $column)
        );

        if (!empty($columnsToDrop)) {
            Schema::table('fishery_harvests', function (Blueprint $table) use ($columnsToDrop) {
                $table->dropColumn($columnsToDrop);
            });
        }

        Schema::table('fishery_harvests', function (Blueprint $table) {
            if (!Schema::hasColumn('fishery_harvests', 'label')) {
                $table->string('label', 100);
            }

            if (!Schema::hasColumn('fishery_harvests', 'price')) {
                $table->integer('price')->default(0);
            }

            if (!Schema::hasColumn('fishery_harvests', 'scale')) {
                $table->integer('scale')->default(0);
            }
        });
    }

    public function down(): void
    {
        Schema::table('fishery_harvests', function (Blueprint $table) {
            $table->integer('adult_price')->default(0);
            $table->integer('smoked_price')->default(0);
            $table->integer('transfer_price')->default(0);
            $table->integer('adult_scale')->default(0);
            $table->integer('smoked_scale')->default(0);
            $table->integer('transfer_scale')->default(0);

            $table->dropColumn(['label', 'price', 'scale']);
        });
    }
};
