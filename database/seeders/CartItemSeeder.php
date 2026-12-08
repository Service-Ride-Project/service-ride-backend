<?php

namespace Database\Seeders;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\MarketplaceListing;
use App\Models\Mitra;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;

class CartItemSeeder extends Seeder
{
    /**
     * Seed an item inside the demo user's cart.
     */
    public function run(): void
    {
        $user = User::where('email', 'user@service-ride.test')->firstOrFail();
        $cart = Cart::where('owner_type', 'user')->where('owner_id', $user->id)->firstOrFail();
        $mitra = Mitra::where('business_name', 'Bengkel Service Ride Demo')->firstOrFail();
        $product = Product::where('sku', 'FLT-HON-BIZZ')->firstOrFail();

        $listing = MarketplaceListing::firstOrCreate(
            [
                'product_id' => $product->id,
                'seller_type' => 'mitra',
                'seller_id' => $mitra->id,
            ],
            [
                'price' => $product->price,
                'minimum_quantity' => 1,
                'is_active' => true,
            ],
        );

        CartItem::firstOrCreate(
            ['cart_id' => $cart->id, 'marketplace_listing_id' => $listing->id],
            ['quantity' => 2],
        );
    }
}
