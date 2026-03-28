<?php

return [
    'anonymization_secret' => env('APP_ANONYMIZATION_SECRET'),
    'encryption_key' => env('APP_ENCRYPTION_KEY'),
    'openai' => [
        'api_key' => env('OPENAI_API_KEY'),
        'model' => env('OPENAI_MODEL', 'gpt-4o'),
    ],
    'analysis' => [
        'max_per_day' => 5,
        'max_followup_questions' => 20,
        'conversation_ttl_hours' => 24,
    ],
    'rate_limits' => [
        'reports_per_day' => 3,
    ],
];
