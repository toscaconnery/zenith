<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['pool_cycle_id', 'adult_price', 'smoked_price', 'transfer_price'])]
class FisheryHarvest extends Model
{
    use SoftDeletes;

    /**
     * Get the pool cycle that the harvest belongs to.
     *
     * @return BelongsTo<FisheryPoolCycle, $this>
     */
    public function poolCycle()
    {
        return $this->belongsTo(FisheryPoolCycle::class, 'pool_cycle_id');
    }

    /**
     * Get the harvest items associated with the harvest.
     *
     * @return HasMany<FisheryHarvestItem, $this>
     */
    public function harvestItems()
    {
        return $this->hasMany(FisheryHarvestItem::class, 'harvest_id');
    }
}
