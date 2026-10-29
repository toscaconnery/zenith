<?php

// FisheryFeed.php model

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['name', 'type', 'weight'])]
class FisheryFeed extends Model
{
    use SoftDeletes;

    /**
     * Get the expenses associated with the fishery feed.
     *
     * @return HasMany<FisheryExpense, $this>
     */
    public function expenses()
    {
        return $this->hasMany(FisheryExpense::class, 'feed_id');
    }
}
