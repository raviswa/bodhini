<?php

/**
 * Bodhini-owned system slug registry for Autom8 partner /events (contract §6.3).
 *
 * @return array<string, array{
 *     category_intent: 'utility'|'marketing',
 *     variables: list<string>,
 * }>
 */
return [
    'fee_due_reminder' => [
        'category_intent' => 'utility',
        'variables' => ['guardian_name', 'child_first_name', 'campus_name', 'amount', 'due_date'],
    ],
    'fee_receipt_issued' => [
        'category_intent' => 'utility',
        'variables' => ['guardian_name', 'child_first_name', 'campus_name', 'amount', 'receipt_label'],
    ],
    'student_absent_alert' => [
        'category_intent' => 'utility',
        'variables' => ['guardian_name', 'child_first_name', 'campus_name', 'date'],
    ],
    'extended_hours_charged' => [
        'category_intent' => 'utility',
        'variables' => ['guardian_name', 'child_first_name', 'campus_name', 'amount', 'date'],
    ],
    'attendance_checked_in' => [
        'category_intent' => 'utility',
        'variables' => ['guardian_name', 'child_first_name', 'campus_name', 'time'],
    ],
    'attendance_checked_out' => [
        'category_intent' => 'utility',
        'variables' => ['guardian_name', 'child_first_name', 'campus_name', 'time'],
    ],
    'announcement_broadcast' => [
        'category_intent' => 'utility',
        'variables' => ['guardian_name', 'headline', 'body'],
    ],
    'leave_decision' => [
        'category_intent' => 'utility',
        'variables' => ['guardian_name', 'child_first_name', 'campus_name', 'leave_date', 'decision'],
    ],
    'injury_parent_note' => [
        'category_intent' => 'utility',
        'variables' => ['guardian_name', 'child_first_name', 'campus_name', 'date', 'parent_note'],
    ],
    'family_request_answered' => [
        'category_intent' => 'utility',
        'variables' => ['guardian_name', 'child_first_name', 'campus_name', 'subject', 'response'],
    ],
    'tour_confirmation' => [
        'category_intent' => 'utility',
        'variables' => ['guardian_name', 'campus_name', 'tour_at'],
    ],
    'test_message' => [
        'category_intent' => 'utility',
        'variables' => ['guardian_name'],
    ],
];
