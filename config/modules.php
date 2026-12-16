<?php

/**
 * Module registry (offerings-driven menus, middleware, and Roles UI).
 *
 * Syllabi stays optional and default-off with no settings UI.
 * Dead permissions are hidden from Roles until Phase 7 deletion.
 *
 * @see docs/offerings-modules-plan.md
 */
return [

    /*
    |--------------------------------------------------------------------------
    | Dead permissions (ALREADY_REMOVED surfaces)
    |--------------------------------------------------------------------------
    |
    | Still stored in Spatie pivots / seeders, but never grantable in Roles UI.
    | Keep until Phase 7 table cleanup.
    |
    */
    'dead_permissions' => [
        'read promotion',
        'reset promotion',
        'view graduations',
        'reset graduation',
        'manage graduation plan',
        'read graduation plan',
        'read ranking',
        'read boarding',
        'manage boarding',
        'read library',
        'manage library',
        'lend library item',
    ],

    'modules' => [

        [
            'key' => 'dashboard',
            'label' => 'Dashboard',
            'sidebar_group' => 'main',
            'order' => 10,
            'routes' => ['dashboard'],
            'permissions' => [],
            'requires_any_of' => [],
            'requires_all_of' => [],
            'conditions' => [],
            'status' => 'core',
        ],

        [
            'key' => 'learners',
            'label' => 'Students',
            'sidebar_group' => 'people',
            'order' => 90,
            'routes' => ['students.'],
            'permissions' => ['read student', 'create student', 'update student', 'delete student', 'menu-student'],
            'requires_any_of' => [],
            'requires_all_of' => [],
            'conditions' => [],
            'status' => 'core',
        ],

        [
            'key' => 'programmes',
            'label' => 'Programmes',
            'sidebar_group' => 'people',
            'order' => 100,
            'routes' => ['programs.'],
            'permissions' => ['read program', 'create program', 'update program', 'delete program'],
            'requires_any_of' => ['preschool', 'daycare', 'enrichment', 'tuition', 'other_training'],
            'requires_all_of' => [],
            'conditions' => [],
            'status' => 'core',
        ],

        [
            'key' => 'subjects',
            'label' => 'Subjects',
            'sidebar_group' => 'academics',
            'order' => 200,
            'routes' => ['subjects.', 'course-offerings.'],
            'permissions' => ['read subject', 'create subject', 'update subject', 'delete subject', 'menu-subject'],
            'requires_any_of' => ['tuition'],
            'requires_all_of' => [],
            'conditions' => [],
            'status' => 'core',
        ],

        [
            'key' => 'classes',
            'label' => 'Classes',
            'label_overrides' => [
                'preschool' => 'Age groups',
                'daycare' => 'Age groups',
            ],
            'sidebar_group' => 'academics',
            'order' => 110,
            'routes' => ['academic-levels.'],
            'permissions' => ['read class', 'create class', 'update class', 'delete class', 'read class group', 'create class group', 'update class group', 'delete class group', 'menu-class'],
            'requires_any_of' => ['preschool', 'daycare', 'tuition'],
            'requires_all_of' => [],
            'conditions' => [],
            'status' => 'optional',
        ],

        [
            'key' => 'sections',
            'label' => 'Sections',
            'sidebar_group' => 'academics',
            'order' => 120,
            'routes' => ['academic-cycle-sections.'],
            'permissions' => ['read section', 'create section', 'update section', 'delete section', 'menu-section'],
            'requires_any_of' => ['preschool', 'daycare', 'tuition'],
            'requires_all_of' => [],
            'conditions' => [],
            'status' => 'optional',
        ],

        [
            'key' => 'timetables',
            'label' => 'Timetables',
            'sidebar_group' => 'academics',
            'order' => 210,
            'routes' => ['timetables.', 'custom-timetable-items.', 'portal.timetable.'],
            'permissions' => ['read timetable', 'create timetable', 'update timetable', 'delete timetable', 'menu-timetable'],
            'requires_any_of' => ['tuition', 'enrichment', 'other_training'],
            'requires_all_of' => [],
            'conditions' => [],
            'status' => 'optional',
        ],

        [
            'key' => 'portal_results',
            'label' => 'Portal results',
            'sidebar_group' => null,
            'order' => 305,
            'routes' => ['portal.results.'],
            'permissions' => [],
            'requires_any_of' => ['tuition'],
            'requires_all_of' => [],
            'conditions' => [],
            'status' => 'optional',
        ],

        [
            'key' => 'gradebooks',
            'label' => 'Gradebooks',
            'sidebar_group' => 'academics',
            'order' => 300,
            'routes' => ['gradebooks.'],
            'permissions' => ['read gradebook', 'mark gradebook', 'menu-gradebook'],
            'requires_any_of' => [],
            'requires_all_of' => [],
            'conditions' => [],
            'status' => 'deprecated_hidden',
        ],

        [
            'key' => 'exams',
            'label' => 'Exam schedules',
            'sidebar_group' => 'academics',
            'order' => 310,
            'routes' => ['exams.'],
            'permissions' => ['read exam', 'create exam', 'update exam', 'delete exam', 'menu-exam'],
            'requires_any_of' => [],
            'requires_all_of' => [],
            'conditions' => [],
            'status' => 'deprecated_hidden',
        ],

        [
            'key' => 'grading_scales',
            'label' => 'Grading scales',
            'sidebar_group' => 'academics',
            'order' => 320,
            'routes' => ['grading-scales.'],
            'permissions' => ['manage grading scale'],
            'requires_any_of' => [],
            'requires_all_of' => [],
            'conditions' => [],
            'status' => 'deprecated_hidden',
        ],

        [
            'key' => 'syllabi',
            'label' => 'Syllabi',
            'sidebar_group' => 'academics',
            'order' => 220,
            'routes' => ['syllabi.'],
            'permissions' => ['read syllabus', 'create syllabus', 'update syllabus', 'delete syllabus', 'approve syllabus', 'menu-syllabus'],
            'requires_any_of' => [],
            'requires_all_of' => [],
            'conditions' => [],
            // Optional, default off, no settings UI until a post-pilot restore.
            'status' => 'optional',
        ],

        [
            'key' => 'groups',
            'label' => 'Groups',
            'sidebar_group' => 'people',
            'order' => 150,
            'routes' => ['cohorts.'],
            'permissions' => ['read cohort', 'create cohort', 'update cohort', 'delete cohort'],
            'requires_any_of' => [],
            'requires_all_of' => [],
            'conditions' => [],
            'status' => 'deprecated_hidden',
        ],

        [
            'key' => 'record_sharing',
            'label' => 'Record sharing',
            'sidebar_group' => 'people',
            'order' => 160,
            'routes' => ['data-sharing-requests.'],
            'permissions' => ['request data sharing', 'approve data sharing', 'revoke data sharing'],
            'requires_any_of' => [],
            'requires_all_of' => [],
            'conditions' => [],
            'status' => 'deprecated_hidden',
        ],

        [
            'key' => 'support_plans',
            'label' => 'Support plans',
            'sidebar_group' => 'wellbeing',
            'order' => 400,
            'routes' => ['support-plans.'],
            'permissions' => ['read support plan', 'create support plan', 'update support plan', 'delete support plan'],
            'requires_any_of' => [],
            'requires_all_of' => [],
            'conditions' => [],
            'status' => 'deprecated_hidden',
        ],

        [
            'key' => 'campus_moves',
            'label' => 'Campus moves',
            'sidebar_group' => 'people',
            'order' => 170,
            'routes' => ['campus-moves.'],
            'permissions' => ['request campus move', 'approve campus move'],
            'requires_any_of' => [],
            'requires_all_of' => [],
            'conditions' => ['multi_campus'],
            'status' => 'core',
        ],

        [
            'key' => 'attendance_legacy_register',
            'label' => 'Attendance register',
            'sidebar_group' => 'attendance',
            'order' => 500,
            'routes' => ['attendance.register'],
            'permissions' => ['take attendance'],
            'requires_any_of' => [],
            'requires_all_of' => [],
            'conditions' => [],
            'status' => 'deprecated_hidden',
        ],

        [
            'key' => 'attendance_day',
            'label' => 'Day programme attendance',
            'sidebar_group' => 'attendance',
            'order' => 510,
            'routes' => ['attendance.preschool'],
            'permissions' => ['read attendance', 'menu-attendance'],
            'requires_any_of' => ['preschool', 'daycare'],
            'requires_all_of' => [],
            'conditions' => ['feature:attendance'],
            'status' => 'core',
        ],

        [
            'key' => 'attendance_enrichment',
            'label' => 'Programmes attendance',
            'sidebar_group' => 'attendance',
            'order' => 520,
            'routes' => ['attendance.programmes'],
            'permissions' => [],
            'requires_any_of' => ['enrichment', 'tuition', 'other_training'],
            'requires_all_of' => [],
            'conditions' => ['feature:attendance'],
            'status' => 'core',
        ],

        [
            'key' => 'scanner',
            'label' => 'Scanner',
            'sidebar_group' => 'attendance',
            'order' => 530,
            'routes' => ['scanner-devices.', 'scanner.app'],
            'permissions' => ['scan attendance', 'manage attendance settings'],
            'requires_any_of' => [],
            'requires_all_of' => [],
            'conditions' => ['feature:attendance'],
            'status' => 'core',
        ],

    ],

];
