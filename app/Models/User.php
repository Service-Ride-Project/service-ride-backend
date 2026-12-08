<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'phone_number', 'password', 'role', 'status', 'mitra_id'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasUuids, Notifiable;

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
            'role' => UserRole::class,
            'status' => UserStatus::class,
        ];
    }

    /**
     * Get the mitra this account belongs to.
     *
     * @return BelongsTo<Mitra, $this>
     */
    public function mitra(): BelongsTo
    {
        return $this->belongsTo(Mitra::class);
    }

    /**
     * Get the devices registered by this account.
     *
     * @return HasMany<Device, $this>
     */
    public function devices(): HasMany
    {
        return $this->hasMany(Device::class);
    }

    /**
     * Get the refresh tokens issued to this account.
     *
     * @return HasMany<RefreshToken, $this>
     */
    public function refreshTokens(): HasMany
    {
        return $this->hasMany(RefreshToken::class);
    }

    /**
     * Get the email verification OTP codes for this account.
     *
     * @return HasMany<EmailVerificationOtp, $this>
     */
    public function emailVerificationOtps(): HasMany
    {
        return $this->hasMany(EmailVerificationOtp::class);
    }

    /**
     * Get the password reset OTP codes for this account.
     *
     * @return HasMany<PasswordResetOtp, $this>
     */
    public function passwordResetOtps(): HasMany
    {
        return $this->hasMany(PasswordResetOtp::class);
    }

    /**
     * Get the vehicles owned by this account.
     *
     * @return HasMany<Vehicle, $this>
     */
    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class);
    }

    /**
     * Get the bookings made by this account.
     *
     * @return HasMany<Booking, $this>
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /**
     * Get the marketplace orders placed by this account.
     *
     * @return MorphMany<MarketplaceOrder, $this>
     */
    public function marketplaceOrders(): MorphMany
    {
        return $this->morphMany(MarketplaceOrder::class, 'buyer');
    }

    /**
     * Get the marketplace cart owned by this account.
     *
     * @return MorphMany<Cart, $this>
     */
    public function carts(): MorphMany
    {
        return $this->morphMany(Cart::class, 'owner');
    }

    /**
     * Get the pickup tracking points reported by this driver.
     *
     * @return HasMany<BookingPickupTracking, $this>
     */
    public function pickupTrackings(): HasMany
    {
        return $this->hasMany(BookingPickupTracking::class, 'driver_id');
    }
}
