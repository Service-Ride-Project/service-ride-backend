<?php

namespace App\Providers;

use App\Models\Booking;
use App\Models\BookingEstimate;
use App\Models\BookingEstimateItem;
use App\Models\MarketplaceOrder;
use App\Models\MarketplaceOrderItem;
use App\Models\Mitra;
use App\Models\Partshop;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Relation::enforceMorphMap([
            'user' => User::class,
            'mitra' => Mitra::class,
            'partshop' => Partshop::class,
            'booking' => Booking::class,
            'booking_estimate' => BookingEstimate::class,
            'booking_estimate_item' => BookingEstimateItem::class,
            'marketplace_order' => MarketplaceOrder::class,
            'marketplace_order_item' => MarketplaceOrderItem::class,
        ]);

        $this->configureRateLimiting();
    }

    /**
     * Configure the rate limiters used by the authentication routes.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('auth', fn (Request $request) => Limit::perMinute(20)->by($request->ip()));

        RateLimiter::for('otp', fn (Request $request) => Limit::perMinute(10)->by(
            Str::lower((string) $request->input('email')).'|'.$request->ip()
        ));
    }
}
