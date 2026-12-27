<?php

namespace App\Services;

use App\Enums\GenderEnum;
use App\Enums\UserRoleEnum;
use App\Enums\UploadKindEnum;
use App\Enums\UserStatusEnum;
use App\Models\User;
use App\Services\UploadService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * User account operations.
 */
class UserService
{
    public function __construct(
        private UploadService $uploads,
    ) {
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
            'role' => UserRoleEnum::User,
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
     * Confirms the user's email address after the account's verification code was redeemed.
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
     * Updates the editable profile fields of an account. Email and role are
     * never changed here.
     *
     * @param User $user The account to update.
     * @param array{name?: string, birthday?: string|null, gender?: string|null} $changes
     *        Only the keys present are applied. name is a non-empty string up to 255
     *        characters; birthday is a YYYY-MM-DD date or null to clear it; gender is
     *        male, female or null to clear it. An unknown gender token is stored as null.
     * @return User The same saved instance.
     */
    public function updateProfile(User $user, array $changes): User
    {
        if (array_key_exists('name', $changes)) {
            $user->name = $changes['name'];
        }

        if (array_key_exists('birthday', $changes)) {
            $user->birthday = $changes['birthday'];
        }

        if (array_key_exists('gender', $changes)) {
            $user->gender = $changes['gender'] === null ? null : GenderEnum::fromWire($changes['gender']);
        }

        $user->save();

        return $user;
    }

    /**
     * Replaces the account's profile photo. The new file is stored on the public
     * disk and registered in the upload list; the previous file is deleted once
     * the new one is recorded.
     *
     * @param User $user The account whose photo changes.
     * @param UploadedFile $file A validated jpg, png or webp image.
     * @return User The same saved instance with the new profile path.
     * @throws \Throwable When the file cannot be written or registered; the
     *         transaction rolls back and the previous photo stays in place.
     */
    public function setProfilePhoto(User $user, UploadedFile $file): User
    {
        return DB::transaction(function () use ($user, $file): User {
            $previous = $user->profile;
            $path = "profiles/{$user->id}/".Str::uuid7().'.'.($file->extension() ?: 'bin');

            $this->uploads->store(
                UploadKindEnum::ProfilePhoto,
                'public',
                $path,
                $file->getContent(),
                (string) $file->getMimeType(),
                $file->getClientOriginalName(),
                $user->id,
                $user,
            );

            $user->profile = $path;
            $user->save();

            if ($previous !== null && $previous !== '') {
                Storage::disk('public')->delete($previous);
            }

            return $user;
        });
    }

    /**
     * Sets a new password after a password reset code was redeemed.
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
}
