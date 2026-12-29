<?php

namespace Database\Seeders;

use App\Enums\AdminFeeType;
use App\Models\Business;
use App\Models\PaymentMethod;
use App\Models\PaymentMethodCategory;
use App\Models\User;
use App\Models\UserWithdrawals;
use App\Models\Wallet;
use App\Models\WithdrawalBanks;
use App\Services\WalletService;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;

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

        $virtualAccount = PaymentMethodCategory::create(['name' => 'Virtual Account']);
        $transferBank = PaymentMethodCategory::create(['name' => 'Transfer Bank']);

        $bca = PaymentMethod::create([
            'payment_method_category_id' => $transferBank->id,
            'name' => 'BCA',
            'account_name' => 'PT Service Ride',
            'account_number' => '1234567890',
            'admin_fee_type' => AdminFeeType::Percentage,
            'admin_fee' => 2,
            'instructions' => $this->transferInstructions('BCA', '1234567890'),
            'is_active' => true,
        ]);

        $mandiri = PaymentMethod::create([
            'payment_method_category_id' => $transferBank->id,
            'name' => 'Mandiri',
            'account_name' => 'PT Service Ride',
            'account_number' => '0987654321',
            'admin_fee_type' => AdminFeeType::Nominal,
            'admin_fee' => 2500,
            'instructions' => $this->transferInstructions('Mandiri', '0987654321'),
            'is_active' => true,
        ]);

        PaymentMethod::create([
            'payment_method_category_id' => $transferBank->id,
            'name' => 'BRI',
            'account_name' => 'PT Service Ride',
            'account_number' => '1122334455',
            'admin_fee_type' => AdminFeeType::Nominal,
            'admin_fee' => 3000,
            'instructions' => $this->transferInstructions('BRI', '1122334455'),
            'is_active' => false,
        ]);

        $bcaVa = PaymentMethod::create([
            'payment_method_category_id' => $virtualAccount->id,
            'name' => 'BCA Virtual Account',
            'account_name' => 'PT Service Ride',
            'account_number' => '39012000000001',
            'admin_fee_type' => AdminFeeType::Nominal,
            'admin_fee' => 4000,
            'instructions' => $this->virtualAccountInstructions('BCA', '39012000000001'),
            'is_active' => true,
        ]);

        foreach ([
            ['Mandiri Virtual Account', '88081000000001'],
            ['BNI Virtual Account', '88089000000001'],
            ['BRI Virtual Account', '26215000000001'],
            ['Permata Virtual Account', '85781000000001'],
        ] as [$name, $number]) {
            PaymentMethod::create([
                'payment_method_category_id' => $virtualAccount->id,
                'name' => $name,
                'account_name' => 'PT Service Ride',
                'account_number' => $number,
                'admin_fee_type' => AdminFeeType::Nominal,
                'admin_fee' => 4000,
                'instructions' => $this->virtualAccountInstructions(strtok($name, ' '), $number),
                'is_active' => true,
            ]);
        }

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
        $mechanic = User::where('email', 'mechanic@example.com')->firstOrFail();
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

        // Personal wallet of the user: completed, pending, rejected, failed and cancelled transactions.
        $userWallet = $this->wallets->individualWallet($user);
        $this->approvedTopup($userWallet, $bca, 500000);
        $this->wallets->expense($userWallet, 75000, 'Fuel');
        $this->wallets->withdraw($userWallet, $userAccount, 100000);
        $this->wallets->topup($userWallet, $mandiri, 200000, UploadedFile::fake()->image('transfer.jpg'), 'Transferred this morning');
        $this->wallets->topup($userWallet, $bcaVa, 150000, null, null);
        $this->rejectedTopup($userWallet, $bca, 300000, 'Transfer not found in the bank statement');
        $failedWithdrawal = $this->wallets->withdraw($userWallet, $userAccount, 50000);
        $this->wallets->review($failedWithdrawal, 'fail', 'The bank rejected the account');
        $this->wallets->expense($userWallet, 30000, 'Service parts');
        $this->wallets->cancel($this->wallets->topup($userWallet, $bca, 100000, null, null));

        // Personal wallet of the owner: an overdue withdrawal and a completed one.
        $ownerWallet = $this->wallets->individualWallet($owner);
        $this->approvedTopup($ownerWallet, $bca, 1000000);
        $overdueWithdrawal = $this->wallets->withdraw($ownerWallet, $ownerAccount, 250000);
        $overdueWithdrawal->update(['due_at' => now()->subDays(2)]);
        $completedWithdrawal = $this->wallets->withdraw($ownerWallet, $ownerAccount, 150000);
        $this->wallets->review($completedWithdrawal, 'approve', 'Transferred to Mandiri');

        // Business wallet: expenses, a pending top up and a completed withdrawal.
        $businessWallet = $this->wallets->businessWallet($business);
        $this->approvedTopup($businessWallet, $mandiri, 2000000);
        $this->wallets->expense($businessWallet, 150000, 'Spare parts');
        $this->wallets->expense($businessWallet, 80000, 'Workshop tools');
        $this->wallets->topup($businessWallet, $bca, 500000, null, null);
        $businessWithdrawal = $this->wallets->withdraw($businessWallet, $ownerAccount, 300000);
        $this->wallets->review($businessWithdrawal, 'approve', 'Transferred to Mandiri');

        // Wallet of a business staff member, to show a wallet that only has a few transactions.
        $mechanicWallet = $this->wallets->individualWallet($mechanic);
        $this->approvedTopup($mechanicWallet, $bca, 100000);
        $this->wallets->expense($mechanicWallet, 25000, 'Mechanic tools');
    }

    private function approvedTopup(Wallet $wallet, PaymentMethod $method, int $amount): void
    {
        $transaction = $this->wallets->topup($wallet, $method, $amount, null, null);

        $this->wallets->review($transaction, 'approve', 'Seeded top up');
    }

    private function rejectedTopup(Wallet $wallet, PaymentMethod $method, int $amount, string $note): void
    {
        $transaction = $this->wallets->topup($wallet, $method, $amount, null, null);

        $this->wallets->review($transaction, 'reject', $note);
    }

    private function transferInstructions(string $bank, string $accountNumber): string
    {
        return <<<HTML
        <ol>
            <li>Buka aplikasi {$bank} mobile atau kunjungi ATM {$bank}.</li>
            <li>Pilih menu transfer ke rekening {$bank}.</li>
            <li>Masukkan nomor rekening <strong>{$accountNumber}</strong> atas nama PT Service Ride.</li>
            <li>Masukkan nominal top up, lalu konfirmasi.</li>
            <li>Simpan bukti transfer dan unggah di halaman top up.</li>
        </ol>
        HTML;
    }

    private function virtualAccountInstructions(string $bank, string $number): string
    {
        return <<<HTML
        <ol>
            <li>Buka aplikasi {$bank} mobile, ATM, atau internet banking.</li>
            <li>Pilih menu pembayaran, lalu Virtual Account.</li>
            <li>Masukkan nomor Virtual Account <strong>{$number}</strong>.</li>
            <li>Periksa nominal yang tampil, lalu konfirmasi.</li>
            <li>Saldo akan bertambah setelah pembayaran diverifikasi admin.</li>
        </ol>
        HTML;
    }
}
