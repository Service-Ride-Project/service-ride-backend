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
        'success' => 'Account created. A verification link has been sent to your email.',
        'failed' => 'Registration failed. Please try again.',
    ],

    'login' => [
        'success' => 'Logged in successfully.',
        'blocked' => 'This account has been blocked.',
        'use_business_login' => 'This is a business account. Sign in through the business login page instead.',
        'not_business_account' => 'This account is not a business account.',
        'use_super_admin_login' => 'This is a Service Ride staff account. Sign in through the staff login page instead.',
        'not_super_admin_account' => 'This account is not a Service Ride staff account.',
        'unknown_business' => 'Business not found.',
        'not_member' => 'This account is not a member of that business.',
    ],

    'logout' => [
        'success' => 'Logged out successfully.',
    ],

    'forgot_password' => [
        'sent' => 'If that email is registered, a password reset link has been sent.',
    ],

    'verification' => [
        'invalid_token' => 'The verification link is not valid.',
        'used_token' => 'This verification link has already been used.',
        'expired_token' => 'This verification link has expired. Request a new one.',
        'token_valid' => 'The verification link is valid.',
        'email_verified' => 'Email verified successfully.',
        'resent' => 'A new verification link has been sent to your email.',
        'already_verified' => 'Your email address is already verified.',
        'password_reset' => 'Password updated successfully. You can log in with your new password.',
        'email_changed' => 'Email address changed successfully.',
        'failed' => 'Verification failed. Please try again.',
    ],

];
