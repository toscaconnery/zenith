<?php
// FisheryHarvest.php model
namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['pool_cycle_id', 'category', 'harvest_date', 'name', 'scale_count', 'extra_kg', 'price_per_kg'])]
class FisheryHarvest extends Model
{
    use SoftDeletes;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'harvest_date' => 'date',
        ];
    }

    /**
     * Get the pool cycle that the harvest belongs to.
     *
     * @return BelongsTo<FisheryPoolCycle, $this>
     */
    public function poolCycle()
    {
        return $this->belongsTo(FisheryPoolCycle::class, 'pool_cycle_id');
    }
}
