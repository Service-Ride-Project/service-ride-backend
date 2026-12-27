<?php

namespace Database\Seeders;

use App\Enums\EmployeeBusinessEnum;
use App\Enums\CheckoutResultEnum;
use App\Enums\OrderShopStatusEnum;
use App\Enums\UserAccountRoleEnum;
use App\Enums\UserStatusEnum;
use App\Models\Businesses;
use App\Models\Category;
use App\Models\Courier;
use App\Models\Discount;
use App\Models\EmployeeBusiness;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\UserAddress;
use App\Models\Wallet;
use App\Services\CartService;
use App\Services\OrderInvoiceService;
use App\Services\OrderService;
use App\Services\WalletService;
use Illuminate\Database\Seeder;

/**
 * Demo accounts, businesses, catalogue and orders covering every lifecycle
 * state, for exercising the API by hand or in tests.
 *
 * Runs only in the local and testing environments and refuses to run twice.
 * Every demo account uses the password "password" and an email under the
 * demo.test domain. Orders are created through the same services the API
 * uses, so the seeded stock, wallet and invoice rows match real traffic.
 */
class DemoMarketplaceSeeder extends Seeder
{
    /** Email domain of every demo account. */
    public const DOMAIN = 'demo.test';

    /**
     * Seed the demo accounts, catalogue and orders.
     *
     * @return void
     */
    public function run(): void
    {
        if (! in_array(app()->environment(), ['local', 'testing'], true)) {
            $this->command?->warn('DemoMarketplaceSeeder skipped: only runs in the local environment.');

            return;
        }

        if (User::query()->where('email', 'like', '%@'.self::DOMAIN)->exists()) {
            $this->command?->warn('DemoMarketplaceSeeder skipped: demo accounts already exist.');

            return;
        }

        $couriers = $this->couriers();
        $category = $this->category();
        $this->discounts();

        $shops = $this->businesses($category);
        $buyer = $this->shopper('buyer', 10000000, true);
        $this->shopper('buyer2', 0, true);
        $this->shopper('unverified', 1000000, false);
        $this->shopper('noaddress', 5000000, true, withAddress: false);
        $this->shopper('blocked', 0, true, status: UserStatusEnum::Blocked);
        $this->superAdmin();

        $this->orders($buyer, $shops, $couriers);

        // Queued invoice jobs do not run without a worker, so file them now.
        $invoices = app(OrderInvoiceService::class);
        Order::query()->get()->each(fn (Order $order) => $invoices->generate($order));
    }

    /**
     * Two active couriers and one switched off so checkout can show it is refused.
     *
     * @return array<string, Courier> Keyed by a short name for the orders.
     */
    private function couriers(): array
    {
        return [
            'hemat' => Courier::query()->create(['name' => 'Kurir Hemat', 'price_per_kg' => 5000, 'price_per_km' => 2000, 'is_active' => true]),
            'cepat' => Courier::query()->create(['name' => 'Kurir Cepat', 'price_per_kg' => 9000, 'price_per_km' => 3500, 'is_active' => true]),
            'nonaktif' => Courier::query()->create(['name' => 'Kurir Nonaktif', 'price_per_kg' => 4000, 'price_per_km' => 1500, 'is_active' => false]),
        ];
    }

    /**
     * Global category used by every demo product.
     *
     * @return Category The category row.
     */
    private function category(): Category
    {
        return Category::query()->create([
            'name' => 'Suku Cadang',
            'slug' => 'suku-cadang-demo',
            'description' => 'Demo category for seeded products.',
        ]);
    }

    /**
     * Discount codes covering a usable percentage, a fixed amount, a minimum
     * purchase that is hard to reach, an expired code and an exhausted quota.
     *
     * @return void
     */
    private function discounts(): void
    {
        Discount::factory()->create(['name' => 'Selamat datang 10%', 'code' => 'WELCOME10']);
        Discount::factory()->fixed()->create(['name' => 'Potongan 25 ribu', 'code' => 'HEMAT25K', 'min_purchase' => 100000]);
        Discount::factory()->create(['name' => 'Syarat besar', 'code' => 'BESAR', 'min_purchase' => 10000000]);
        Discount::factory()->expired()->create(['name' => 'Sudah lewat', 'code' => 'EXPIRED']);
        Discount::factory()->exhausted()->create(['name' => 'Kuota habis', 'code' => 'HABIS']);
    }

    /**
     * Businesses in each state: active with a full catalogue, a team with a
     * warehouse and mechanic, a new shop without products, a shop whose owner
     * is not verified, a blocked owner, and one owner in two businesses.
     *
     * @param Category $category Category assigned to every product.
     * @return array<string, Businesses> Keyed by a short name for the orders.
     */
    private function businesses(Category $category): array
    {
        $bengkel = $this->business('bengkel-maju-jaya', 'Bengkel Maju Jaya', -6.9147, 107.6098);
        $this->product($bengkel, $category, 'Oli Mesin 5W-30', 'oli-5w30', 95000, 40);
        $this->product($bengkel, $category, 'Filter Udara', 'filter-udara', 65000, 25);
        $this->product($bengkel, $category, 'Kampas Rem Depan', 'kampas-rem', 185000, 12, used: true);
        $this->product($bengkel, $category, 'Busi Iridium', 'busi-iridium', 42000, 0);
        $this->product($bengkel, $category, 'Aki Kering Draft', 'aki-draft', 450000, 10, status: 'draft');
        $this->product($bengkel, $category, 'Lampu Lama', 'lampu-lama', 30000, 5, status: 'archived');
        $this->variantProduct($bengkel, $category);

        $sejahtera = $this->business('ban-sejahtera', 'Ban Sejahtera', -6.9220, 107.6066);
        $this->product($sejahtera, $category, 'Ban Tubeless 185/65', 'ban-185', 480000, 30);
        $this->product($sejahtera, $category, 'Velg Racing 15 inci', 'velg-15', 720000, 6);

        $baru = $this->business('toko-baru', 'Toko Baru', -6.9300, 107.6200);
        $this->member($baru, 'owner-unverified', EmployeeBusinessEnum::Owner, unverified: true);

        $diblokir = $this->business('toko-diblokir', 'Toko Diblokir', -6.9000, 107.6300);
        $this->product($diblokir, $category, 'Produk Tersisa', 'produk-tersisa', 99000, 8);
        $this->member($diblokir, 'owner-blocked', EmployeeBusinessEnum::Owner, blocked: true);

        $this->member($bengkel, 'owner-bengkel', EmployeeBusinessEnum::Owner);
        $this->member($bengkel, 'warehouse', EmployeeBusinessEnum::Warehouse);
        $this->member($bengkel, 'mechanic', EmployeeBusinessEnum::Mechanic);
        $this->member($sejahtera, 'ban-owner', EmployeeBusinessEnum::Owner);

        $multi = $this->user('multi-owner', UserAccountRoleEnum::Business);
        EmployeeBusiness::query()->create(['user_id' => $multi->id, 'businesses_id' => $bengkel->id, 'role' => EmployeeBusinessEnum::Operations]);
        EmployeeBusiness::query()->create(['user_id' => $multi->id, 'businesses_id' => $sejahtera->id, 'role' => EmployeeBusinessEnum::Owner]);

        return [
            'bengkel' => $bengkel,
            'sejahtera' => $sejahtera,
        ];
    }

    /**
     * Orders in each lifecycle state for the main buyer, made through checkout
     * and then moved by the businesses and the buyer.
     *
     * @param User $buyer Shopper who places every order.
     * @param array<string, Businesses> $shops Businesses from businesses().
     * @param array<string, Courier> $couriers Couriers from couriers().
     * @return void
     */
    private function orders(User $buyer, array $shops, array $couriers): void
    {
        $cart = app(CartService::class);
        $orders = app(OrderService::class);
        $address = UserAddress::query()->where('user_id', $buyer->id)->firstOrFail();

        $place = function (array $lines, array $shipments, array $codes = []) use ($cart, $orders, $buyer, $address): Order {
            $cart->clear($buyer);
            foreach ($lines as [$productId, $variantId, $quantity]) {
                $cart->add($buyer, $productId, $variantId, $quantity);
            }
            $result = $orders->checkout($buyer, $address->id, $shipments, $codes);

            if ($result['status'] !== CheckoutResultEnum::Ok) {
                throw new \RuntimeException('Demo checkout refused: '.$result['status']->name);
            }

            return $result['order'];
        };

        $bengkelOil = Product::query()->where('slug', 'oli-5w30')->firstOrFail();
        $bengkelFilter = Product::query()->where('slug', 'filter-udara')->firstOrFail();
        $sejahteraTire = Product::query()->where('slug', 'ban-185')->firstOrFail();
        $sejahteraRim = Product::query()->where('slug', 'velg-15')->firstOrFail();

        // Paid, waiting for the seller to pack.
        $place([[$bengkelOil->id, null, 2]], [['business_id' => $shops['bengkel']->id, 'courier_id' => $couriers['hemat']->id]], ['WELCOME10']);

        // Processing: the seller packed the slice.
        $processing = $place([[$sejahteraTire->id, null, 1]], [['business_id' => $shops['sejahtera']->id, 'courier_id' => $couriers['cepat']->id]]);
        $this->advance($processing, $shops['sejahtera'], OrderShopStatusEnum::Packed);

        // Delivered, awaiting the buyer's confirmation.
        $delivered = $place([[$bengkelFilter->id, null, 1]], [['business_id' => $shops['bengkel']->id, 'courier_id' => $couriers['hemat']->id]]);
        $this->deliver($delivered, $shops['bengkel']);

        // Completed: delivered and confirmed by the buyer.
        $completed = $place([[$sejahteraRim->id, null, 1]], [['business_id' => $shops['sejahtera']->id, 'courier_id' => null]], ['HEMAT25K']);
        $this->deliver($completed, $shops['sejahtera']);
        $orders->confirmReceipt($completed->refresh());

        // Refunded: the buyer cancelled before any shipment and got the money back.
        $cancelled = $place([[$bengkelOil->id, null, 1]], [['business_id' => $shops['bengkel']->id, 'courier_id' => null]]);
        $orders->cancel($cancelled->refresh());

        // Two shops in one order, only the first delivered: still Processing.
        $split = $place(
            [[$bengkelFilter->id, null, 1], [$sejahteraTire->id, null, 1]],
            [
                ['business_id' => $shops['bengkel']->id, 'courier_id' => $couriers['hemat']->id],
                ['business_id' => $shops['sejahtera']->id, 'courier_id' => $couriers['cepat']->id],
            ],
        );
        $this->deliver($split, $shops['bengkel']);

        // Variant product: one purchase of the active variant.
        $variant = ProductVariant::query()->where('is_active', true)->firstOrFail();
        $place([[$variant->product_id, $variant->id, 1]], [['business_id' => $shops['bengkel']->id, 'courier_id' => $couriers['hemat']->id]]);
    }

    /**
     * Create a business with its own slug and location.
     *
     * @param string $slug URL slug of the business.
     * @param string $name Display name.
     * @param float $latitude Latitude of the business address.
     * @param float $longitude Longitude of the business address.
     * @return Businesses The created business.
     */
    private function business(string $slug, string $name, float $latitude, float $longitude): Businesses
    {
        return Businesses::factory()->create([
            'slug' => $slug,
            'name' => $name,
            'latitude' => $latitude,
            'longitude' => $longitude,
        ]);
    }

    /**
     * Create a product of a business. A used item gets a compare-at price.
     *
     * @param Businesses $business Seller of the product.
     * @param Category $category Category of the product.
     * @param string $name Display name.
     * @param string $slug Unique product slug.
     * @param int $price Price in rupiah.
     * @param int $stock Units in stock; 0 makes the product out of stock.
     * @param bool $used Whether the item is used.
     * @param string|null $status Override of the status: draft, archived or null for active.
     * @return Product The created product.
     */
    private function product(Businesses $business, Category $category, string $name, string $slug, int $price, int $stock, bool $used = false, ?string $status = null): Product
    {
        $factory = Product::factory();
        $factory = match ($status) {
            'draft' => $factory->draft(),
            'archived' => $factory->archived(),
            default => $factory,
        };
        if ($used) {
            $factory = $factory->used();
        }

        return $factory->create([
            'business_id' => $business->id,
            'category_id' => $category->id,
            'name' => $name,
            'slug' => $slug,
            'sku' => strtoupper($slug),
            'price' => $price,
            'stock' => $stock,
        ]);
    }

    /**
     * A product sold in two variants, one of them inactive.
     *
     * @param Businesses $business Seller of the product.
     * @param Category $category Category of the product.
     * @return void
     */
    private function variantProduct(Businesses $business, Category $category): void
    {
        $product = Product::factory()->withVariants()->create([
            'business_id' => $business->id,
            'category_id' => $category->id,
            'name' => 'Helm Full Face',
            'slug' => 'helm-full-face',
            'sku' => 'HELM-FF',
            'price' => 350000,
            'stock' => 0,
        ]);
        ProductVariant::factory()->create(['product_id' => $product->id, 'sku' => 'HELM-FF-HITAM', 'label' => 'Hitam', 'price' => 350000, 'stock' => 6]);
        ProductVariant::factory()->inactive()->create(['product_id' => $product->id, 'sku' => 'HELM-FF-MERAH', 'label' => 'Merah', 'price' => 360000, 'stock' => 4]);
    }

    /**
     * Create a shopper with an optional address and wallet balance.
     *
     * @param string $key Local part of the demo email.
     * @param int $balance Wallet balance in rupiah.
     * @param bool $verified Whether the email is confirmed.
     * @param bool $withAddress Whether the account has a delivery address near the shops.
     * @param UserStatusEnum|null $status Status override; null keeps the factory default.
     * @return User The created shopper.
     */
    private function shopper(string $key, int $balance, bool $verified, bool $withAddress = true, ?UserStatusEnum $status = null): User
    {
        $user = $this->user($key, UserAccountRoleEnum::User, unverified: ! $verified, status: $status);

        if ($withAddress) {
            UserAddress::factory()->create(['user_id' => $user->id, 'name' => 'Rumah', 'latitude' => -6.9150, 'longitude' => 107.6120]);
        }

        if ($balance > 0) {
            $wallet = app(WalletService::class)->ensureUserWallet($user);
            Wallet::query()->whereKey($wallet->id)->update(['balance' => $balance]);
        }

        return $user;
    }

    /**
     * Create the platform staff account.
     *
     * @return User The created super admin.
     */
    private function superAdmin(): User
    {
        return $this->user('superadmin', UserAccountRoleEnum::SuperAdmin);
    }

    /**
     * Create a demo account with the given role and state.
     *
     * @param string $key Local part of the demo email.
     * @param UserAccountRoleEnum $role Account role.
     * @param bool $unverified Whether the email is left unconfirmed.
     * @param UserStatusEnum|null $status Status override; null keeps the factory default.
     * @return User The created account.
     */
    private function user(string $key, UserAccountRoleEnum $role, bool $unverified = false, ?UserStatusEnum $status = null): User
    {
        $factory = User::factory();
        $factory = match ($role) {
            UserAccountRoleEnum::Business => $factory->business(),
            UserAccountRoleEnum::SuperAdmin => $factory->superAdmin(),
            default => $factory,
        };
        if ($unverified) {
            $factory = $factory->unverified();
        }
        if ($status === UserStatusEnum::Blocked) {
            $factory = $factory->blocked();
        }

        return $factory->create([
            'name' => 'Demo '.ucfirst(str_replace('-', ' ', $key)),
            'email' => $key.'@'.self::DOMAIN,
        ]);
    }

    /**
     * Add a business account to a business with the given role.
     *
     * @param Businesses $business Business to join.
     * @param string $key Local part of the demo email.
     * @param EmployeeBusinessEnum $role Role inside the business.
     * @param bool $unverified Whether the account email is unconfirmed.
     * @param bool $blocked Whether the account is blocked.
     * @return void
     */
    private function member(Businesses $business, string $key, EmployeeBusinessEnum $role, bool $unverified = false, bool $blocked = false): void
    {
        $user = $this->user($key, UserAccountRoleEnum::Business, unverified: $unverified, status: $blocked ? UserStatusEnum::Blocked : null);
        EmployeeBusiness::query()->create(['user_id' => $user->id, 'businesses_id' => $business->id, 'role' => $role]);
    }

    /**
     * Move one shop slice to the given stage with its business's owner acting.
     *
     * @param Order $order Order that contains the slice.
     * @param Businesses $business Business that owns the slice.
     * @param OrderShopStatusEnum $target Stage to reach, applied step by step until it is reached.
     * @return void
     */
    private function advance(Order $order, Businesses $business, OrderShopStatusEnum $target): void
    {
        $slice = $order->refresh()->shops()->where('business_id', $business->id)->firstOrFail();
        $staff = EmployeeBusiness::query()->where('businesses_id', $business->id)->where('role', EmployeeBusinessEnum::Owner)->firstOrFail()->user;

        $stages = [OrderShopStatusEnum::Packed, OrderShopStatusEnum::Shipped, OrderShopStatusEnum::Delivered];
        foreach ($stages as $stage) {
            if ($slice->refresh()->status->value >= $stage->value) {
                continue;
            }
            app(OrderService::class)->advanceShop($slice, $stage, $staff);
            if ($stage === $target) {
                return;
            }
        }
    }

    /**
     * Ship a business's slice all the way to delivered.
     *
     * @param Order $order Order that contains the slice.
     * @param Businesses $business Business that owns the slice.
     * @return void
     */
    private function deliver(Order $order, Businesses $business): void
    {
        $this->advance($order, $business, OrderShopStatusEnum::Delivered);
    }
}
