<?php


return [
    'registration' => [
        'success' => 'Business registered successfully.',
        'failed' => 'Business registration failed. Please try again.',
    ],
    'permit_type' => [
        'business_establishment' => 'Business Establishment',
        'business_registration_number' => 'Business Registration Number',
        'tax_documentation' => 'Tax Documentation'
    ],
    'employee' => [
        'role_retrieved' => 'Your role in this business was retrieved.',
        'listed' => 'Team members retrieved.',
        'owner_only' => 'Only the business owner can view the team list.',
    ],
    'access' => [
        'unknown' => 'Business not found.',
        'not_member' => 'This account is not a member of that business.',
        'forbidden' => 'Only the business owner or warehouse staff can manage this business catalog.',
        'requires_business_account' => 'This action requires a business account.',
        'requires_user_account' => 'This action is available to regular user accounts only.',
    ],
    'user_status' => [
        'pending' => 'Account not yet verified',
        'verified' => 'Account verified',
        'blocked' => 'Account blocked',
    ]
];
