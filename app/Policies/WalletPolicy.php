<?php

namespace App\Policies;

use App\Enums\Role;
use App\Enums\WalletType;
use App\Models\User;
use App\Models\Wallet;

class WalletPolicy
{
    public function view(User $user, Wallet $wallet): bool
    {
        return $this->owns($user, $wallet);
    }

    public function manage(User $user, Wallet $wallet): bool
    {
        return $this->owns($user, $wallet);
    }

    private function owns(User $user, Wallet $wallet): bool
    {
        return match ($wallet->type) {
            WalletType::Individual => $wallet->user_id === $user->id,
            WalletType::Business => $user->role === Role::BusinessOwner
                && $wallet->business?->owner_id === $user->id,
        };
    }
}
