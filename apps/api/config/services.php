<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'gemini' => [
        'driver' => env('AI_DRIVER', 'demo'),
        'key' => env('GEMINI_API_KEY'),
        'analysis_model' => env('GEMINI_ANALYSIS_MODEL', 'gemini-3.1-flash-lite'),
        'refinement_model' => env('GEMINI_REFINEMENT_MODEL', 'gemini-3.1-flash-lite'),
        'research_model' => env('GEMINI_RESEARCH_MODEL', 'gemini-3.1-flash-lite'),
        'prompt_version' => env('GEMINI_PROMPT_VERSION', 'meal-analysis-v1'),
        'schema_version' => env('GEMINI_SCHEMA_VERSION', 1),
        'timeout_seconds' => env('ANALYSIS_TIMEOUT_SECONDS', 45),
        'input_cost_per_million' => env('GEMINI_INPUT_COST_PER_MILLION', 0),
        'output_cost_per_million' => env('GEMINI_OUTPUT_COST_PER_MILLION', 0),
    ],

];
