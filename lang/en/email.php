<?php

return [
    'otp' => [
        'verify_email' => [
            'subject' => 'Your Service Ride verification code',
            'heading' => 'Verify your email address',
            'intro' => 'Enter the code below in the Service Ride app to verify your email address.',
        ],
        'password_reset' => [
            'subject' => 'Your Service Ride password reset code',
            'heading' => 'Reset your Service Ride password',
            'intro' => 'We received a request to reset your password. Enter the code below in the Service Ride app to continue.',
        ],
        'code_label' => 'Your one-time code',
        'disclaimer' => 'If you did not request this, you can ignore this email. The code expires in :minutes minutes and can only be used once.',
    ],
    'business_welcome' => [
        'subject' => 'Your business is registered on Service Ride',
        'heading' => 'Business registered successfully',
        'intro' => ':business has been registered on Service Ride. You can now open your business dashboard by logging in with the button below.',
        'action' => 'Log in to your business',
        'checklist_heading' => 'Verify your business permits',
        'checklist_note' => 'Upload the documents above when you sign in. Your business features are activated only after the permits are verified.',
        'closing' => 'Please complete the permit verification as soon as possible to keep your business active on Service Ride.',
    ],
    'greeting' => 'Hi :name,',
    'tagline' => 'Service Ride, an effortless service solution with all the features you need.',
    'copyright' => '© :year Service Ride. All rights reserved.',
];
