<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | AI Service Configuration
    |--------------------------------------------------------------------------
    |
    | Here you may configure settings for the AI services like model
    | selection and response creativity level (temperature).
    */

    'models' => array_values(array_filter(array_map(
        trim(...),
        explode(',', (string) env('GEMINI_MODELS', 'gemini-3.6-flash,gemini-3.6-flash-lite')),
    ), fn (string $model): bool => $model !== '')),

    'temperature' => (float) env('AI_TEMPERATURE', 0.3),

    'timeout' => (int) env('AI_TIMEOUT', 60),

    'processing_stale_minutes' => (int) env('AI_PROCESSING_STALE_MINUTES', 15),
];
