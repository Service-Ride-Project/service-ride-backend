<?php

namespace App\Models;

use App\Enums\GenderEnum;
use App\Enums\UserRoleEnum;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Passport\Contracts\OAuthenticatable;
use Laravel\Passport\HasApiTokens;

/**
 * Platform account: regular user, business member or Service Ride staff.
 *
 * @property-read \App\Enums\UserRoleEnum $role
 * @property-read int|null $business_id
 */
class User extends Authenticatable implements OAuthenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $guarded = ['id'];
    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'birthday' => 'date',
            'gender' => GenderEnum::class,
            'password' => 'hashed',
            'role' => UserRoleEnum::class,
        ];
    }

    /**
     * The business this account is a member of, or null for user and super admin accounts.
     *
     * @return BelongsTo<Businesses, $this>
     */
    public function business(): BelongsTo
    {
        return $this->belongsTo(Businesses::class);
    }
}
