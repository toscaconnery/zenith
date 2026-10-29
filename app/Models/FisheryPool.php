<?php

// FisheryPool.php model

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['name', 'user_id', 'status'])]
class FisheryPool extends Model
{
    use SoftDeletes;

    /**
     * Get the user that owns the fishery pool.
     *
     * @return BelongsTo<User, $this>
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Get the pool cycles for the fishery pool.
     *
     * @return HasMany<FisheryPoolCycle, $this>
     */
    public function poolCycles()
    {
        return $this->hasMany(FisheryPoolCycle::class, 'pool_id');
    }
}
