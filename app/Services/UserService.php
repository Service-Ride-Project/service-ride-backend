<?php

namespace App\Services;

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


}
