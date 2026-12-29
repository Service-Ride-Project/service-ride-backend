<?php

namespace Database\Seeders;

use App\Enums\AdminFeeType;
use App\Models\Business;
use App\Models\PaymentMethod;
use App\Models\User;
use App\Models\UserWithdrawals;
use App\Models\Wallet;
use App\Models\WithdrawalBanks;
use App\Services\WalletService;
use Illuminate\Database\Seeder;

class WalletSeeder extends Seeder
{
    public function __construct(private WalletService $wallets) {}

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (PaymentMethod::where('name', 'BCA')->exists()) {
            return;
        }

        // Model observers are muted during db:seed, so create the wallets explicitly.
        User::query()->each(fn (User $user) => $this->wallets->individualWallet($user));
        Business::query()->each(fn (Business $business) => $this->wallets->businessWallet($business));

        $bca = PaymentMethod::create([
            'name' => 'BCA',
            'account_name' => 'PT Service Ride',
            'account_number' => '1234567890',
            'admin_fee_type' => AdminFeeType::Percentage,
            'admin_fee' => 2,
            'is_active' => true,
        ]);

        $mandiri = PaymentMethod::create([
            'name' => 'Mandiri',
            'account_name' => 'PT Service Ride',
            'account_number' => '0987654321',
            'admin_fee_type' => AdminFeeType::Nominal,
            'admin_fee' => 2500,
            'is_active' => true,
        ]);

        PaymentMethod::create([
            'name' => 'BRI',
            'account_name' => 'PT Service Ride',
            'account_number' => '1122334455',
            'admin_fee_type' => AdminFeeType::Nominal,
            'admin_fee' => 3000,
            'is_active' => false,
        ]);

        $bcaBank = WithdrawalBanks::create([
            'name' => 'BCA',
            'logo' => 'withdrawal-banks/bca.png',
            'fee' => 6500,
        ]);

        $mandiriBank = WithdrawalBanks::create([
            'name' => 'Mandiri',
            'logo' => 'withdrawal-banks/mandiri.png',
            'fee' => 6500,
        ]);

        $user = User::where('email', 'user@example.com')->firstOrFail();
        $owner = User::where('email', 'owner@example.com')->firstOrFail();
        $business = Business::where('slug', 'bengkel-maju')->firstOrFail();

        $userAccount = UserWithdrawals::create([
            'user_id' => $user->id,
            'withdrawal_banks_id' => $bcaBank->id,
            'name' => 'User',
            'account_number' => '9988776655',
        ]);

        $ownerAccount = UserWithdrawals::create([
            'user_id' => $owner->id,
            'withdrawal_banks_id' => $mandiriBank->id,
            'name' => 'Business Owner',
            'account_number' => '5566778899',
        ]);

        $userWallet = $this->wallets->individualWallet($user);
        $this->approvedTopup($userWallet, $bca, 500000);
        $this->wallets->expense($userWallet, 75000, 'Fuel');
        $this->wallets->withdraw($userWallet, $userAccount, 100000);
        $this->wallets->topup($userWallet, $mandiri, 200000, null, 'Transferred this morning');

        $ownerWallet = $this->wallets->individualWallet($owner);
        $this->approvedTopup($ownerWallet, $bca, 1000000);
        $this->wallets->withdraw($ownerWallet, $ownerAccount, 250000);

        $businessWallet = $this->wallets->businessWallet($business);
        $this->approvedTopup($businessWallet, $mandiri, 2000000);
        $this->wallets->expense($businessWallet, 150000, 'Spare parts');
    }

    private function approvedTopup(Wallet $wallet, PaymentMethod $method, int $amount): void
    {
        $transaction = $this->wallets->topup($wallet, $method, $amount, null, null);

        $this->wallets->review($transaction, 'approve', 'Seeded top up');
    }
}
