<?php

// FisheryPeriodCycle.php model

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FisheryPeriodCycle extends Model
{
    // Override explicit table name if convention looks for plural 'fishery_period_cycles'
    protected $table = 'fishery_period_cycle';

    protected $fillable = [
        'pool_cycle_id',
        'period_id',
    ];

    /**
     * Get the period that belongs to this period cycle.
     */
    public function period(): BelongsTo
    {
        return $this->belongsTo(FisheryPeriod::class, 'period_id');
    }

    /**
     * Get the pool cycle that belongs to this period cycle.
     */
    public function poolCycle(): BelongsTo
    {
        return $this->belongsTo(FisheryPoolCycle::class, 'pool_cycle_id');
    }
}
