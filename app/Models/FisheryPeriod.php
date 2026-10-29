<?php

// FisheryPeriod.php model

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class FisheryPeriod extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'label',
    ];

    /**
     * Get all period cycle records for this period.
     */
    public function periodCycles(): HasMany
    {
        return $table = $this->hasMany(FisheryPeriodCycle::class, 'period_id');
    }

    /**
     * Directly access associated pool cycles through the pivot table.
     */
    public function poolCycles(): BelongsToMany
    {
        return $this->belongsToMany(
            FisheryPoolCycle::class,
            'fishery_period_cycle',
            'period_id',
            'pool_cycle_id'
        )->withTimestamps();
    }
}
