<?php

namespace App\Services;

use App\Enums\EmployeeBusinessEnum;
use App\Enums\UserAccountRoleEnum;
use App\Models\Businesses;
use App\Models\EmployeeBusiness;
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
     * Registers a business owner in a single transaction: creates the User,
     * a Businesses row whose slug is generated from the business name plus a
     * random suffix, an EmployeeBusiness link assigning the user the
     * EmployeeBusinessEnum::Owner role, and the business wallet. The owner
     * gets no personal wallet - business money only flows through that
     * business wallet. Performs no input validation — every key listed below
     * must already exist in the arrays. On failure the transaction is rolled
     * back, leaving no partial records.
     *
     * @param array{name: string, email: string, password: string} $dataUser
     *        Owner account data: display name, email (must be unique), and
     *        plain-text password, hashed with Hash::make before storage.
     *        No key may be missing or null. The created account is given the
     *        business account role automatically.
     * @param array{name: string, desc: ?string, province_id: int, city_id: int, full_address: string, latitude: float, longitude: float, postal_code: string} $dataBusiness
     *        Business profile data: name (also seeds the unique slug),
     *        optional description, province/city identifiers
     *        stored as unsigned integers, address text, WGS84 coordinates as
     *        floats, and a postal code string of at most 10 characters.
     *        Only desc is nullable.
     * @return array{user: \App\Models\User, business: \App\Models\Businesses, employee: \App\Models\EmployeeBusiness}
     *         The three created models in commit order; the caller receives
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
            $user = User::create([
                'name' => $dataUser['name'],
                'email' => $dataUser['email'],
                'password' => Hash::make($dataUser['password']),
                'role' => UserAccountRoleEnum::Business,
            ]);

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

            $employee = EmployeeBusiness::create([
                'user_id' => $user->id,
                'businesses_id' => $business->id,
                'role' => EmployeeBusinessEnum::Owner,
            ]);

            $this->wallets->ensureBusinessWallet($business);

            DB::commit();

            return [
                'user' => $user,
                'business' => $business,
                'employee' => $employee,
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * The business employment link of a user, with the business preloaded.
     *
     * @param \App\Models\User $user The account to look up.
     * @return \App\Models\EmployeeBusiness|null The pivot row (role cast to
     *         EmployeeBusinessEnum, `businesses` relation loaded) or null when
     *         the user is not linked to any business.
     */
    public function employeeLink(User $user): ?EmployeeBusiness
    {
        return EmployeeBusiness::query()
            ->with('businesses')
            ->where('user_id', $user->id)
            ->first();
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
     * The membership link between a user and one specific business.
     *
     * @param \App\Models\User $user The authenticated account.
     * @param \App\Models\Businesses $business The business being signed into.
     * @return \App\Models\EmployeeBusiness|null The pivot row (role cast to
     *         EmployeeBusinessEnum) or null when the user is not a member.
     */
    /**
     * Every member of a business with the account behind each membership, oldest first.
     *
     * @param Businesses $business The business whose team is listed.
     * @return Collection<int, EmployeeBusiness> Memberships with the user loaded; empty when the business has no members.
     */
    public function employees(Businesses $business): Collection
    {
        return EmployeeBusiness::query()
            ->with('user')
            ->where('businesses_id', $business->id)
            ->orderBy('id')
            ->get();
    }

    /**
     * Membership of a user in a business.
     *
     * @param User $user The account to look up.
     * @param Businesses $business The business to look up.
     * @return EmployeeBusiness|null The membership with its role, or null when the account is not a member.
     */
    public function membership(User $user, Businesses $business): ?EmployeeBusiness
    {
        return EmployeeBusiness::query()
            ->where('user_id', $user->id)
            ->where('businesses_id', $business->id)
            ->first();
    }

    /**
     * Lists every business an account is a member of, with the business loaded.
     *
     * Links whose business was soft-deleted are skipped, so each entry always
     * has a usable business.
     *
     * @param User $user The account whose memberships are listed.
     * @return Collection<int, EmployeeBusiness> One link per membership; empty
     *         when the account belongs to no existing business.
     */
    public function memberships(User $user): Collection
    {
        return EmployeeBusiness::query()
            ->with('businesses')
            ->where('user_id', $user->id)
            ->whereHas('businesses')
            ->get();
    }


}
