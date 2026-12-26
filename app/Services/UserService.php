<?php

namespace App\Services;

use App\Enums\UserStatusEnum;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * User account operations.
 */
class UserService
{
    public function __construct()
    {
    }

    public function store($name, $email, $password): User
    {
        $user = User::create([
            'uuid' => Str::uuid7(),
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
        ]);

        return $user;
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
