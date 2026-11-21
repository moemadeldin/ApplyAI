<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | AI Endpoint Rate Limits
    |--------------------------------------------------------------------------
    |
    | Attempts allowed per minute, per authenticated user. The "submit" limiter
    | covers POST /custom-vacancies, which starts the full multi-prompt pipeline.
    | The "light" limiter covers preview and cover-letter generation.
    |
    */

    'submit_attempts' => (int) env('AI_RATE_LIMIT_SUBMIT', 10),

    'light_attempts' => (int) env('AI_RATE_LIMIT_LIGHT', 20),

];
