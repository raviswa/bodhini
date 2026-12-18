<?php

return [
    'base_url' => env('RAZORPAY_API_BASE', 'https://api.razorpay.com/v1'),
    'timeout_seconds' => 10,
    'connect_timeout_seconds' => 3,
    'webhook_clock_skew_seconds' => 300,
    'refund_max_attempts' => 5,
    'amount_tolerance_paise' => 1,
    'defaults' => [
        'qr_validity_minutes' => 15,
        'order_hold_minutes' => 45,
        'pending_grace_minutes' => 10,
        'max_qr_reissues' => 5,
        'late_review_minutes' => 30,
    ],
    'limits' => [
        'qr_validity_minutes' => [5, 60],
        'order_hold_minutes' => [30, 45],
        'pending_grace_minutes' => [0, 30],
        'max_qr_reissues' => [1, 20],
        'late_review_minutes' => [5, 120],
    ],
];
