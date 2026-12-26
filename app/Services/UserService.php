<?php

namespace App\Services;

use App\Enums\UserStatusEnum;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

/**
 * User account operations.
 */
class UserService
{
    public function __construct()
    {
    }

    /**
     * Creates a plain (not business) user account.
     *
     * @param string $name Display name.
     * @param string $email Unique login email; uniqueness must be validated
     *        by the caller (Form Request rule), otherwise the insert throws.
     * @param string $password Plain-text password; hashed here before storage.
     * @return User The persisted account with database id set.
     * @throws \Illuminate\Database\QueryException On a failed insert, e.g. a
     *         duplicate email racing past the caller's uniqueness check.
     */
    public function store($name, $email, $password): User
    {
        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
        ]);

        return $user;
    }

    /**
     * Finds an account by its exact email address.
     *
     * @param string $email The login email to look up.
     * @return User|null The account, or null when no such email is registered.
     */
    public function findByEmail(string $email): ?User
    {
        return User::query()->where('email', $email)->first();
    }

    /**
     * Authenticates email + plain password credentials.
     *
     * Deliberately silent about WHY it fails: unknown email and wrong
     * password both return null so callers cannot enumerate accounts.
     *
     * @param string $email Claimed login email.
     * @param string $password Claimed plain-text password.
     * @return User|null The matching account, or null on any credential
     *         mismatch. Does not check verification or block status.
     */
    public function verifyCredentials(string $email, string $password): ?User
    {
        $user = $this->findByEmail($email);

        return $user !== null && Hash::check($password, $user->password) ? $user : null;
    }

    /**
     * Post-credential login state of an authenticated user.
     *
     * @param User $user The credential-verified account.
     * @return string|null 'blocked' when the account status is Blocked (the
     *         only state that must refuse login), 'unverified' when its email
     *         was never confirmed (login may still proceed; the caller must
     *         surface not_verified_email), or null when fully cleared.
     *         Blocked is checked first so a blocked account never learns it
     *         merely missed verification.
     */
    public function loginGate(User $user): ?string
    {
        if ((int) $user->status === UserStatusEnum::Blocked->value) {
            return 'blocked';
        }
        if ($user->email_verified_at === null) {
            return 'unverified';
        }

        return null;
    }

    /**
     * Confirms the user's email address after a valid verify_email token.
     *
     * @param User $user The account whose email was just verified.
     * @return User The same saved instance: email_verified_at set to now and,
     *         only when the account was Pending, status promoted to Verified
     *         (Blocked accounts are never touched).
     */
    public function markEmailVerified(User $user): User
    {
        $user->email_verified_at = now();
        if ((int) $user->status === UserStatusEnum::Pending->value) {
            $user->status = UserStatusEnum::Verified->value;
        }
        $user->save();

        return $user;
    }

    /**
     * Sets a new password after a consumed forgot_password token.
     *
     * @param User $user The target account.
     * @param string $password Plain-text new password; hashed by the model's
     *        password cast.
     * @return User The same saved instance.
     */
    public function updatePassword(User $user, string $password): User
    {
        $user->password = $password;
        $user->save();

        return $user;
    }

    /**
     * Applies a confirmed email change from a consumed change_email token.
     *
     * @param User $user The account being changed.
     * @param string $newEmail The new address, already proven by delivering
     *        the magic link to it, so it is marked verified immediately.
     * @return User The same saved instance; a Pending account is promoted to
     *         Verified, Blocked is never touched.
     */
    public function changeEmail(User $user, string $newEmail): User
    {
        $user->email = $newEmail;
        $user->email_verified_at = now();
        if ((int) $user->status === UserStatusEnum::Pending->value) {
            $user->status = UserStatusEnum::Verified->value;
        }
        $user->save();

        return $user;
    }


}
