<?php

namespace App\Services;

use App\Enums\UserRoleEnum;
use App\Models\Businesses;
use App\Models\User;
use App\Support\LikePattern;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class BusinessService
{
    public function __construct(
        private WalletService $wallets,
    ) {
    }


    /**
     * Registers a business owner in a single transaction: creates the Businesses
     * row whose slug is generated from the business name plus a random suffix,
     * the owner User linked to it with the BusinessOwner role, and the business
     * wallet. The owner gets no personal wallet - business money only flows
     * through that business wallet. Performs no input validation — every key
     * listed below must already exist in the arrays. On failure the transaction
     * is rolled back, leaving no partial records.
     *
     * @param array{name: string, email: string, password: string} $dataUser
     *        Owner account data: display name, email (must be unique), and
     *        plain-text password, hashed with Hash::make before storage.
     *        No key may be missing or null.
     * @param array{name: string, desc: ?string, province_id: int, city_id: int, full_address: string, latitude: float, longitude: float, postal_code: string} $dataBusiness
     *        Business profile data: name (also seeds the unique slug),
     *        optional description, province/city identifiers
     *        stored as unsigned integers, address text, WGS84 coordinates as
     *        floats, and a postal code string of at most 10 characters.
     *        Only desc is nullable.
     * @return array{user: \App\Models\User, business: \App\Models\Businesses}
     *         The two created models in commit order; the caller receives
     *         persisted instances with their database ids set.
     * @throws \Throwable Any failure inside the transaction propagates to the
     *         caller: \Exception subclasses (e.g. \Illuminate\Database\QueryException
     *         when an insert fails — duplicate email or a NOT NULL violation caused
     *         by a missing or invalid field) are re-thrown after rollback, while
     *         \Error (e.g. from DB::beginTransaction() when the connection fails)
     *         escapes the catch and propagates without an explicit rollback.
     */
    public function Registration(array $dataUser, array $dataBusiness): array
    {
        DB::beginTransaction();
        try {
            $business = Businesses::create([
                'slug' => Str::slug($dataBusiness['name'], '-') . '-' . Str::random(10),
                'name' => $dataBusiness['name'],
                'desc' => $dataBusiness['desc'],
                'province_id' => $dataBusiness['province_id'],
                'city_id' => $dataBusiness['city_id'],
                'full_address' => $dataBusiness['full_address'],
                'latitude' => $dataBusiness['latitude'],
                'longitude' => $dataBusiness['longitude'],
                'postal_code' => $dataBusiness['postal_code'],
            ]);

            $user = User::create([
                'name' => $dataUser['name'],
                'email' => $dataUser['email'],
                'password' => Hash::make($dataUser['password']),
                'role' => UserRoleEnum::BusinessOwner,
                'business_id' => $business->id,
            ]);

            $this->wallets->ensureBusinessWallet($business);

            DB::commit();

            return [
                'user' => $user,
                'business' => $business,
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Finds a business by its public slug.
     *
     * @param string $slug Slug path segment, e.g. from /business/{slug}.
     * @return \App\Models\Businesses|null The business, or null when the slug
     *         belongs to no (non-soft-deleted) business.
     */
    public function findBySlug(string $slug): ?Businesses
    {
        return Businesses::query()->where('slug', $slug)->first();
    }

    /**
     * Businesses whose name or slug contains the term, for public search.
     *
     * @param string $term Non-empty search text; wildcards are matched literally.
     * @param int $limit Maximum rows returned, at least 1.
     * @return Collection<int, Businesses> Matches ordered by name, possibly empty.
     */
    public function searchPublic(string $term, int $limit): Collection
    {
        $like = LikePattern::contains($term);

        return Businesses::query()
            ->where(fn ($scope) => $scope->where('name', 'like', $like)->orWhere('slug', 'like', $like))
            ->orderBy('name')
            ->limit($limit)
            ->get();
    }

    /**
     * Every account that works for a business, oldest first.
     *
     * @param Businesses $business The business whose team is listed.
     * @return Collection<int, User> Member accounts; empty when the business has no members.
     */
    public function employees(Businesses $business): Collection
    {
        return User::query()
            ->where('business_id', $business->id)
            ->orderBy('id')
            ->get();
    }

    /**
     * The business role of a user, when the user works for that business.
     *
     * @param User $user The account to look up.
     * @param Businesses $business The business to look up.
     * @return UserRoleEnum|null The user's business.* role, or null when the account
     *         is not a business member of that business.
     */
    public function membership(User $user, Businesses $business): ?UserRoleEnum
    {
        if ($user->business_id !== $business->id || ! $user->role->isBusinessAccount()) {
            return null;
        }

        return $user->role;
    }

    /**
     * The businesses an account works for, as a list for the login response.
     *
     * A business member has at most one business. Soft-deleted businesses are
     * skipped, so each entry is always usable.
     *
     * @param User $user The account whose businesses are listed.
     * @return Collection<int, Businesses> Zero or one business; empty for user and
     *         super admin accounts and for members whose business was removed.
     */
    public function memberships(User $user): Collection
    {
        if ($user->business_id === null || ! $user->role->isBusinessAccount()) {
            return collect();
        }

        return Businesses::query()
            ->whereKey($user->business_id)
            ->get();
    }
}
