<?php

return [
    'adaptive' => [
        'initial_level' => 'medium',
        'promote_to_medium_streak' => 2,
        'promote_to_hard_streak' => 3,
        'master_at_hard_streak' => 4,
        'demote_on_wrong_count' => 1,
        'stop_for_remedial_wrong_count' => 6,
        'allow_skip' => false,
        'default_time_limit_seconds' => 90,
        'hard_time_limit_seconds' => 120,
    ],

    'mastery' => [
        'mastered_min_score' => 75,
        'developing_min_score' => 50,
    ],

    'q_matrix' => [
        'min_questions_per_level' => 3,
    ],

    'dev_role_switcher' => [
        'enabled' => (bool) env('LMS_DEV_ROLE_SWITCHER', env('APP_ENV', 'local') === 'local'),
        'session_key' => 'dev_user_id',
    ],
];
