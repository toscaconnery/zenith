<?php

// FisheryHarvest.php model

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'pool_cycle_id',
    'price',
    'scale',
    'label',
])]
class FisheryHarvest extends Model
{
    use SoftDeletes;

    /**
     * Get the pool cycle that the harvest belongs to.
     *
     * @return BelongsTo<FisheryPoolCycle, $this>
     */
    public function poolCycle(): BelongsTo
    {
        return $this->belongsTo(FisheryPoolCycle::class, 'pool_cycle_id');
    }

    /**
     * Get the harvest items associated with the harvest.
     *
     * @return HasMany<FisheryHarvestItem, $this>
     */
    public function harvestItems(): HasMany
    {
        return $this->hasMany(FisheryHarvestItem::class, 'harvest_id');
    }
}
