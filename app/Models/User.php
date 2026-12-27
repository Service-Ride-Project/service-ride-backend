<?php

namespace App\Models;

use App\Enums\GenderEnum;
use App\Enums\UserAccountRoleEnum;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Passport\Contracts\OAuthenticatable;
use Laravel\Passport\HasApiTokens;

/**
 * Platform account: regular user, business staff account or Service Ride staff.
 *
 * @property-read \App\Enums\UserAccountRoleEnum $role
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
            'role' => UserAccountRoleEnum::class,
        ];
    }
}
