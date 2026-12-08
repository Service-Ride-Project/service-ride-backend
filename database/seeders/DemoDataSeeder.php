<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    /**
     * Seed the demo data in dependency order.
     */
    public function run(): void
    {
        $this->call([
            MitraSeeder::class,
            DemoUserSeeder::class,
            BrandSeeder::class,
            ProductCategorySeeder::class,
            PartshopSeeder::class,
            ProductSeeder::class,
            ProductVehicleCompatibilitySeeder::class,
            WarehouseSeeder::class,
            StockItemSeeder::class,
            StockMovementSeeder::class,
            PromotionSeeder::class,
            VehicleSeeder::class,
            MitraServiceSeeder::class,
            BookingSeeder::class,
            BookingStatusHistorySeeder::class,
            BookingPickupSeeder::class,
            BookingPickupTrackingSeeder::class,
            BookingEstimateSeeder::class,
            BookingEstimateItemSeeder::class,
            MarketplaceListingSeeder::class,
            MarketplaceOrderSeeder::class,
            MarketplaceOrderItemSeeder::class,
            InvoiceSeeder::class,
            PaymentSeeder::class,
            CartSeeder::class,
            CartItemSeeder::class,
        ]);
    }
}
