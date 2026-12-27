<?php

namespace Tests\Feature;

use App\Enums\DiscountTypeEnum;
use App\Enums\EmployeeBusinessEnum;
use App\Models\Businesses;
use App\Models\Discount;
use App\Models\EmployeeBusiness;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\ClientRepository;
use Tests\TestCase;

/**
 * Discount CRUD on the business catalog routes, including code normalization
 * and the percentage ceiling against a stored type, on sqlite in-memory.
 */
class DiscountFlowTest extends TestCase
{
    use RefreshDatabase;

    private Businesses $business;

    private array $headers;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertNotNull(app(ClientRepository::class)->createPersonalAccessGrantClient('Test Personal Access Client'));

        $this->business = Businesses::create([
            'slug' => 'bengkit-diskon',
            'name' => 'Bengkit',
            'province_id' => 1,
            'city_id' => 2,
            'full_address' => 'Jl. Merdeka 1',
            'latitude' => -6.9,
            'longitude' => 107.6,
            'postal_code' => '40115',
        ]);

        $user = User::factory()->business()->create();
        EmployeeBusiness::create([
            'user_id' => $user->id,
            'businesses_id' => $this->business->id,
            'role' => EmployeeBusinessEnum::Warehouse,
        ]);

        $this->app['auth']->forgetGuards();
        $this->headers = ['Authorization' => 'Bearer '.$user->createToken('api')->accessToken];
    }

    private function create(array $overrides = []): Discount
    {
        return Discount::create(array_merge([
            'business_id' => $this->business->id,
            'name' => 'Obral Toko',
            'code' => 'OBRAL-TOKO',
            'type' => DiscountTypeEnum::Percent,
            'value' => 10,
            'min_purchase' => 0,
            'is_active' => true,
        ], $overrides));
    }

    public function test_percent_discount_is_created_with_normalized_code(): void
    {
        // Codes are stored uppercase and the quota countdown is exposed.
        $this->withHeaders($this->headers)
            ->postJson('/api/business/bengkit-diskon/discounts', [
                'name' => 'Potongan 10 Ribu',
                'code' => 'hemat-10rb',
                'type' => 'fixed',
                'value' => 10000,
                'min_purchase' => 50000,
                'max_uses' => 3,
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.business_id', $this->business->id)
            ->assertJsonPath('data.code', 'HEMAT-10RB')
            ->assertJsonPath('data.type', 'fixed')
            ->assertJsonPath('data.remaining_uses', 3)
            ->assertJsonPath('data.is_active', true);
    }

    public function test_discount_without_code_stays_auto_visible(): void
    {
        // A null code means the discount needs no redemption code at checkout.
        $this->withHeaders($this->headers)
            ->postJson('/api/business/bengkit-diskon/discounts', [
                'name' => 'Diskon Tanpa Kode',
                'type' => 'percent',
                'value' => 15,
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.code', null)
            ->assertJsonPath('data.remaining_uses', null);
    }

    public function test_percent_value_above_100_is_rejected(): void
    {
        // The request caps percentage values while the payload says percent.
        $this->withHeaders($this->headers)
            ->postJson('/api/business/bengkit-diskon/discounts', [
                'name' => 'Mustahil',
                'type' => 'percent',
                'value' => 150,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['value']);
    }

    public function test_duplicate_code_is_refused(): void
    {
        // Codes are globally unique.
        $this->create(['code' => 'PAKAI-SATU']);

        $this->withHeaders($this->headers)
            ->postJson('/api/business/bengkit-diskon/discounts', [
                'name' => 'Bentrok',
                'code' => 'pakai-satu',
                'type' => 'percent',
                'value' => 5,
            ])
            ->assertStatus(422)
            ->assertJsonPath('message', __('catalog.discount.code_taken'));
    }

    public function test_expired_window_is_refused(): void
    {
        // valid_until may not precede valid_from.
        $this->withHeaders($this->headers)
            ->postJson('/api/business/bengkit-diskon/discounts', [
                'name' => 'Jendela Salah',
                'type' => 'fixed',
                'value' => 5000,
                'valid_from' => '2026-12-31 00:00:00',
                'valid_until' => '2026-12-01 00:00:00',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['valid_until']);
    }

    public function test_list_only_returns_this_businesss_discounts(): void
    {
        // Another shop's rows and platform rows stay out of the seller list.
        $this->create(['name' => 'Milik Saya', 'code' => 'MILIK-SAYA']);
        $this->create([
            'business_id' => $this->otherBusiness()->id,
            'name' => 'Milik Tetangga',
            'code' => 'MILIK-TETANGGA',
        ]);

        $this->withHeaders($this->headers)
            ->getJson('/api/business/bengkit-diskon/discounts')
            ->assertStatus(200)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.name', 'Milik Saya');
    }

    public function test_updating_value_respects_the_stored_percent_type(): void
    {
        // Sending only a value above 100 against a stored percent is refused
        // even though the request itself carries no type field.
        $discount = $this->create(['type' => DiscountTypeEnum::Percent, 'value' => 10, 'code' => 'PERSEN']);

        $this->withHeaders($this->headers)
            ->patchJson("/api/business/bengkit-diskon/discounts/{$discount->id}", ['value' => 120])
            ->assertStatus(422)
            ->assertJsonPath('message', __('catalog.discount.value_too_high'));

        $this->withHeaders($this->headers)
            ->patchJson("/api/business/bengkit-diskon/discounts/{$discount->id}", ['value' => 25, 'is_active' => false])
            ->assertStatus(200)
            ->assertJsonPath('data.value', '25.00')
            ->assertJsonPath('data.is_active', false);
    }

    public function test_discount_of_another_business_is_not_found(): void
    {
        // Foreign ids answer 404 so existence stays private.
        $foreign = $this->create([
            'business_id' => $this->otherBusiness()->id,
            'name' => 'Asing',
            'code' => 'ASING',
        ]);

        $this->withHeaders($this->headers)
            ->getJson("/api/business/bengkit-diskon/discounts/{$foreign->id}")
            ->assertStatus(404)
            ->assertJsonPath('message', __('catalog.discount.not_found'));

        $this->withHeaders($this->headers)
            ->deleteJson("/api/business/bengkit-diskon/discounts/{$foreign->id}")
            ->assertStatus(404);

        $this->assertDatabaseHas('discounts', ['id' => $foreign->id]);
    }

    public function test_discount_delete_removes_the_row(): void
    {
        $discount = $this->create(['code' => 'HAPUS-SAYA']);

        $this->withHeaders($this->headers)
            ->deleteJson("/api/business/bengkit-diskon/discounts/{$discount->id}")
            ->assertStatus(200)
            ->assertJsonPath('message', __('catalog.discount.deleted'));

        $this->assertDatabaseMissing('discounts', ['id' => $discount->id]);
    }

    private function otherBusiness(): Businesses
    {
        return Businesses::firstOrCreate(
            ['slug' => 'toko-diskon-lain'],
            [
                'name' => 'Toko Lain',
                'province_id' => 1,
                'city_id' => 2,
                'full_address' => 'Jl. Lain 3',
                'latitude' => -6.2,
                'longitude' => 107.1,
                'postal_code' => '40117',
            ],
        );
    }
}
