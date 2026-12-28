<?php

// User.php model

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Mail\PasswordResetEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Send the password reset notification using the custom mailable.
     */
    public function sendPasswordResetNotification($token): void
    {
        Mail::to($this->email)->send(new PasswordResetEmail($this, $token));
    }

    /**
     * Get the fishery pools that belong to the user.
     *
     * @return BelongsToMany<FisheryPool, $this>
     */
    public function fisheryPools()
    {
        return $this->belongsToMany(FisheryPool::class, 'fishery_pool_user', 'user_id', 'pool_id');
    }

    /**
     * Get the fishery pool cycles that belong to the user.
     *
     * @return HasMany<FisheryPoolCycle, $this>
     */
    // public function fisheryPoolCycles()
    // {
    //     return $this->hasMany(FisheryPoolCycle::class, 'pool_id');
    // }
    public function fisheryPoolCycles()
    {
        return FisheryPoolCycle::whereIn(
            'pool_id',
            $this->fisheryPools()->pluck('fishery_pools.id')
        );
    }
}
