<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Demo account
    |--------------------------------------------------------------------------
    |
    | A development-only admin account whose role can be switched from the
    | frontend, so every role can be checked without creating new accounts.
    | Never enabled in production, regardless of this value.
    |
    */

    'enabled' => (bool) env('DEMO_ACCOUNT_ENABLED', false),

    'email' => env('DEMO_ACCOUNT_EMAIL', 'demo@example.com'),

];
