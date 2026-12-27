<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserAddress;
use Illuminate\Database\QueryException;

/**
 * Address book operations; the exclusive owner of the user_addresses table.
 *
 * Performs no input validation and carries no message strings.
 */
class UserAddressService
{
    /**
     * Every address of one user, newest first.
     *
     * @param User $user The owner.
     * @return array<int, UserAddress> Address rows.
     */
    public function listFor(User $user): array
    {
        return UserAddress::query()
            ->where('user_id', $user->id)
            ->orderByDesc('id')
            ->get()
            ->all();
    }

    /**
     * One address owned by the user.
     *
     * @param User $user The owner.
     * @param int $id Address id.
     * @return UserAddress|null The row, or null when it is not theirs.
     */
    public function findOwned(User $user, int $id): ?UserAddress
    {
        return UserAddress::query()->whereKey($id)->where('user_id', $user->id)->first();
    }

    /**
     * Store a new delivery address.
     *
     * @param User $user The owner.
     * @param array<string, mixed> $data Validated address columns.
     * @return UserAddress The persisted row.
     * @throws QueryException When the insert fails.
     */
    public function create(User $user, array $data): UserAddress
    {
        return UserAddress::create([...$data, 'user_id' => $user->id])->refresh();
    }

    /**
     * Apply validated changes to an owned address.
     *
     * @param UserAddress $address The row to change.
     * @param array<string, mixed> $data Only the provided keys are written.
     * @return UserAddress The saved row.
     * @throws QueryException When the update fails.
     */
    public function update(UserAddress $address, array $data): UserAddress
    {
        $address->fill($data)->save();

        return $address->refresh();
    }

    /**
     * Delete an owned address.
     *
     * @param UserAddress $address The row to remove.
     * @return bool True when it was deleted.
     * @throws QueryException When the delete fails.
     */
    public function delete(UserAddress $address): bool
    {
        return (bool) $address->delete();
    }
}
