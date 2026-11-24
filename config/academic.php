<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Academic Promotion Rules
    |--------------------------------------------------------------------------
    |
    | These are platform defaults. College-level settings can override them
    | later through the College Settings interface.
    |
    */

    'promotion' => [
        'minimum_attendance_percentage' => (float) env(
            'NEXUS_MINIMUM_PROMOTION_ATTENDANCE',
            75
        ),

        'require_all_subjects_passed' => (bool) env(
            'NEXUS_REQUIRE_ALL_SUBJECTS_PASSED',
            true
        ),

        'require_approved_results' => (bool) env(
            'NEXUS_REQUIRE_APPROVED_RESULTS',
            true
        ),
    ],
];
