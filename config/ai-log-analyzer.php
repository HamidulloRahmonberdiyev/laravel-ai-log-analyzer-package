<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Master switch (performance)
    |--------------------------------------------------------------------------
    |
    | When false, the package only merges config and does not register log
    | listeners or jobs — zero runtime overhead beyond Laravel's provider boot.
    |
    */
    'enabled' => (bool) env('AI_LOG_ANALYZER_ENABLED', false),

    'ai' => [
        'provider' => env('AI_PROVIDER', 'ollama'),
    ],

    'providers' => [
        'openai' => [
            'api_key' => env('OPENAI_API_KEY'),
            'model' => env('OPENAI_MODEL', 'gpt-4o-mini'),
            'base_url' => env('OPENAI_BASE_URL', 'https://api.openai.com/v1'),
            'timeout' => (int) env('OPENAI_TIMEOUT', 45),
            'max_prompt_chars' => (int) env('OPENAI_MAX_PROMPT_CHARS', 12000),
        ],

        'ollama' => [
            'url' => rtrim((string) env('OLLAMA_URL', 'http://127.0.0.1:11434'), '/'),
            'model' => env('OLLAMA_MODEL', 'phi3'),
            'timeout' => (int) env('OLLAMA_TIMEOUT', 60),
            'max_prompt_chars' => (int) env('OLLAMA_MAX_PROMPT_CHARS', 12000),
        ],
    ],

    'telegram' => [
        'enabled' => (bool) env('TELEGRAM_NOTIFICATIONS_ENABLED', true),
        'bot_token' => env('TELEGRAM_BOT_TOKEN'),
        'chat_id' => env('TELEGRAM_CHAT_ID'),
        'timeout' => (int) env('TELEGRAM_TIMEOUT', 15),
    ],

    'queue' => [
        'enabled' => (bool) env('AI_LOG_ANALYZER_QUEUE', true),
        'connection' => env('AI_LOG_ANALYZER_QUEUE_CONNECTION'),
        'name' => env('AI_LOG_ANALYZER_QUEUE_NAME'),
    ],

    'rate_limit' => [
        'enabled' => (bool) env('AI_LOG_ANALYZER_RATE_LIMIT', true),
        'cache_ttl' => (int) env('AI_LOG_ANALYZER_RATE_LIMIT_TTL', 600),
        'max_per_window' => (int) env('AI_LOG_ANALYZER_RATE_LIMIT_MAX', 1),
    ],

    /*
    | Log levels (Monolog / Laravel) that trigger analysis.
    */
    'log_levels' => [
        'error',
        'critical',
        'alert',
        'emergency',
    ],

    /*
    | Keys removed from context before sending to AI / Telegram (privacy).
    */
    'redact_context_keys' => [
        'password',
        'password_confirmation',
        'token',
        'secret',
        'api_key',
        'apikey',
        'authorization',
        'cookie',
        'credit_card',
    ],

    /*
    | If any pattern matches the log message, the entry is ignored.
    */
    'ignore_message_patterns' => [
        '/^\[ai-log-analyzer\]/i',
    ],
];
