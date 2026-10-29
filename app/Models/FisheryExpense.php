<?php

// FisheryExpense.php model

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['pool_cycle_id', 'category', 'feed_id', 'description', 'expense_date', 'volume', 'unit', 'unit_price', 'amount'])]
class FisheryExpense extends Model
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
            'expense_date' => 'date',
            'volume' => 'decimal:1',
            'unit_price' => 'decimal:0',
            'amount' => 'decimal:1',
        ];
    }

    /**
     * Get the pool cycle that the expense belongs to.
     *
     * @return BelongsTo<FisheryPoolCycle, $this>
     */
    public function poolCycle()
    {
        return $this->belongsTo(FisheryPoolCycle::class, 'pool_cycle_id');
    }

    /**
     * Get the feed that the expense is associated with.
     *
     * @return BelongsTo<FisheryFeed, $this>
     */
    public function feed()
    {
        return $this->belongsTo(FisheryFeed::class, 'feed_id');
    }
}
