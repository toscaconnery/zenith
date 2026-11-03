<?php

// FisheryPoolCycle.php model

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['pool_id', 'user_id', 'label', 'seed_date', 'seed_count', 'seed_price', 'feed_target', 'status', 'end_date'])]
class FisheryPoolCycle extends Model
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
            'seed_date' => 'date',
            'seed_price' => 'decimal:2',
            'feed_target' => 'decimal:2',
            'end_date' => 'date',
        ];
    }

    /**
     * Get the fishery pool that the cycle belongs to.
     *
     * @return BelongsTo<FisheryPool, $this>
     */
    public function pool()
    {
        return $this->belongsTo(FisheryPool::class, 'pool_id');
    }

    /**
     * Get the user that the cycle belongs to.
     *
     * @return BelongsTo<User, $this>
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Get the expenses for the pool cycle.
     *
     * @return HasMany<FisheryExpense, $this>
     */
    public function expenses()
    {
        return $this->hasMany(FisheryExpense::class, 'pool_cycle_id');
    }

    /**
     * Get the harvests for the pool cycle.
     *
     * @return HasMany<FisheryHarvest, $this>
     */
    public function harvests(): HasMany
    {
        return $this->hasMany(FisheryHarvest::class, 'pool_cycle_id');
    }

    /**
     * Get the harvests for the pool cycle.
     *
     * @return HasMany<FisheryHarvestItem, $this>
     */
    public function harvestItems()
    {
        return $this->hasMany(FisheryHarvestItem::class, 'pool_cycle_id');
    }

    /**
     * Get the period cycle records that reference this pool cycle.
     *
     * @return HasMany<FisheryPeriodCycle, $this>
     */
    public function periodCycles()
    {
        return $this->hasMany(FisheryPeriodCycle::class, 'pool_cycle_id');
    }
}
