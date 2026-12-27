<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Authentication Language Lines
    |--------------------------------------------------------------------------
    |
    | The following language lines are used during authentication for various
    | messages that we need to display to the user. You are free to modify
    | these language lines according to your application's requirements.
    |
    */

    'failed' => 'These credentials do not match our records.',
    'password' => 'The provided password is incorrect.',
    'throttle' => 'Too many login attempts. Please try again in :seconds seconds.',

    'register' => [
        'success' => 'Account created. A verification code has been sent to your email.',
        'failed' => 'Registration failed. Please try again.',
    ],

    'login' => [
        'success' => 'Logged in successfully.',
        'blocked' => 'This account has been blocked.',
    ],

    'logout' => [
        'success' => 'Logged out successfully.',
    ],

    'access' => [
        'blocked' => 'This account has been blocked.',
        'unverified' => 'Verify your email address before using this feature.',
    ],

    'forgot_password' => [
        'sent' => 'If that email is registered, a password reset code has been sent.',
    ],

    'verification' => [
        'code_sent' => 'A verification code has been sent to your email.',
        'email_verified' => 'Email verified successfully.',
        'already_verified' => 'Your email address is already verified.',
        'failed' => 'Verification failed. Please try again.',
    ],

    'otp' => [
        'invalid' => 'The code is incorrect or has expired. Request a new code if needed.',
        'exhausted' => 'Too many incorrect attempts. Request a new code.',
    ],

    'password_reset' => [
        'code_valid' => 'The code is valid. You can now set a new password.',
        'success' => 'Password updated successfully. You can log in with your new password.',
    ],

];
