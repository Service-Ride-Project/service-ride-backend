<?php

use App\Enums\PickupTrackingStatus;
use App\Enums\StockItemStatus;
use App\Enums\StockMovementType;
use App\Models\Booking;
use App\Models\BookingEstimate;
use App\Models\BookingEstimateItem;
use App\Models\BookingPickup;
use App\Models\BookingPickupTracking;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\MarketplaceListing;
use App\Models\MarketplaceOrder;
use App\Models\Mitra;
use App\Models\Partshop;
use App\Models\Product;
use App\Models\StockItem;
use App\Models\StockMovement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

it('uses uuid version 7 for primary keys', function () {
    $mitra = Mitra::factory()->create();
    $booking = Booking::factory()->create();

    expect(Str::isUuid($mitra->id, 7))->toBeTrue()
        ->and(Str::isUuid($booking->id, 7))->toBeTrue()
        ->and(Str::isUuid($booking->user_id, 7))->toBeTrue();
});

it('relates a booking to its latest estimate and estimate items', function () {
    $booking = Booking::factory()->create();
    $estimate = BookingEstimate::factory()->create(['booking_id' => $booking->id]);
    $item = BookingEstimateItem::factory()->part()->create([
        'booking_estimate_id' => $estimate->id,
    ]);

    expect($booking->latestEstimate->is($estimate))->toBeTrue()
        ->and($estimate->items()->count())->toBe(1)
        ->and($item->estimate->is($estimate))->toBeTrue();
});

it('tracks held stock through a booking estimate item', function () {
    $item = BookingEstimateItem::factory()->part()->create();

    $stockItem = StockItem::factory()->create([
        'status' => StockItemStatus::Held,
        'reference_type' => 'booking_estimate_item',
        'reference_id' => $item->id,
        'allocated_at' => now(),
    ]);

    $movement = StockMovement::factory()->create([
        'warehouse_id' => $stockItem->warehouse_id,
        'product_id' => $stockItem->product_id,
        'stock_item_id' => $stockItem->id,
        'type' => StockMovementType::Hold,
        'reference_type' => 'booking_estimate_item',
        'reference_id' => $item->id,
    ]);

    expect($stockItem->reference->is($item))->toBeTrue()
        ->and($item->stockItems()->count())->toBe(1)
        ->and($movement->reference->is($item))->toBeTrue();
});

it('resolves the polymorphic buyer and seller of a marketplace order', function () {
    $partshop = Partshop::factory()->create();
    $mitra = Mitra::factory()->create();
    $product = Product::factory()->create();

    $listing = MarketplaceListing::factory()->create([
        'product_id' => $product->id,
        'seller_type' => 'mitra',
        'seller_id' => $mitra->id,
    ]);

    $order = MarketplaceOrder::factory()->create([
        'seller_type' => 'partshop',
        'seller_id' => $partshop->id,
        'subtotal' => $listing->price,
        'total' => $listing->price,
    ]);

    expect($order->seller->is($partshop))->toBeTrue()
        ->and($order->buyer)->not->toBeNull()
        ->and($listing->product->is($product))->toBeTrue();
});

it('stores marketplace listings inside a cart', function () {
    $cart = Cart::factory()->create();
    $listing = MarketplaceListing::factory()->create();

    $item = CartItem::factory()->create([
        'cart_id' => $cart->id,
        'marketplace_listing_id' => $listing->id,
        'quantity' => 2,
    ]);

    expect($cart->items()->count())->toBe(1)
        ->and($cart->owner)->not->toBeNull()
        ->and($item->listing->is($listing))->toBeTrue()
        ->and($item->quantity)->toBe(2);
});

it('records driver position history for a pickup trip', function () {
    $pickup = BookingPickup::factory()->create();

    $tracking = BookingPickupTracking::factory()->create([
        'booking_pickup_id' => $pickup->id,
        'status' => PickupTrackingStatus::EnRoute,
        'latitude' => -6.9160000,
        'longitude' => 107.6080000,
    ]);

    expect($pickup->trackings()->count())->toBe(1)
        ->and($tracking->pickup->is($pickup))->toBeTrue()
        ->and($tracking->status)->toBe(PickupTrackingStatus::EnRoute);
});
