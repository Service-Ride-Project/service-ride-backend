<?php

namespace App\Services;

use App\Enums\VerificationCodeForEnum;
use App\Jobs\SendVerificationCodeJob;
use App\Models\User;

/**
 * User account operations.
 */
class UserService
{
    public function __construct(
        private readonly VerificationCodeService $verificationCodeService,
    ) {
    }

    /**
     * Create a user, issue a signup verification code and queue the mail.
     *
     * Performs no input validation.
     *
     * @param string $name Display name, stored as given.
     * @param string $email Login address; the column is unique, so a duplicate
     *                      surfaces as a QueryException instead of a check here.
     * @param string $password Plain-text password; hashed by the User model cast on save.
     * @param string|null $birthday Date string (YYYY-MM-DD) for the nullable date column,
     *                              or null when the user did not provide one.
     * @param string|null $gender One of 'male', 'female', 'not_specified' (the column's
     *                            enum values), or null to leave it unset.
     *
     * @return User The persisted user with `id` set; `email_verified_at` remains
     *              null until the mailed code is confirmed.
     *
     * @throws \Illuminate\Database\QueryException If the user insert fails,
     *                                             e.g. the email is already taken.
     */
    public function register(string $name, string $email, string $password, ?string $birthday = null, ?string $gender = null): User
    {
        // Mass assignment is limited to name/email/password on the User model.
        $user = new User();
        $user->name = $name;
        $user->email = $email;
        $user->password = $password;
        $user->birthday = $birthday;
        $user->gender = $gender;
        $user->save();

        $verificationCode = $this->verificationCodeService->create($user, VerificationCodeForEnum::VERIFY_MAIL);
        SendVerificationCodeJob::dispatch($user, $verificationCode);

        return $user;
    }
}
