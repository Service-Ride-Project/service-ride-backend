<?php

namespace App\Services;

use App\Enums\Gender;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class UserService
{
    /**
     * Keys that may be changed through updateUser().
     */
    private const UPDATABLE_KEYS = ['name', 'date_of_birth', 'gender'];

    /**
     * Create a new user from validated input. The password is hashed before saving.
     *
     * @param  array{name: string, email: string, date_of_birth?: string|null, gender?: string|null, role?: string, password: string}  $data  User attributes
     * @return array{status: bool, message: string} Result of the operation and its translated message
     */
    public function add(array $data): array
    {
        $data['password'] = Hash::make($data['password']);
        // New accounts must verify their email, in every environment.
        $data['email_verified_at'] = null;

        User::create($data);

        return [
            'status' => true,
            'message' => __('user.added'),
        ];
    }

    /**
     * Store the uploaded profile picture on the public disk and save its path to the user.
     * The previous picture, if any, is removed.
     *
     * @param  User  $user  The user whose profile picture is updated
     * @param  UploadedFile  $upload  The uploaded image file
     * @return array{path: string, status: bool, message: string} Public storage path, result status and translated message
     */
    public function updateProfile(User $user, UploadedFile $upload): array
    {
        $path = $upload->store('profile', 'public');

        if ($user->profile !== null) {
            Storage::disk('public')->delete($user->profile);
        }

        $user->update(['profile' => $path]);

        return [
            'path' => Storage::url($path),
            'status' => true,
            'message' => __('user.profile_updated'),
        ];
    }

    /**
     * Change the user's password after checking the current one.
     *
     * @param  User  $user  The user whose password is changed
     * @param  array{old_password: string, new_password: string}  $data  Current and new password
     * @return array{status: bool, message: string} Result of the operation and its translated message
     */
    public function updatePassword(User $user, array $data): array
    {
        if (! Hash::check($data['old_password'], $user->password)) {
            return [
                'status' => false,
                'message' => __('user.password_incorrect'),
            ];
        }

        $user->update(['password' => Hash::make($data['new_password'])]);

        return [
            'status' => true,
            'message' => __('user.password_updated'),
        ];
    }

    /**
     * Update one allowed field of the user after validating its value.
     *
     * @param  User  $user  The user to update
     * @param  string  $key  Field to update: one of name, date_of_birth or gender
     * @param  string  $value  New value for the field
     * @return array{status: bool, message: string} Result of the operation and its translated message
     */
    public function updateUser(User $user, string $key, string $value): array
    {
        if (! in_array($key, self::UPDATABLE_KEYS, true)) {
            return [
                'status' => false,
                'message' => __('user.invalid_key'),
            ];
        }

        $validator = Validator::make([$key => $value], [
            'name' => ['required', 'string', 'max:255'],
            'date_of_birth' => ['required', 'date', 'before:today'],
            'gender' => ['required', Rule::enum(Gender::class)],
        ]);

        if ($validator->fails()) {
            return [
                'status' => false,
                'message' => $validator->errors()->first($key),
            ];
        }

        $user->update([$key => $value]);

        return [
            'status' => true,
            'message' => __('user.updated'),
        ];
    }
}
