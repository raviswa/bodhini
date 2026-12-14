<?php

return [
    'otp_ttl_seconds' => (int) env('PARENT_API_OTP_TTL', 600),
    'otp_length' => 6,
    'token_abilities' => ['parent-api'],
    'token_name' => 'parent-pwa',
    'testing_otp' => env('PARENT_API_TESTING_OTP', '123456'),
];