<?php

// FisheryPool.php model

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['name', 'status'])]
class FisheryPool extends Model
{
    use SoftDeletes;

    /**
     * Get the users that manage this fishery pool.
     *
     * @return BelongsToMany<User, $this>
     */
    public function users()
    {
        return $this->belongsToMany(User::class, 'fishery_pool_user', 'pool_id', 'user_id');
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
