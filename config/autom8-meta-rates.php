<?php

/**
 * Meta WhatsApp rate card seed (INR, per delivered message). Re-check Meta pricing before production billing.
 *
 * @return list<array{market: string, category: string, rate: string, currency: string, effective_from: string}>
 */
return [
    [
        'market' => 'IN',
        'category' => 'marketing',
        'rate' => '0.8631',
        'currency' => 'INR',
        'effective_from' => '2026-10-01',
    ],
    [
        'market' => 'IN',
        'category' => 'utility',
        'rate' => '0.1150',
        'currency' => 'INR',
        'effective_from' => '2026-10-01',
    ],
    [
        'market' => 'IN',
        'category' => 'authentication',
        'rate' => '0.1150',
        'currency' => 'INR',
        'effective_from' => '2026-10-01',
    ],
    [
        'market' => 'IN',
        'category' => 'service',
        'rate' => '0.1150',
        'currency' => 'INR',
        'effective_from' => '2026-10-01',
    ],
];