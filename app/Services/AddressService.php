<?php

namespace App\Services;

use App\Models\Address;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

class AddressService
{
    public function __construct(private RegionService $regions) {}

    /**
     * @return Collection<int, Address>
     */
    public function list(User $user): Collection
    {
        return Address::where('user_id', $user->id)
            ->orderByDesc('is_primary')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * The first address of a user is always the primary one.
     */
    public function create(User $user, array $data): Address
    {
        return DB::transaction(function () use ($user, $data) {
            $this->lockAddresses($user);

            $isFirst = ! Address::where('user_id', $user->id)->exists();
            $primary = $isFirst || (bool) ($data['is_primary'] ?? false);

            if ($primary) {
                $this->clearPrimary($user);
            }

            return Address::create([
                ...$this->fields($data),
                'user_id' => $user->id,
                'is_primary' => $primary,
            ]);
        });
    }

    /**
     * Changes the details of an address. The primary flag is changed only by setPrimary.
     */
    public function update(Address $address, array $data): Address
    {
        $address->update($this->fields($data));

        return $address->refresh();
    }

    public function setPrimary(Address $address): Address
    {
        return DB::transaction(function () use ($address) {
            $this->lockAddresses($address->user);
            $this->clearPrimary($address->user);

            $address->update(['is_primary' => true]);

            return $address->refresh();
        });
    }

    /**
     * Removing the primary address hands the primary role to the most recent remaining address.
     */
    public function delete(Address $address): void
    {
        DB::transaction(function () use ($address) {
            $this->lockAddresses($address->user);

            $wasPrimary = $address->is_primary;
            $address->delete();

            if ($wasPrimary) {
                Address::where('user_id', $address->user_id)
                    ->orderByDesc('id')
                    ->first()
                    ?->update(['is_primary' => true]);
            }
        });
    }

    /**
     * Region names come from the regions service. The snapshot keeps them even if that service changes later.
     */
    private function fields(array $data): array
    {
        $snapshot = $this->snapshot($data);

        return [
            'name' => $data['name'],
            'phone' => $data['phone'],
            'address' => $data['address'],
            'postal_code' => $data['postal_code'],
            'latitude' => $data['latitude'],
            'longitude' => $data['longitude'],
            'province_code' => $data['province_code'],
            'regency_code' => $data['regency_code'],
            'district_code' => $data['district_code'],
            'snapshot_region' => $snapshot,
        ];
    }

    private function snapshot(array $data): array
    {
        $snapshot = $this->regions->snapshot(
            $data['province_code'],
            $data['regency_code'],
            $data['district_code'],
            $data['postal_code'],
        );

        if ($snapshot === null) {
            throw new HttpException(422, __('address.region_not_found'));
        }

        return $snapshot;
    }

    private function lockAddresses(User $user): void
    {
        Address::where('user_id', $user->id)->lockForUpdate()->get(['id']);
    }

    private function clearPrimary(User $user): void
    {
        Address::where('user_id', $user->id)->where('is_primary', true)->update(['is_primary' => false]);
    }
}
