<?php

return [
    'partner' => env('AUTOM8_PARTNER', 'bodhini'),

    'api_base_url' => rtrim((string) env('AUTOM8_API_BASE_URL', 'https://api.autom8.works'), '/'),

    'partner_key_id' => env('AUTOM8_PARTNER_KEY_ID', 'bodhini-contract-fixture-1'),

    'partner_private_key_seed_hex' => env('AUTOM8_PARTNER_PRIVATE_KEY_SEED_HEX', ''),

    /**
     * Autom8 public keys by kid for verifying inbound partner requests.
     * Production must set AUTOM8_VERIFY_PUBLIC_KEY_HEX — the contract fixture
     * key is only filled for local/testing when the env var is omitted.
     *
     * @var array<string, string>
     */
    'verify_public_keys' => (static function (): array {
        $kid = (string) env('AUTOM8_VERIFY_KEY_ID', 'autom8-contract-fixture-1');
        $hex = env('AUTOM8_VERIFY_PUBLIC_KEY_HEX');

        if (!is_string($hex) || $hex === '') {
            if (!in_array((string) env('APP_ENV', 'production'), ['local', 'testing'], true)) {
                return [];
            }

            $hex = 'a4c0c6f1b0cf5551fa3be106f8fde28bd4179361ddb10744f76cf77ef66f1ee9';
        }

        return [$kid => $hex];
    })(),

    'signature_max_skew_seconds' => 300,

    'connect_session_ttl_minutes' => 10,

    'use_fake_client' => (bool) env('AUTOM8_FAKE', false),

    'use_fake_channel_client' => (bool) env('AUTOM8_FAKE_CHANNEL', false),

    'default_utility_fallback_slug' => 'test_message',

    'outbox_max_attempts' => 5,

    'verification_ttl_minutes' => 10,

    'otp_ttl_seconds' => (int) env('AUTOM8_LOOKUP_OTP_TTL_SECONDS', 300),

    /**
     * Used only when APP_ENV=testing (PHPUnit). Never accepted outside testing.
     */
    'testing_lookup_code' => env('AUTOM8_TESTING_LOOKUP_CODE', env('PARENT_API_TESTING_OTP', '123456')),

    /**
     * Per-channel workflow toggles default when a channel is first provisioned.
     *
     * @var list<string>
     */
    'default_workflow_slugs' => [
        'fee_due_reminder',
        'fee_receipt_issued',
        'student_absent_alert',
        'extended_hours_charged',
        'attendance_checked_in',
        'attendance_checked_out',
        'announcement_broadcast',
        'tour_confirmation',
        'leave_decision',
        'injury_parent_note',
        'family_request_answered',
        'test_message',
    ],
];
