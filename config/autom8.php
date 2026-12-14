<?php

return [
    'partner' => env('AUTOM8_PARTNER', 'bodhini'),

    'api_base_url' => rtrim((string) env('AUTOM8_API_BASE_URL', 'https://api.autom8.works'), '/'),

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
        'test_message',
    ],
];
